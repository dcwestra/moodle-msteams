<?php
/**
 * The activity's attendance requirement, as one rule shared by every path
 * that grants completion.
 *
 * "Attend at least one session" (any): credit on any one session is enough.
 *
 * "Attend all sessions" (all): the learner needs credit — live or recording —
 * on every session of the series that was actually held, and nobody can
 * complete until the series is settled: every session has ended and had its
 * attendance processed (fetched, or given up on). A session that ended, was
 * processed and has no attendance from anyone and no recording was never held
 * (cancelled, skipped for a holiday) and doesn't count.
 *
 * Before 1.8.0 attend-all compared credits with the sessions ended *so far*,
 * so attending session 1 of N completed the activity immediately — which also
 * removed the learner's invites for the remaining sessions.
 *
 * @package    mod_msteamsecp
 * @copyright  2026 Eyecare Partners
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_msteamsecp\completion;

defined('MOODLE_INTERNAL') || die();

class attendance_requirement {

    /**
     * Whether the activity requires every session.
     *
     * @param object $instance  msteamsecp record
     * @return bool
     */
    public static function is_all(object $instance): bool {
        return ($instance->attendance_requirement ?? 'any') === 'all';
    }

    /**
     * The sessions of a series that count towards attend-all completion.
     *
     * 'ids' holds every session a learner needs credit on, or still might:
     * all of them except those that ended, were processed and turned out never
     * to have been held. 'settled' is true once every session has ended and
     * been processed, i.e. once 'ids' is final.
     *
     * @param int $instanceid
     * @return array{settled: bool, ids: int[]}
     */
    public static function counted_sessions(int $instanceid): array {
        global $DB;

        $occurrences = $DB->get_records('msteamsecp_occurrences', ['instanceid' => $instanceid],
            '', 'id, status, attendance_fetched, recording_ready');

        // Anyone at all on the attendance report — learner or teacher, credited
        // or not — means the session took place.
        $held = array_flip(array_map('intval', $DB->get_fieldset_sql(
            'SELECT DISTINCT occurrenceid FROM {msteamsecp_attendance} WHERE instanceid = ?',
            [$instanceid]
        )));

        $settled = !empty($occurrences);
        $ids     = [];

        foreach ($occurrences as $occ) {
            $processed = $occ->status === 'ended' && !empty($occ->attendance_fetched);
            if (!$processed) {
                $settled = false;
                $ids[]   = (int) $occ->id;
            } else if (isset($held[(int) $occ->id]) || !empty($occ->recording_ready)) {
                $ids[] = (int) $occ->id;
            }
        }

        return ['settled' => $settled, 'ids' => $ids];
    }

    /**
     * The sessions a learner holds credit on.
     *
     * @param int  $instanceid
     * @param int  $userid
     * @param bool $recording_only  Count only credit earned by watching a recording
     * @return int[]  Occurrence IDs
     */
    public static function credited_sessions(int $instanceid, int $userid, bool $recording_only = false): array {
        global $DB;

        [$select, $params] = self::credit_select($instanceid, $userid, $recording_only);

        return array_map('intval', $DB->get_fieldset_select('msteamsecp_attendance', 'occurrenceid', $select, $params));
    }

    /**
     * Whether a learner has met the activity's attendance requirement.
     *
     * @param object     $instance        msteamsecp record
     * @param int        $userid
     * @param bool       $recording_only  Count only recording credit (the recording rule)
     * @param array|null $sessions        counted_sessions() result, to reuse across many learners
     * @return bool
     */
    public static function is_met(object $instance, int $userid, bool $recording_only = false,
            ?array $sessions = null): bool {
        global $DB;

        if (!self::is_all($instance)) {
            [$select, $params] = self::credit_select((int) $instance->id, $userid, $recording_only);
            return $DB->record_exists_select('msteamsecp_attendance', $select, $params);
        }

        $sessions = $sessions ?? self::counted_sessions((int) $instance->id);
        if (!$sessions['settled'] || empty($sessions['ids'])) {
            return false;
        }

        $credited = self::credited_sessions((int) $instance->id, $userid, $recording_only);

        return empty(array_diff($sessions['ids'], $credited));
    }

    /**
     * WHERE clause matching a learner's credited attendance rows.
     *
     * @return array{0: string, 1: array}
     */
    private static function credit_select(int $instanceid, int $userid, bool $recording_only): array {
        $select = 'instanceid = :instanceid AND userid = :userid AND credit_granted = 1';
        if ($recording_only) {
            $select .= " AND credit_method = 'recording'";
        }
        return [$select, ['instanceid' => $instanceid, 'userid' => $userid]];
    }
}
