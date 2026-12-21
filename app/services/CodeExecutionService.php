<?php
declare(strict_types=1);

/**
 * Real code execution for Java / C# / Rust / PHP via a server-side
 * proxy to a sandboxed execution API. Learner code never runs on
 * this server.
 *
 * Provider selection (server environment / .env only — never commit
 * a token; see the integrator lines in the phase-4 report):
 *
 *   EXECUTION_PROVIDER=codapi   (default)
 *   CODAPI_API_URL=https://api.codapi.org/v1
 *   CODAPI_API_TOKEN=           (optional; sent as Bearer token
 *                                for a paid/self-hosted Codapi)
 *
 *   EXECUTION_PROVIDER=judge0
 *   JUDGE0_API_URL=https://ce.judge0.com
 *   JUDGE0_API_TOKEN=           (optional; sent as X-Auth-Token,
 *                                for self-hosted Judge0 instances)
 *
 *   EXECUTION_PROVIDER=piston
 *   PISTON_API_URL=https://emkc.org/api/v2/piston
 *   PISTON_API_TOKEN=           (optional; sent as the bare
 *                                Authorization header value)
 *
 * Why Codapi is the default: on 2026-12-21 the public Judge0 CE
 * instance answered /languages but its submission endpoint returned
 * Cloudflare 502/timeouts, while Codapi executed Java, C# (dotnet
 * sandbox), Rust, and PHP end-to-end with the expected output.
 * Codapi cloud is free up to 1,000 runs/month without sign-up.
 * Its public API has no stdin field, so non-empty stdin is rejected
 * explicitly under this provider instead of being silently ignored.
 *
 * Why Judge0 CE was the previous default: the public Piston API at emkc.org
 * became whitelist-only on 2026-02-15, with authorization granted
 * only to non-commercial educational projects (not individual /
 * portfolio use), so unauthenticated Piston calls return HTTP 401.
 * Judge0 CE's public instance needs no token. Piston remains fully
 * supported for a self-hosted instance or a legitimately granted
 * whitelist token — do not misrepresent the project to obtain one.
 *
 * Judge0 language IDs below were verified against
 * GET https://ce.judge0.com/languages and /languages/{id}
 * (2026-12-09): Java 91 (JDK 17.0.6, Main.java, `java Main`),
 * C# 51 (Mono 6.6.0.161), Rust 108 (1.85.0), PHP 98 (8.3.11).
 * IDs are instance data: a self-hosted Judge0 may number them
 * differently, so re-check /languages when changing JUDGE0_API_URL.
 * Note the Java consequence: the public class must be named Main.
 *
 * Judge0's public instance has enable_wait_result=false
 * (GET /config_info), so submissions are created and then polled
 * by token until a final status — wait=true is not relied on.
 *
 * Python and SQL are NOT handled here: they run for real in the
 * browser (Pyodide / sql.js, see public/assets/js/sandbox.js).
 * HTML/CSS/JS run in the existing sandboxed iframe.
 */
final class CodeExecutionService
{
    public const MAX_CODE_BYTES = 32768;
    public const MAX_STDIN_BYTES = 8192;

    private const HTTP_TIMEOUT_SECONDS = 15;
    private const JUDGE0_POLL_DEADLINE_SECONDS = 25;
    private const JUDGE0_POLL_INTERVAL_US = 600000;

    /** Rate sanity: at most this many executions per IP per window. */
    private const RATE_MAX = 20;
    private const RATE_WINDOW_SECONDS = 60;

    /**
     * Allowlist: client language key => provider runtime details.
     * Piston versions pinned from GET /runtimes (2026-12-09).
     *
     * @var array<string, array{
     *   judge0_id:int, judge0_name:string,
     *   piston_language:string, piston_version:string, piston_file:string
     * }>
     */
    private const RUNTIMES = [
        'java' => [
            'codapi_sandbox' => 'java', 'judge0_id' => 91, 'judge0_name' => 'Java (JDK 17.0.6)',
            'piston_language' => 'java', 'piston_version' => '15.0.2', 'piston_file' => 'Main.java',
        ],
        'csharp' => [
            'codapi_sandbox' => 'dotnet', 'judge0_id' => 51, 'judge0_name' => 'C# (Mono 6.6.0.161)',
            'piston_language' => 'csharp.net', 'piston_version' => '5.0.201', 'piston_file' => 'Program.cs',
        ],
        'rust' => [
            'codapi_sandbox' => 'rust', 'judge0_id' => 108, 'judge0_name' => 'Rust (1.85.0)',
            'piston_language' => 'rust', 'piston_version' => '1.68.2', 'piston_file' => 'main.rs',
        ],
        'php' => [
            'codapi_sandbox' => 'php', 'judge0_id' => 98, 'judge0_name' => 'PHP (8.3.11)',
            'piston_language' => 'php', 'piston_version' => '8.2.3', 'piston_file' => 'main.php',
        ],
    ];

