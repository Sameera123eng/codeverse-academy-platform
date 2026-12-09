<?php
declare(strict_types=1);

/**
 * POST /api/execute — real execution proxy for Java / C# / Rust / PHP
 * (Judge0 CE by default; Piston opt-in via server env — see
 * CodeExecutionService).
 *
 * Follows the app's JSON API pattern (see DashboardController):
 * JSON body with `_csrf`, Security::verifyCsrf(), View::json() replies.
 * The endpoint is intentionally usable without login because the
 * playground and lesson pages are public; abuse is bounded by CSRF,
 * the language allowlist, size limits, timeouts and per-IP rate
 * limiting in CodeExecutionService. If abuse appears, requiring
 * AuthService::user() here is the one-line tightening.
 */
final class ExecuteController
{
    public static function execute(): void
    {
        $raw = file_get_contents('php://input');
        // Reject oversized bodies before decoding (code + stdin limits
        // plus JSON overhead fit comfortably under this ceiling).
        if (is_string($raw) && strlen($raw) > 131072) {
            View::json(['ok' => false, 'error' => 'Request body is too large.'], 413);
        }
        $input = json_decode(is_string($raw) ? $raw : '', true);
        if (!is_array($input)) {
            $input = $_POST;
        }

        $csrf = $input['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
        if (!Security::verifyCsrf(is_string($csrf) ? $csrf : null)) {
            View::json(['ok' => false, 'error' => 'Invalid CSRF token'], 403);
        }

        $language = isset($input['language']) && is_string($input['language'])
            ? $input['language']
            : '';
        $code = isset($input['code']) && is_string($input['code']) ? $input['code'] : '';
        $stdin = isset($input['stdin']) && is_string($input['stdin']) ? $input['stdin'] : '';
        $clientIp = isset($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR'])
            ? $_SERVER['REMOTE_ADDR']
            : 'unknown';

        $result = CodeExecutionService::execute($language, $code, $stdin, $clientIp);
        $status = $result['status'];
        unset($result['status']);
        View::json($result, $status);
    }
}
