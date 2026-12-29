<?php
/**
 * English language strings for mod_msteamsecp.
 *
 * @package    mod_msteamsecp
 * @copyright  2026 Eyecare Partners
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();

// Plugin.
$string['pluginname']          = 'ECP Teams Meeting';
$string['modulename']          = 'ECP Teams Meeting';
$string['modulenameplural']    = 'ECP Teams Meetings';
$string['pluginadministration'] = 'Teams Meeting (ECP) Administration';

// Calendar event type.
$string['meeting'] = 'Teams Meeting';

// Form.
$string['meetingname']          = 'Meeting title';
$string['timing']               = 'Timing';
$string['starttime']            = 'Start time';
$string['endtime']              = 'End time';
$string['meeting_settings']     = 'Meeting settings';
$string['lobby_bypass']         = 'Who can bypass the lobby';
$string['lobby_bypass_help']    = 'Controls which participants join the meeting directly without waiting in the lobby. The default "Organizers and co-organizers" means co-organisers bypass the lobby, while learners wait to be admitted.';
$string['lobby_bypass_coorganizers']               = 'Organizers and co-organizers';
$string['lobby_bypass_organization']               = 'People in my organization and guests';
$string['lobby_bypass_organization_no_guests']     = 'People in my organization (excluding guests)';
$string['lobby_bypass_organization_and_federated'] = 'People in my organization, trusted organizations, and guests';
$string['lobby_bypass_invited']                    = 'People I invite';
$string['lobby_bypass_everyone']                   = 'Everyone';
$string['auto_record']          = 'Record automatically';
$string['auto_record_help']     = 'Start recording as soon as the meeting begins.';
$string['recording_mode']       = 'Recording mode';
$string['recording_mode_manual'] = 'Manual — organiser uploads recording after the event';
$string['recording_mode_auto']  = 'Automatic — download from Teams after the event ends';

// Recurrence.
$string['recurrence']           = 'Recurrence';
$string['is_recurring']         = 'This is a recurring meeting';
$string['recurrence_type']      = 'Repeat';
$string['recurrence_daily']     = 'Daily';
$string['recurrence_weekly']    = 'Weekly';
$string['recurrence_monthly']   = 'Monthly';
$string['recurrence_interval']  = 'Every';
$string['recurrence_days']      = 'On these days';
$string['recurrence_count']      = 'Number of occurrences';
$string['recurrence_count_help'] = 'How many sessions this meeting runs for, counting the first one. A weekly meeting starting on 31 July with 3 occurrences runs on 31 July, 7 August and 14 August.

Maximum 200. Each occurrence creates its own calendar invite and its own recording, so keep this to the number of sessions actually needed.';
$string['recording_behavior']   = 'Recording behavior (recurring)';
$string['recording_behavior_append']  = 'Keep all recordings (one per occurrence)';
$string['recording_behavior_replace'] = 'Replace with latest recording';

// Completion.
$string['completion_settings']       = 'Completion';
$string['completion_attendance']     = 'Mark complete when user attends live';
$string['completion_attendance_help'] = 'When enabled, attending a live session grants course completion credit once the minimum attendance percentage is reached.';
$string['completion_attendance_pct'] = 'Minimum attendance % required (0 = any join)';
$string['completion_attendance_pct_help'] = 'Set to 0 to grant credit for joining at any point. Set to e.g. 75 to require the user attend at least 75% of the meeting duration.';
$string['completion_recording']      = 'Allow recording watch to grant completion credit';
$string['completion_recording_help'] = 'When enabled, watching the recording activity created in the Session Recordings section will count toward course completion.';
$string['completion_recording_pct']      = 'Minimum watch % required (blank = site default)';
$string['completion_recording_pct_help'] = 'Percentage of the recording a learner must watch to receive completion credit. Watch time is counted in unique seconds — rewatching a section does not count twice, and skipping over a section does not count the skipped part. Leave blank (or 0) to use the site-wide default. For recordings that contain meeting breaks or dead time, set this lower so learners can skip those sections and still earn credit.';

// View.
$string['occurrences']          = 'Meeting sessions';
$string['occurrence_date']      = 'Date & time';
$string['status']               = 'Status';
$string['join']                 = 'Join';
$string['recording']            = 'Recording';
$string['attendance']           = 'Attendance';
$string['join_meeting']         = 'Join meeting';
$string['join_now']             = 'Join now';
$string['live_now']             = 'LIVE NOW';
$string['meeting_ended']        = 'Ended';
$string['watch_recording']      = 'Watch recording';
$string['watch']                = 'Watch';
$string['upload']               = 'Upload';
$string['upload_recording']     = 'Upload recording';
$string['upload_recording_for'] = 'Upload recording — {$a}';
$string['recording_file']       = 'Recording file';
$string['recording_upload_success'] = 'Recording uploaded successfully. It is now available to learners.';
$string['recording_upload_failed']  = 'No file was received — please try the upload again.';
$string['starts_in']            = 'Starts in {$a}';
$string['no_occurrences']       = 'No sessions found for this meeting.';
$string['nomeetings']           = 'There are no Teams meetings in this course.';
$string['recording_pending']    = 'Recording will be available here once uploaded.';
$string['your_attendance']      = 'Your attendance';
$string['attendance_credit_granted'] = 'Attendance credit granted — this activity is marked complete.';
$string['attendance_no_credit']      = 'You attended {$a}% of the meeting. No credit threshold has been met yet.';
$string['attendance_credit_partial'] = 'You have credit for {$a->credited} of {$a->total} sessions. Attend each remaining session, or watch its recording, to complete this activity.';

// Status badges.
$string['status_upcoming']  = 'Upcoming';
$string['status_live']      = 'Live';
$string['status_ended']     = 'Ended';
$string['status_cancelled'] = 'Cancelled';

// Admin settings.
$string['settings_graph_heading']           = 'Microsoft Graph / Azure AD';
$string['settings_tenant_id']              = 'Azure Tenant ID';
$string['settings_tenant_id_desc']         = 'Your Microsoft 365 tenant ID (GUID).';
$string['settings_client_id']              = 'Client ID';
$string['settings_client_id_desc']         = 'Azure app registration client ID.';
$string['settings_client_secret']          = 'Client secret';
$string['settings_client_secret_desc']     = 'Azure app registration client secret.';
$string['settings_service_account_upn']    = 'Service account UPN';
$string['settings_service_account_upn_desc'] = 'UPN of the shared account used to create all meetings e.g. mapleLMS@yourcompany.com';
$string['settings_defaults_heading']       = 'Defaults for new meetings';
$string['settings_default_lobby_bypass']      = 'Default lobby bypass';
$string['settings_default_lobby_bypass_desc'] = 'Default "Who can bypass the lobby" setting for new meetings. "Organizers and co-organizers" is recommended — co-organisers bypass the lobby automatically.';
$string['settings_default_auto_record']    = 'Auto-record by default';
$string['settings_default_auto_record_desc'] = 'New meetings will record automatically unless changed per meeting.';
$string['settings_default_recording_mode'] = 'Default recording mode';
$string['settings_default_recording_mode_desc'] = 'Whether new meetings default to manual or automatic recording retrieval.';
$string['settings_default_attendance_pct'] = 'Default attendance threshold %';
$string['settings_default_attendance_pct_desc'] = 'Default minimum attendance percentage for completion credit. 0 = any join counts.';
$string['settings_recording_section_name'] = 'Recordings section name';
$string['settings_recording_section_name_desc'] = 'Name of the course section automatically created to hold recording activities. Default: Session Recordings';

// Errors.
$string['error_graph_not_configured'] = 'Microsoft Graph credentials are not configured. Please ask your site administrator to configure mod_msteamsecp settings.';
$string['error_graph_auth']           = 'Microsoft Graph authentication failed: {$a}';
$string['error_graph_request']        = 'Microsoft Graph request failed: {$a}';
$string['error_graph_response']       = 'Unexpected response from Microsoft Graph: {$a}';
$string['error_graph_method']         = 'Unsupported HTTP method: {$a}';
$string['error_recording_download']   = 'Recording download failed (HTTP {$a}).';
$string['error_endtime_before_start'] = 'End time must be after start time.';
$string['error_recurrence_count']     = 'Please enter a valid number of occurrences (minimum 1).';
$string['error_recurrence_count_max'] = 'A recurring meeting can have at most {$a} occurrences.';
$string['error_coorganiser_required']      = 'At least one co-organiser email is required. Without a co-organiser, learners will be held in the lobby with no one to admit them.';
$string['error_coorganiser_email_invalid'] = 'One or more email addresses are not valid. Enter one email per line (or comma-separated).';

// Task.
$string['task_process_events'] = 'Teams Meeting ECP — Post-event processor (attendance & recordings)';
$string['event_course_module_viewed'] = 'Teams meeting viewed';

// Privacy API.
$string['privacy:metadata:attendance']                    = 'Attendance records for Teams meeting sessions.';
$string['privacy:metadata:attendance:userid']             = 'The ID of the user who attended.';
$string['privacy:metadata:attendance:join_time']          = 'The time the user first joined the meeting.';
$string['privacy:metadata:attendance:leave_time']         = 'The time the user last left the meeting.';
$string['privacy:metadata:attendance:duration_seconds']   = 'Total seconds the user was present in the meeting.';
$string['privacy:metadata:attendance:attendance_pct']     = 'Percentage of the meeting duration attended.';
$string['privacy:metadata:attendance:credit_granted']     = 'Whether completion credit was granted.';
$string['privacy:metadata:attendance:credit_method']      = 'How credit was granted: live, recording, or none.';
$string['privacy:metadata:enrollee_events']               = 'Calendar events pushed to the user\'s Outlook calendar.';
$string['privacy:metadata:enrollee_events:userid']        = 'The ID of the user whose calendar was updated.';
$string['privacy:metadata:enrollee_events:graph_event_id'] = 'The Microsoft Graph event ID on the user\'s calendar.';
$string['privacy:metadata:enrollee_events:timepushed']    = 'When the calendar event was pushed.';
$string['privacy:metadata:graph']                         = 'This plugin sends data to Microsoft Graph API to create calendar events in users\' Outlook calendars.';
$string['privacy:metadata:graph:email']                   = 'The user\'s email address is used to identify their Microsoft 365 account.';
$string['privacy:metadata:graph:calendar']                = 'Meeting calendar events are created in the user\'s Outlook/Teams calendar.';
$string['privacy:metadata:watch_progress']                 = 'Recording watch progress for Teams meeting sessions.';
$string['privacy:metadata:watch_progress:userid']          = 'The ID of the user watching the recording.';
$string['privacy:metadata:watch_progress:watched_seconds'] = 'Total unique seconds of the recording the user has watched.';
$string['privacy:metadata:watch_progress:watched_ranges']  = 'The sections of the recording the user has watched.';
$string['privacy:metadata:watch_progress:last_position']   = 'The playback position where the user last stopped watching.';
$string['privacy:export:attendance']                      = 'Attendance Records';
$string['privacy:export:calendar_events']                 = 'Calendar Events';
$string['privacy:export:watch_progress']                  = 'Recording Watch Progress';
$string['privacy:metadata:chat_removals']                 = 'Record of removing the user from the Teams meeting chat after they completed the activity.';
$string['privacy:metadata:chat_removals:userid']          = 'The ID of the user removed from the meeting chat.';
$string['privacy:metadata:chat_removals:status']          = 'The outcome: removed, not in the chat, protected, waiting to retry, or failed.';
$string['privacy:metadata:chat_removals:timemodified']    = 'When the removal was last attempted.';
$string['privacy:metadata:graph:chatmembership']          = 'After the user completes a recurring meeting activity, their Microsoft 365 identity is used to remove them from that meeting\'s Teams chat.';
$string['privacy:export:chat_removals']                   = 'Meeting Chat Removal';

// Co-organisers.
$string['coorganisers']      = 'Co-organisers';
$string['coorganisers_help'] = 'Enter the Microsoft 365 email address of at least one co-organiser, one per line (or comma-separated). Co-organisers can bypass the lobby, start the meeting, admit participants, manage recording, and control the session. Without a co-organiser, learners will be held in the lobby with no one to admit them. These emails are used only for the Teams meeting — no LMS roles or permissions are changed.';

$string['add_to_calendar'] = 'Add to calendar (.ics)';

// OAuth / delegated auth.
$string['settings_oauth_heading']            = 'Service account authorization';
$string['settings_oauth_heading_desc']       = 'The plugin uses a delegated (user) token for meeting creation so Teams treats meetings as user-created, giving co-organisers full permissions immediately. Authorize once — the plugin refreshes the token automatically.';
$string['settings_oauth_status']             = 'Connection status';
$string['oauth_status_connected']            = 'Service account connected';
$string['oauth_status_active']               = 'Active';
$string['oauth_status_not_connected']        = 'Not connected';
$string['oauth_status_not_connected_desc']   = 'Meeting creation will fall back to app-only token until the service account is authorized. Co-organisers may not have full permissions.';
$string['oauth_access_expires']              = 'Access token expires: {$a}';
$string['oauth_authorize_btn']               = 'Authorize service account';
$string['oauth_reauthorize']                 = 'Re-authorize service account';
$string['oauth_success']                     = 'Service account authorized successfully. Meeting creation will now use delegated permissions.';
$string['oauth_error']                       = 'Microsoft returned an error during authorization: {$a}';
$string['oauth_token_error']                 = 'Failed to exchange authorization code for tokens: {$a}';
$string['oauth_state_mismatch']              = 'Authorization state mismatch — possible CSRF attempt. Please try again.';
$string['oauth_not_configured']              = 'Please save your Tenant ID and Client ID before authorizing.';
$string['oauth_token_expired_notice']  = 'The service account authorization has expired. The meeting was created with reduced co-organiser permissions. Please re-authorize to restore full access.';
$string['oauth_token_missing_notice']  = 'The service account has not been authorized. The meeting was created with reduced co-organiser permissions. Please authorize the service account to enable full access.';
$string['oauth_token_failed_notice']   = 'Service account re-authorization required. The meeting was created with reduced co-organiser permissions.';

// Capability strings — required for each entry in db/access.php.
$string['msteamsecp:view']            = 'View Teams meeting activity';
$string['msteamsecp:addinstance']     = 'Add a Teams meeting activity';
$string['msteamsecp:uploadrecording'] = 'Upload meeting recordings to course';
$string['msteamsecp:viewattendance']  = 'View meeting attendance reports';

// Recording player strings.
$string['session_recording']                      = 'Session Recording';
$string['recording_threshold_notice']             = 'You must watch at least {$a}% of this recording to receive course completion credit. You may skip around freely — credit is based on your total time watched.';
$string['recording_review_notice']                = 'You have already received credit for this activity — watch as much or as little as you like.';
$string['recording_completion_granted']           = '✅ Completion credited — thank you for watching.';
$string['recording_progress']                     = 'You have watched {$a}% of this recording so far. Your progress is saved automatically, so you can leave and continue later.';
$string['settings_recording_completion_threshold']      = 'Recording completion threshold (%)';
$string['settings_recording_completion_threshold_desc'] = 'Percentage of the recording a learner must watch to receive course completion credit. Default is 80. Can be overridden per activity via "Minimum watch % required" in the activity\'s completion settings.';
$string['settings_chat_cleanup_heading']      = 'Meeting chat cleanup';
$string['settings_chat_cleanup_enabled']      = 'Remove completed learners from the meeting chat';
$string['settings_chat_cleanup_enabled_desc'] = 'Applies to recurring meetings set to "Attend at least one session". Once a learner has completion, the scheduled task removes them from the Teams meeting chat so later sessions stop notifying them. The meeting organiser, co-organisers and anyone who can view attendance are never removed. Removals wait until two hours after a session ends. Each removal appears in the chat as a "removed from the chat" message.<br><br><strong>Requires</strong> the delegated Microsoft Graph permission <code>ChatMember.ReadWrite</code> on the app registration, with admin consent granted. The removal is made as the service account, which organises every meeting. The application permission ChatMember.ReadWrite.All is not needed and will not work: Teams only lets members of a chat remove people from it.';
$string['next_session']       = 'Next Session';
$string['all_sessions_ended'] = 'All sessions have ended.';
$string['join_opens_in']      = 'Join link opens in {$a}';

// Attendance requirement.
$string['attendance_requirement']      = 'Attendance requirement';
$string['attendance_requirement_any']  = 'Attend at least one session';
$string['attendance_requirement_all']  = 'Attend all sessions';
$string['attendance_requirement_help'] = 'Controls what learners must do to complete this activity.

**Attend at least one session** — learners earn completion by attending any single session or watching its recording. Calendar invites advance one session at a time. Recordings replace each other (only the latest is shown).

**Attend all sessions** — learners must attend every session in the series, or watch each session\'s recording. Completion is granted once the last session has ended and its attendance has been processed. A session that was never held (nobody attended and there is no recording) doesn\'t count. All upcoming session invites are sent at enrolment. Each session recording is kept and available individually.';

// Completion rule descriptions (shown in course page completion status).
$string['completion_attendance_desc']     = 'Attend a session';
$string['completion_attendance_pct_desc'] = 'Attend at least {$a}% of a session';
$string['completion_recording_desc']      = 'Watch the session recording';
$string['completion_recording_pct_desc']  = 'Watch at least {$a}% of the session recording';