    /** @return string[] client language keys this service can execute */
    public static function supportedLanguages(): array
    {
        return array_keys(self::RUNTIMES);
    }

    public static function isSupported(string $language): bool
    {
        return isset(self::RUNTIMES[strtolower(trim($language))]);
    }

    private static function env(string $key, string $default = ''): string
    {
        if (class_exists('Config')) {
            $value = Config::get($key, $default);
            return is_string($value) ? trim($value) : $default;
        }
        $value = getenv($key);
        return $value === false ? $default : trim($value);
    }

    public static function provider(): string
    {
        $provider = strtolower(self::env('EXECUTION_PROVIDER', 'codapi'));
        return in_array($provider, ['codapi', 'judge0', 'piston'], true) ? $provider : 'codapi';
    }

    /**
     * Execute $code via the configured provider.
     *
     * @return array{
     *   ok: bool, status: int, provider: string, language: string,
     *   version: ?string, status_description: ?string,
     *   compile: ?array{stdout:string,stderr:string,code:?int,signal:?string},
     *   run: ?array{stdout:string,stderr:string,code:?int,signal:?string},
     *   error: ?string
     * }
     * `ok` means the execution request itself succeeded (the program
     * may still have failed to compile or exited non-zero; that is in
     * compile/run/status_description). `ok=false` means validation,
     * rate limiting, or the provider being unreachable/erroring —
     * never fake output.
     */
    public static function execute(string $language, string $code, string $stdin, string $clientIp): array
    {
        $language = strtolower(trim($language));
        $base = [
            'ok' => false,
            'status' => 500,
            'provider' => self::provider(),
            'language' => $language,
            'version' => null,
            'status_description' => null,
            'compile' => null,
            'run' => null,
            'error' => null,
        ];

        if (!isset(self::RUNTIMES[$language])) {
            return array_merge($base, [
                'status' => 422,
                'error' => 'Unsupported language for server execution: ' . $language
                    . '. Supported: ' . implode(', ', self::supportedLanguages()) . '.',
            ]);
        }
        if (trim($code) === '') {
            return array_merge($base, ['status' => 422, 'error' => 'Code is empty.']);
        }
        if (strlen($code) > self::MAX_CODE_BYTES) {
            return array_merge($base, [
                'status' => 413,
                'error' => 'Code is too large (max ' . self::MAX_CODE_BYTES . ' bytes).',
            ]);
        }
        if (strlen($stdin) > self::MAX_STDIN_BYTES) {
            return array_merge($base, [
                'status' => 413,
                'error' => 'Standard input is too large (max ' . self::MAX_STDIN_BYTES . ' bytes).',
            ]);
        }
        if (!self::checkRateLimit($clientIp)) {
            return array_merge($base, [
                'status' => 429,
                'error' => 'Too many executions. Please wait a minute and try again.',
            ]);
        }

        return match (self::provider()) {
            'piston' => self::executeViaPiston($base, $language, $code, $stdin),
            'judge0' => self::executeViaJudge0($base, $language, $code, $stdin),
            default => self::executeViaCodapi($base, $language, $code, $stdin),
        };
    }


    /* ------------------------------------------------------------------ */
    /* Codapi (default)                                                    */
    /* ------------------------------------------------------------------ */

