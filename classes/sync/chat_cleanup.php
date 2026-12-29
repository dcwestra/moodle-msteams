<?php
/**
 * Removes learners who have completed an "attend at least one session"
 * recurring meeting from that meeting's Teams chat.
 *
 * Why this is needed: a learner who joins a session through the link becomes
 * a member of the meeting chat, and because a recurring series here is a
 * single onlineMeeting reused for every session, that one chat carries every
 * later session too. Completed learners stop getting Outlook invites (see
 * enrolment_handler::on_activity_complete) but keep getting chat
 * notifications. Removing them from the chat stops that.
 *
 * How it decides who to remove: by reconciling against Moodle's own
 * completion state on every run, rather than by hooking each way completion
 * can be granted. So live attendance, recording watch, manual completion and
 * threshold recalculation are all covered by the same query, as are
 * completions that happened before this feature was switched on.
 *
 * Who it never removes: the service account (organiser), the activity's
 * co-organisers, and anyone holding mod/msteamsecp:viewattendance on the
 * activity (teachers, managers, admins).
 *
 * How the removal is made: as the service account, with a delegated token
 * scoped to ChatMember.ReadWrite (graph::get_delegated_chat_token()). Only a
 * member of a chat's roster may remove people from it, and an application is
 * never on the roster — the service account, as organiser, always is.
 *
 * Bounded like everything else in cron (see post_event_processor): every
 * failure is recorded against the learner with a backoff, and gives up after
 * MAX_ATTEMPTS. A token problem stops the whole run and is retried hourly.
 *
 * @package    mod_msteamsecp
 * @copyright  2026 Eyecare Partners
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_msteamsecp\sync;

defined('MOODLE_INTERNAL') || die();

use mod_msteamsecp\api\graph;
use mod_msteamsecp\api\graph_exception;

class chat_cleanup {

    const TABLE = 'msteamsecp_chat_removals';

    /** Waiting for a retry at nextrun. */
    const STATUS_RETRY = 'retry';
    /** Graph confirmed the removal (204). */
    const STATUS_REMOVED = 'removed';
    /** Not in the chat — never joined, already left, or no identity to match. */
    const STATUS_ABSENT = 'absent';
    /** Organiser, co-organiser or staff — deliberately left alone. */
    const STATUS_PROTECTED = 'protected';
    /** Gave up after MAX_ATTEMPTS. */
    const STATUS_FAILED = 'failed';

    /** Learners considered per cron run. */
    const MAX_PER_RUN = 100;

    /** Attempts before a learner is marked failed. */
    const MAX_ATTEMPTS = 10;

    /** First retry delay for a transient failure; doubles each attempt. */
    const RETRY_BASE = 900;      // 15 minutes.

    /** Longest retry delay, and the delay used for refusals (400/403/404). */
    const RETRY_MAX = 86400;     // 1 day.

    /**
     * Leave a series alone from this long before a session starts...
     */
    const LIVE_GUARD_BEFORE = 1800;   // 30 minutes.

    /**
     * ...until this long after it was scheduled to end. Covers sessions that
     * overrun, keeps "X was removed from the chat" messages out of a live
     * meeting, and leaves learners a window to copy links from the chat.
     */
    const LIVE_GUARD_AFTER = 7200;    // 2 hours.

    /** After a token failure, wait this long before asking Entra again. */
    const AUTH_RETRY_AFTER = 3600;    // 1 hour.

    /** Failure classes returned by classify(). */
    const ERR_AUTH      = 'auth';
    const ERR_THROTTLED = 'throttled';
    const ERR_TRANSIENT = 'transient';
    const ERR_NOTFOUND  = 'notfound';
    const ERR_DENIED    = 'denied';

    /** @var graph */
    private $graph;

    /** @var int Start of this run */
    private $now = 0;

    /** @var int[] Per-run outcome counts for the summary line */
    private $tally = [];

    /**
     * @param graph|null $graph  Injected for testing; a real client otherwise
     */
    public function __construct(?graph $graph = null) {
        $this->graph = $graph ?? new graph();
    }

    /**
     * Site-wide switch (Site admin → Plugins → Activity modules → Teams Meeting ECP).
     *
     * @return bool
     */
    public static function is_enabled(): bool {
        return !empty(get_config('mod_msteamsecp', 'chat_cleanup_enabled'));
    }

    /**
     * Process one batch of learners awaiting removal.
     */
    public function run(): void {
        $this->now   = time();
        $this->tally = [
            self::STATUS_REMOVED   => 0,
            self::STATUS_ABSENT    => 0,
            self::STATUS_PROTECTED => 0,
            self::STATUS_RETRY     => 0,
            self::STATUS_FAILED    => 0,
        ];

        $candidates = $this->find_candidates();
        if (empty($candidates)) {
            return; // Nothing to do — no token request, no Graph calls.
        }

        $failed_at = (int) get_config('mod_msteamsecp', 'chat_cleanup_auth_failed_at');
        if ($failed_at && $this->now < $failed_at + self::AUTH_RETRY_AFTER) {
            mtrace('  msteamsecp chat cleanup: ' . count($candidates) . ' learner(s) waiting; paused until '
                . userdate($failed_at + self::AUTH_RETRY_AFTER) . ' after a service account token failure.');
            return;
        }

        // Fail fast, before touching any learner, if the token can't be had —
        // by far the likeliest cause being missing admin consent.
        try {
            $this->graph->get_delegated_chat_token();
        } catch (\Throwable $e) {
            $this->auth_failed($e);
            return;
        }
        if ($failed_at) {
            unset_config('chat_cleanup_auth_failed_at', 'mod_msteamsecp');
        }

        $by_instance = [];
        foreach ($candidates as $candidate) {
            $by_instance[(int) $candidate->instanceid][] = $candidate;
        }

        foreach ($by_instance as $instanceid => $rows) {
            if (!$this->process_instance($instanceid, $rows)) {
                break; // Token rejected or throttled — stop the run.
            }
        }

        mtrace('  msteamsecp chat cleanup: '
            . $this->tally[self::STATUS_REMOVED] . ' removed, '
            . $this->tally[self::STATUS_ABSENT] . ' not in chat, '
            . $this->tally[self::STATUS_PROTECTED] . ' protected, '
            . $this->tally[self::STATUS_RETRY] . ' deferred, '
            . $this->tally[self::STATUS_FAILED] . ' given up.');
    }

    // -------------------------------------------------------------------------
    // Selection
    // -------------------------------------------------------------------------

    /**
     * Learners due for a removal attempt this run.
     *
     * A learner qualifies when they have completion on a recurring "attend at
     * least one session" activity whose series still has a session to come,
     * no session of that series is live (see LIVE_GUARD_*), and either:
     *   - they have never been processed, or
     *   - a retry is due, or
     *   - they were processed before but have since turned up in an attendance
     *     report again — joining a session re-adds a person to the meeting
     *     chat, so they are checked again.
     *
     * "Attend all sessions" activities are excluded: a learner there only earns
     * completion once the series has finished (attendance_requirement), when
     * there is no session to come and so nothing to clean up. The only way to
     * hold it mid-series is a manual tick or a teacher override, and such a
     * learner is still expected at the remaining sessions.
     *
     * @return array
     */
    private function find_candidates(): array {
        global $DB;

        $moduleid = $DB->get_field('modules', 'id', ['name' => 'msteamsecp']);
        if (!$moduleid) {
            return [];
        }

        $sql = "SELECT cmc.id AS cmcid, cmc.userid, cm.id AS cmid, m.id AS instanceid,
                       cr.id AS crid, cr.status AS crstatus, cr.attempts AS crattempts
                  FROM {course_modules_completion} cmc
                  JOIN {course_modules} cm ON cm.id = cmc.coursemoduleid
                                          AND cm.module = :moduleid
                                          AND cm.deletioninprogress = 0
                                          AND cm.completion > 0
                  JOIN {msteamsecp} m ON m.id = cm.instance
                  JOIN {user} u ON u.id = cmc.userid AND u.deleted = 0
             LEFT JOIN {" . self::TABLE . "} cr ON cr.instanceid = m.id AND cr.userid = cmc.userid
                 WHERE cmc.completionstate >= 1
                   AND m.is_recurring = 1
                   AND m.attendance_requirement = :anymode
                   AND m.graph_meeting_id IS NOT NULL
                   AND m.graph_meeting_id <> ''
                   AND EXISTS (
                       SELECT 1
                         FROM {msteamsecp_occurrences} fut
                        WHERE fut.instanceid = m.id
                          AND fut.starttime > :now1
                   )
                   AND NOT EXISTS (
                       SELECT 1
                         FROM {msteamsecp_occurrences} live
                        WHERE live.instanceid = m.id
                          AND live.starttime <= :guardstart
                          AND live.endtime >= :guardend
                   )
                   AND (
                       cr.id IS NULL
                       OR (cr.status = :retry AND cr.nextrun <= :now2)
                       OR (cr.status IN (:removed, :absent, :failed) AND EXISTS (
                           SELECT 1
                             FROM {msteamsecp_attendance} att
                            WHERE att.instanceid = m.id
                              AND att.userid = cmc.userid
                              AND att.leave_time > cr.timemodified
                       ))
                   )
              ORDER BY m.id ASC, cmc.timemodified ASC, cmc.id ASC";

        return $DB->get_records_sql($sql, [
            'moduleid'   => $moduleid,
            'anymode'    => 'any',
            'now1'       => $this->now,
            'now2'       => $this->now,
            'guardstart' => $this->now + self::LIVE_GUARD_BEFORE,
            'guardend'   => $this->now - self::LIVE_GUARD_AFTER,
            'retry'      => self::STATUS_RETRY,
            'removed'    => self::STATUS_REMOVED,
            'absent'     => self::STATUS_ABSENT,
            'failed'     => self::STATUS_FAILED,
        ], 0, self::MAX_PER_RUN);
    }

    // -------------------------------------------------------------------------
    // Per-instance processing
    // -------------------------------------------------------------------------

    /**
     * @param int   $instanceid
     * @param array $rows  Candidates for this instance
     * @return bool        False to stop the whole run
     */
    private function process_instance(int $instanceid, array $rows): bool {
        global $DB;

        $instance = $DB->get_record('msteamsecp', ['id' => $instanceid]);
        if (!$instance || empty($instance->graph_meeting_id)) {
            return true;
        }

        try {
            $chatid = $this->graph->get_meeting_chat_id($instance->graph_meeting_id);
        } catch (\Throwable $e) {
            return $this->instance_failed($instanceid, $rows, $e, 'reading the meeting');
        }

        if ($chatid === null) {
            // Chat is switched off for this meeting — nobody to remove.
            foreach ($rows as $row) {
                $this->record($row, self::STATUS_ABSENT, 'meeting has no chat');
            }
            mtrace("  msteamsecp chat cleanup: instance {$instanceid} has no meeting chat; nothing to remove.");
            return true;
        }

        try {
            $protected = $this->protected_identities($instance);
            $context   = \context_module::instance((int) reset($rows)->cmid);
            $members   = $this->graph->get_chat_members($chatid);
        } catch (\Throwable $e) {
            return $this->instance_failed($instanceid, $rows, $e, 'listing the chat members');
        }

        $userids = array_map(static fn($r) => (int) $r->userid, $rows);
        $users   = $DB->get_records_list('user', 'id', $userids, '', 'id, email');

        $rows = array_values($rows);
        foreach ($rows as $i => $row) {
            $user  = $users[$row->userid] ?? null;
            $email = \core_text::strtolower(trim((string) ($user->email ?? '')));

            if ($email === '') {
                $this->record($row, self::STATUS_ABSENT, 'no email address to identify the learner');
                continue;
            }

            if (isset($protected['emails'][$email])
                    || has_capability('mod/msteamsecp:viewattendance', $context, (int) $row->userid)) {
                $this->record($row, self::STATUS_PROTECTED, 'organiser, co-organiser or staff');
                continue;
            }

            $lookup  = $this->graph->get_user_by_email($email); // Never throws.
            $entraid = \core_text::strtolower(trim((string) ($lookup['id'] ?? '')));

            if ($entraid !== '' && isset($protected['ids'][$entraid])) {
                $this->record($row, self::STATUS_PROTECTED, 'organiser or co-organiser');
                continue;
            }

            $member = self::find_member($members, $entraid, $email);
            if ($member === null) {
                $this->record($row, self::STATUS_ABSENT, '');
                continue;
            }

            // Re-check against the identity actually about to be removed.
            $member_userid = \core_text::strtolower(trim((string) ($member['userId'] ?? '')));
            $member_email  = \core_text::strtolower(trim((string) ($member['email'] ?? '')));
            if (($member_userid !== '' && isset($protected['ids'][$member_userid]))
                    || ($member_email !== '' && isset($protected['emails'][$member_email]))) {
                $this->record($row, self::STATUS_PROTECTED, 'organiser or co-organiser');
                continue;
            }

            try {
                $this->graph->remove_chat_member($chatid, (string) $member['id']);
            } catch (\Throwable $e) {
                $kind = self::classify($e);

                if ($kind === self::ERR_NOTFOUND) {
                    $this->record($row, self::STATUS_ABSENT, 'already gone from the chat');
                    continue;
                }
                if ($kind === self::ERR_AUTH) {
                    $this->auth_failed($e);
                    return false;
                }
                if ($kind === self::ERR_THROTTLED) {
                    mtrace('  msteamsecp chat cleanup: throttled by Graph; stopping this run.');
                    return false;
                }
                if ($kind === self::ERR_DENIED) {
                    // A refusal will refuse the rest of this chat too — don't
                    // spend a request per learner finding that out.
                    mtrace("  msteamsecp chat cleanup: instance {$instanceid}: removal refused ("
                        . self::describe($e) . '); deferring ' . (count($rows) - $i) . ' learner(s) for a day.');
                    foreach (array_slice($rows, $i) as $remaining) {
                        $this->defer($remaining, $e, true);
                    }
                    return true;
                }

                $this->defer($row, $e, false);
                continue;
            }

            $this->record($row, self::STATUS_REMOVED, '');
            mtrace("  msteamsecp chat cleanup: removed user {$row->userid} from the meeting chat of instance {$instanceid}.");

            // Drop them from the local roster so nothing later in this run can
            // target the same membership.
            $removed_id = (string) $member['id'];
            $members = array_values(array_filter($members,
                static fn($m) => (string) ($m['id'] ?? '') !== $removed_id));
        }

        return true;
    }

    /**
     * Identities that must never be removed from this meeting's chat.
     *
     * @param object $instance
     * @return array ['emails' => [lower-cased => true], 'ids' => [lower-cased GUID => true]]
     */
    private function protected_identities(object $instance): array {
        global $DB;

        $emails = [];
        $ids    = [];

        $upn = \core_text::strtolower(trim((string) get_config('mod_msteamsecp', 'service_account_upn')));
        if ($upn !== '') {
            $emails[$upn] = true;
        }

        // Throws if it can't be resolved — and the caller then skips this
        // instance, rather than going ahead without the organiser protected.
        $ids[\core_text::strtolower($this->graph->get_service_account_id())] = true;

        $coorganisers = $DB->get_fieldset_select('msteamsecp_coorganisers', 'email',
            'instanceid = ?', [$instance->id]);

        foreach ($coorganisers as $email) {
            $email = \core_text::strtolower(trim((string) $email));
            if ($email === '') {
                continue;
            }
            $emails[$email] = true;

            $info = $this->graph->get_user_by_email($email);
            if (!empty($info['id'])) {
                $ids[\core_text::strtolower((string) $info['id'])] = true;
            }
        }

        return ['emails' => $emails, 'ids' => $ids];
    }

    /**
     * Find a learner's membership in a chat roster.
     *
     * Matched on Entra object ID whenever the learner's address resolves to
     * one. Only when it doesn't (guests, whose address isn't a UPN in this
     * tenant) is the roster's email field used — and then only on a single,
     * exact match, so an ambiguous roster removes nobody.
     *
     * @param array  $members  conversationMember objects
     * @param string $entraid  Learner's Entra object ID, lower-cased, or ''
     * @param string $email    Learner's email, lower-cased
     * @return array|null
     */
    public static function find_member(array $members, string $entraid, string $email): ?array {
        if ($entraid !== '') {
            foreach ($members as $member) {
                if (!empty($member['id'])
                        && strcasecmp(trim((string) ($member['userId'] ?? '')), $entraid) === 0) {
                    return $member;
                }
            }
            // The learner has an Entra identity and it isn't in this chat. Don't
            // go hunting by email — that could only find a different identity.
            return null;
        }

        if ($email === '') {
            return null;
        }

        $hits = [];
        foreach ($members as $member) {
            if (!empty($member['id'])
                    && strcasecmp(trim((string) ($member['email'] ?? '')), $email) === 0) {
                $hits[] = $member;
            }
        }

        return count($hits) === 1 ? $hits[0] : null;
    }

    // -------------------------------------------------------------------------
    // Failure handling
    // -------------------------------------------------------------------------

    /**
     * Something failed before any learner in this instance could be tried.
     *
     * @return bool  False to stop the whole run
     */
    private function instance_failed(int $instanceid, array $rows, \Throwable $e, string $doing): bool {
        $kind = self::classify($e);

        if ($kind === self::ERR_AUTH) {
            $this->auth_failed($e);
            return false;
        }
        if ($kind === self::ERR_THROTTLED) {
            mtrace('  msteamsecp chat cleanup: throttled by Graph; stopping this run.');
            return false;
        }

        mtrace("  msteamsecp chat cleanup: instance {$instanceid}: failed {$doing} (" . self::describe($e)
            . '); deferring ' . count($rows) . ' learner(s).');

        $long = $kind !== self::ERR_TRANSIENT;
        foreach ($rows as $row) {
            $this->defer($row, $e, $long);
        }
        return true;
    }

    /**
     * Token missing, unconsented or rejected: stop, log once, retry in an hour.
     * Learners are not charged an attempt — nothing was tried for them.
     */
    private function auth_failed(\Throwable $e): void {
        if ($e instanceof graph_exception && (int) $e->httpcode === 401) {
            $this->graph->clear_chat_token();
        }
        set_config('chat_cleanup_auth_failed_at', $this->now, 'mod_msteamsecp');

        mtrace('  msteamsecp chat cleanup: stopped — ' . self::describe($e)
            . ' Check that the app registration has the delegated Microsoft Graph permission'
            . ' ChatMember.ReadWrite with admin consent granted. Retrying in '
            . (self::AUTH_RETRY_AFTER / 60) . ' minutes.');
    }

    /**
     * Record a failed attempt and schedule the next, or give up.
     *
     * @param object     $row
     * @param \Throwable $e
     * @param bool       $long  Use the long delay (refusals) rather than exponential backoff
     */
    private function defer(object $row, \Throwable $e, bool $long): void {
        // Re-queued learners (seen in a session again) start counting afresh.
        $attempts = (($row->crstatus ?? null) === self::STATUS_RETRY ? (int) $row->crattempts : 0) + 1;
        $note     = self::describe($e);

        if ($attempts >= self::MAX_ATTEMPTS) {
            $this->record($row, self::STATUS_FAILED, $note, $attempts);
            mtrace("  msteamsecp chat cleanup: giving up on user {$row->userid} for instance {$row->instanceid}"
                . " after {$attempts} attempts ({$note}).");
            return;
        }

        $this->record($row, self::STATUS_RETRY, $note, $attempts,
            $this->now + self::retry_delay($attempts, $long));
    }

    /**
     * Bucket a failure so callers can decide whether to retry, wait or stop.
     *
     * @param \Throwable $e
     * @return string  One of the ERR_* constants
     */
    public static function classify(\Throwable $e): string {
        if ($e instanceof graph_exception) {
            $code = (int) $e->httpcode;
            if ($code === 401) {
                return self::ERR_AUTH;
            }
            if ($code === 429) {
                return self::ERR_THROTTLED;
            }
            if ($code === 404) {
                return self::ERR_NOTFOUND;
            }
            if ($code === 0 || $code === 408 || $code >= 500) {
                return self::ERR_TRANSIENT;
            }
            return self::ERR_DENIED; // 400, 403, 409, ...
        }

        // Token acquisition failures (app-only or the chat token).
        if ($e instanceof \moodle_exception && $e->errorcode === 'error_graph_auth') {
            return self::ERR_AUTH;
        }

        return self::ERR_TRANSIENT;
    }

    /**
     * Seconds until the next attempt.
     *
     * @param int  $attempt  Attempt number just made, from 1
     * @param bool $long
     * @return int
     */
    public static function retry_delay(int $attempt, bool $long): int {
        if ($long) {
            return self::RETRY_MAX;
        }
        return (int) min(self::RETRY_BASE * (2 ** max(0, $attempt - 1)), self::RETRY_MAX);
    }

    /**
     * Short, log-safe description of a failure.
     *
     * Built from the HTTP status and Graph's error code/message only — never
     * the exception message itself, which for Graph errors includes the
     * request path (and with it the chat thread ID).
     *
     * @param \Throwable $e
     * @return string
     */
    public static function describe(\Throwable $e): string {
        if ($e instanceof graph_exception) {
            $text = 'HTTP ' . (int) $e->httpcode;
            if ($e->graphcode !== '') {
                $text .= ' ' . $e->graphcode;
            }
            if ($e->graphmessage !== '') {
                $text .= ': ' . \core_text::substr($e->graphmessage, 0, 160);
            }
            return $text;
        }
        return \core_text::substr($e->getMessage(), 0, 240);
    }

    // -------------------------------------------------------------------------
    // Persistence
    // -------------------------------------------------------------------------

    /**
     * Insert or update this learner's row.
     *
     * timemodified doubles as "last processed": a later attendance record
     * (leave_time after it) is what re-queues a learner — see find_candidates().
     */
    private function record(object $row, string $status, string $note, int $attempts = 0, int $nextrun = 0): void {
        global $DB;

        $this->tally[$status] = ($this->tally[$status] ?? 0) + 1;

        $data = (object) [
            'status'       => $status,
            'attempts'     => $attempts,
            'nextrun'      => $nextrun,
            'lasterror'    => $note === '' ? null : \core_text::substr($note, 0, 255),
            'timemodified' => time(),
        ];

        if (!empty($row->crid)) {
            $data->id = $row->crid;
            $DB->update_record(self::TABLE, $data);
            return;
        }

        $data->instanceid  = $row->instanceid;
        $data->userid      = $row->userid;
        $data->timecreated = $data->timemodified;
        $row->crid = $DB->insert_record(self::TABLE, $data);
    }
}
