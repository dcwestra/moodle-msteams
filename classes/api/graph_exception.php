<?php
/**
 * A Microsoft Graph request that returned a non-2xx status.
 *
 * Thrown by graph::request() in place of a plain moodle_exception. The error
 * code, module and message are exactly what request() threw before, so every
 * existing catch (\Throwable, message matching on 'MSTEAMSECP_AUTH_', ...)
 * behaves identically. It only adds the HTTP status and Graph's own error
 * code for callers that need to tell a 404 from a 403 from a 429 — the chat
 * cleanup, which retries some failures and not others.
 *
 * @package    mod_msteamsecp
 * @copyright  2026 Eyecare Partners
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_msteamsecp\api;

defined('MOODLE_INTERNAL') || die();

class graph_exception extends \moodle_exception {

    /** @var int HTTP status (0 when curl never got a response) */
    public $httpcode;

    /** @var string error.code from the Graph response body, '' if absent */
    public $graphcode = '';

    /** @var string error.message from the Graph response body, '' if absent */
    public $graphmessage = '';

    /**
     * @param string $errorcode  Lang string key in mod_msteamsecp
     * @param string $a          Value interpolated into the lang string
     * @param int    $httpcode
     * @param string $raw        Raw response body
     */
    public function __construct(string $errorcode, string $a, int $httpcode, string $raw = '') {
        $this->httpcode = $httpcode;

        $decoded = $raw !== '' ? json_decode($raw, true) : null;
        if (is_array($decoded) && is_array($decoded['error'] ?? null)) {
            $this->graphcode    = (string) ($decoded['error']['code'] ?? '');
            $this->graphmessage = (string) ($decoded['error']['message'] ?? '');
        }

        parent::__construct($errorcode, 'mod_msteamsecp', '', $a);
    }
}