    private static function executeViaCodapi(array $base, string $language, string $code, string $stdin): array
    {
        if (trim($stdin) !== '') {
            return array_merge($base, [
                'status' => 422,
                'error' => 'The default Codapi execution provider does not support standard input. '
                    . 'Clear the stdin box, or configure EXECUTION_PROVIDER=judge0/piston on the server.',
            ]);
        }
        $runtime = self::RUNTIMES[$language];
        $apiUrl = rtrim(self::env('CODAPI_API_URL', 'https://api.codapi.org/v1'), '/');
        $headers = [];
        $token = self::env('CODAPI_API_TOKEN');
        if ($token !== '') {
            $headers[] = 'Authorization: Bearer ' . $token;
        }
        $payload = [
            'sandbox' => $runtime['codapi_sandbox'],
            'command' => 'run',
            'files' => ['' => $code],
        ];
        [$httpStatus, $body, $transportError] = self::httpJson(
            'POST',
            $apiUrl . '/exec',
            $payload,
            $headers
        );
        if ($transportError !== null || $body === null) {
            return self::providerError($base, 'Codapi', $transportError);
        }
        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            return self::providerError($base, 'Codapi', 'unreadable response (HTTP ' . $httpStatus . ')');
        }
        if ($httpStatus < 200 || $httpStatus >= 300) {
            $detail = isset($decoded['stderr']) && is_string($decoded['stderr']) && $decoded['stderr'] !== ''
                ? $decoded['stderr']
                : self::errorMessage($decoded, $httpStatus);
            return self::providerError($base, 'Codapi', $detail);
        }
        $ok = ($decoded['ok'] ?? false) === true;
        return array_merge($base, [
            'ok' => true,
            'status' => 200,
            'version' => 'Codapi ' . $runtime['codapi_sandbox'] . ' sandbox',
            'status_description' => $ok ? 'Accepted' : 'Execution error',
            'run' => [
                'stdout' => isset($decoded['stdout']) && is_string($decoded['stdout']) ? $decoded['stdout'] : '',
                'stderr' => isset($decoded['stderr']) && is_string($decoded['stderr']) ? $decoded['stderr'] : '',
                'code' => $ok ? 0 : 1,
                'signal' => null,
            ],
        ]);
    }

    /* ------------------------------------------------------------------ */
    /* Judge0 CE (opt-in)                                                 */
    /* ------------------------------------------------------------------ */

    private static function executeViaJudge0(array $base, string $language, string $code, string $stdin): array
    {
        $runtime = self::RUNTIMES[$language];
        $apiUrl = rtrim(self::env('JUDGE0_API_URL', 'https://ce.judge0.com'), '/');
        $headers = [];
        $token = self::env('JUDGE0_API_TOKEN');
        if ($token !== '') {
            $headers[] = 'X-Auth-Token: ' . $token;
        }

        // base64_encoded=true avoids any source/stdin encoding issues.
        $payload = [
            'language_id' => $runtime['judge0_id'],
            'source_code' => base64_encode($code),
            'stdin' => base64_encode($stdin),
            'cpu_time_limit' => 5.0,
            'wall_time_limit' => 10.0,
            'memory_limit' => 256000,
        ];

        [$httpStatus, $body, $transportError] = self::httpJson(
            'POST',
            $apiUrl . '/submissions?base64_encoded=true&wait=false',
            $payload,
            $headers
        );
        if ($transportError !== null || $body === null) {
            return self::providerError($base, 'Judge0', $transportError);
        }
        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            return self::providerError($base, 'Judge0', 'unreadable response (HTTP ' . $httpStatus . ')');
        }
        if ($httpStatus < 200 || $httpStatus >= 300) {
            return self::providerError($base, 'Judge0', self::errorMessage($decoded, $httpStatus));
        }

        // A self-hosted instance with wait enabled may return the final
        // submission directly; the public instance returns only a token.
        if (!isset($decoded['status']) || !is_array($decoded['status'])) {
            $submissionToken = $decoded['token'] ?? null;
            if (!is_string($submissionToken) || preg_match('/^[A-Za-z0-9_-]+$/', $submissionToken) !== 1) {
                return self::providerError($base, 'Judge0', 'no submission token returned');
            }
            $decoded = self::pollJudge0($apiUrl, $submissionToken, $headers, $pollError);
            if ($decoded === null) {
                return self::providerError($base, 'Judge0', $pollError);
            }
        }

        $statusDescription = isset($decoded['status']['description']) && is_string($decoded['status']['description'])
            ? $decoded['status']['description']
            : null;
        $compileOutput = self::decodeField($decoded['compile_output'] ?? null);
        $message = self::decodeField($decoded['message'] ?? null);

        return array_merge($base, [
            'ok' => true,
            'status' => 200,
            'version' => $runtime['judge0_name'],
            'status_description' => $statusDescription,
            'compile' => $compileOutput !== '' ? [
                'stdout' => '',
                'stderr' => $compileOutput,
                'code' => null,
                'signal' => null,
            ] : null,
            'run' => [
                'stdout' => self::decodeField($decoded['stdout'] ?? null),
                'stderr' => self::decodeField($decoded['stderr'] ?? null)
                    . ($message !== '' ? ($decoded['stderr'] ? "\n" : '') . $message : ''),
                'code' => isset($decoded['exit_code']) && is_int($decoded['exit_code'])
                    ? $decoded['exit_code']
                    : null,
                'signal' => isset($decoded['exit_signal']) && is_int($decoded['exit_signal'])
                    ? (string)$decoded['exit_signal']
                    : null,
            ],
        ]);
    }

    /** Poll a Judge0 submission until final status (id > 2) or deadline. */
    private static function pollJudge0(string $apiUrl, string $token, array $headers, ?string &$error): ?array
    {
        $error = null;
        $deadline = time() + self::JUDGE0_POLL_DEADLINE_SECONDS;
        while (true) {
            [$httpStatus, $body, $transportError] = self::httpJson(
                'GET',
                $apiUrl . '/submissions/' . $token . '?base64_encoded=true',
                null,
                $headers
            );
            if ($transportError !== null || $body === null) {
                $error = $transportError ?? 'empty response while polling';
                return null;
            }
            $decoded = json_decode($body, true);
            if (!is_array($decoded)) {
                $error = 'unreadable polling response (HTTP ' . $httpStatus . ')';
                return null;
            }
            if ($httpStatus < 200 || $httpStatus >= 300) {
                $error = self::errorMessage($decoded, $httpStatus);
                return null;
            }
            $statusId = isset($decoded['status']['id']) && is_int($decoded['status']['id'])
                ? $decoded['status']['id']
                : null;
            if ($statusId !== null && $statusId > 2) {
                return $decoded;
            }
            if (time() >= $deadline) {
                $error = 'execution did not finish within '
                    . self::JUDGE0_POLL_DEADLINE_SECONDS . 's (still queued/processing)';
                return null;
            }
            usleep(self::JUDGE0_POLL_INTERVAL_US);
        }
    }

    private static function decodeField(mixed $value): string
    {
        if (!is_string($value) || $value === '') {
            return '';
        }
        $decoded = base64_decode($value, true);
        return $decoded === false ? $value : $decoded;
    }

    /* ------------------------------------------------------------------ */
    /* Piston (opt-in: self-hosted or whitelisted token)                   */
    /* ------------------------------------------------------------------ */

    private static function executeViaPiston(array $base, string $language, string $code, string $stdin): array
    {
        $runtime = self::RUNTIMES[$language];
        $apiUrl = rtrim(self::env('PISTON_API_URL', 'https://emkc.org/api/v2/piston'), '/');
        $headers = [];
        $token = self::env('PISTON_API_TOKEN');
        if ($token !== '') {
            // Bare token value, no "Bearer" prefix.
            $headers[] = 'Authorization: ' . $token;
        }

        $payload = [
            'language' => $runtime['piston_language'],
            'version' => $runtime['piston_version'],
            'files' => [[
                'name' => self::pistonFileName($language, $code, $runtime['piston_file']),
                'content' => $code,
            ]],
            'stdin' => $stdin,
            'compile_timeout' => 10000,
            'run_timeout' => 5000,
        ];

        [$httpStatus, $body, $transportError] = self::httpJson(
            'POST',
            $apiUrl . '/execute',
            $payload,
            $headers
        );
        if ($transportError !== null || $body === null) {
            return self::providerError($base, 'Piston', $transportError);
        }
        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            return self::providerError($base, 'Piston', 'unreadable response (HTTP ' . $httpStatus . ')');
        }
        if ($httpStatus < 200 || $httpStatus >= 300 || isset($decoded['message'])) {
            $hint = $httpStatus === 401
                ? ' (the public Piston API is whitelist-only since 2026-02-15;'
                    . ' configure PISTON_API_TOKEN, self-host Piston, or use EXECUTION_PROVIDER=judge0)'
                : '';
            return self::providerError($base, 'Piston', self::errorMessage($decoded, $httpStatus) . $hint);
        }

        return array_merge($base, [
            'ok' => true,
            'status' => 200,
            'version' => isset($decoded['version']) && is_string($decoded['version'])
                ? $decoded['version']
                : $runtime['piston_version'],
            'compile' => self::normalizeStage($decoded['compile'] ?? null),
            'run' => self::normalizeStage($decoded['run'] ?? null),
        ]);
    }

    /**
     * javac refuses a public class whose file name differs, and lesson
     * starter code uses e.g. `public class HelloWorld`. On Piston the
     * file can be named after the public class. (Judge0 fixes the
     * file as Main.java, so there the public class must be Main.)
     */
    private static function pistonFileName(string $language, string $code, string $default): string
    {
        if ($language === 'java'
            && preg_match('/\bpublic\s+(?:final\s+|abstract\s+)?class\s+([A-Za-z_$][A-Za-z0-9_$]*)/', $code, $m) === 1
        ) {
            return $m[1] . '.java';
        }
        return $default;
    }

    /** @return ?array{stdout:string,stderr:string,code:?int,signal:?string} */
    private static function normalizeStage(mixed $stage): ?array
    {
        if (!is_array($stage)) {
            return null;
        }
        return [
            'stdout' => isset($stage['stdout']) && is_string($stage['stdout']) ? $stage['stdout'] : '',
            'stderr' => isset($stage['stderr']) && is_string($stage['stderr']) ? $stage['stderr'] : '',
            'code' => isset($stage['code']) && is_int($stage['code']) ? $stage['code'] : null,
            'signal' => isset($stage['signal']) && is_string($stage['signal']) ? $stage['signal'] : null,
        ];
    }

    /* ------------------------------------------------------------------ */
    /* Shared HTTP / errors / rate limiting                                */
    /* ------------------------------------------------------------------ */

    private static function providerError(array $base, string $providerName, ?string $detail): array
    {
        return array_merge($base, [
            'status' => 502,
            'error' => 'Execution service (' . $providerName . ') error'
                . ($detail !== null && $detail !== '' ? ': ' . $detail : '')
                . '. Your code was not run.',
        ]);
    }

    private static function errorMessage(array $decoded, int $httpStatus): string
    {
        foreach (['message', 'error', 'detail'] as $key) {
            if (isset($decoded[$key]) && is_string($decoded[$key]) && $decoded[$key] !== '') {
                return $decoded[$key] . ' (HTTP ' . $httpStatus . ')';
            }
        }
        return 'HTTP ' . $httpStatus;
    }

    /**
     * JSON HTTP request, preferring cURL and falling back to PHP streams.
     *
     * @param string[] $extraHeaders
     * @return array{0:int,1:?string,2:?string} [HTTP status, body, transport error]
     */
    private static function httpJson(string $method, string $url, ?array $payload, array $extraHeaders = []): array
    {
        $json = $payload === null
            ? null
            : json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($payload !== null && $json === false) {
            return [0, null, 'could not encode request'];
        }
        $headers = array_merge(
            ['Content-Type: application/json', 'Accept: application/json'],
            $extraHeaders
        );

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            if ($ch !== false) {
                curl_setopt_array($ch, [
                    CURLOPT_CUSTOMREQUEST => $method,
                    CURLOPT_POSTFIELDS => $json,
                    CURLOPT_HTTPHEADER => $headers,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_CONNECTTIMEOUT => 5,
                    CURLOPT_TIMEOUT => self::HTTP_TIMEOUT_SECONDS,
                ]);
                $body = curl_exec($ch);
                $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
                $error = $body === false ? curl_error($ch) : null;
                curl_close($ch);
                return [$status, is_string($body) ? $body : null, $error];
            }
        }

        $context = stream_context_create([
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", $headers) . "\r\n",
                'content' => $json ?? '',
                'timeout' => self::HTTP_TIMEOUT_SECONDS,
                'ignore_errors' => true,
            ],
        ]);
        $body = @file_get_contents($url, false, $context);
        $status = 0;
        foreach ($http_response_header ?? [] as $headerLine) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $headerLine, $m) === 1) {
                $status = (int)$m[1];
            }
        }
        if ($body === false) {
            return [$status, null, 'network request failed'];
        }
        return [$status, $body, null];
    }

    /**
     * Per-IP sliding-window sanity limit backed by a small file in the
     * system temp directory (single-server; a multi-server deployment
     * should move this to Redis/DB). Fails open if the temp file cannot
     * be used, so a filesystem quirk never blocks learning entirely —
     * the size/timeout limits above still apply.
     */
    private static function checkRateLimit(string $clientIp): bool
    {
        $file = sys_get_temp_dir() . '/codeverse_execute_rate_' . hash('sha256', $clientIp) . '.json';
        $handle = @fopen($file, 'c+');
        if ($handle === false) {
            return true;
        }
        try {
            if (!flock($handle, LOCK_EX)) {
                return true;
            }
            $raw = stream_get_contents($handle);
            $timestamps = is_string($raw) ? json_decode($raw, true) : null;
            if (!is_array($timestamps)) {
                $timestamps = [];
            }
            $now = time();
            $timestamps = array_values(array_filter(
                $timestamps,
                static fn ($t): bool => is_int($t) && $t > $now - self::RATE_WINDOW_SECONDS
            ));
            if (count($timestamps) >= self::RATE_MAX) {
                return false;
            }
            $timestamps[] = $now;
            rewind($handle);
            ftruncate($handle, 0);
            fwrite($handle, (string)json_encode($timestamps));
            fflush($handle);
            return true;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
}
