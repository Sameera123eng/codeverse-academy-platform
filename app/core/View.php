<?php
declare(strict_types=1);

/**
 * Template Renderer with Layout Support and Flash Messages
 */
final class View
{
    public static function render(string $template, array $data = [], string $layout = 'layouts/main'): void
    {
        $data['currentUser'] = AuthService::user();
        $data['csrfToken']   = Security::csrfToken();
        $data['flash']       = self::getFlash();
        $data['baseUrl']     = self::baseUrl();

        extract($data, EXTR_SKIP);

        $viewFile = dirname(__DIR__) . '/views/' . $template . '.php';
        if (!is_file($viewFile)) {
            throw new RuntimeException("View not found: {$template}");
        }

        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        if ($layout !== '') {
            $layoutFile = dirname(__DIR__) . '/views/' . $layout . '.php';
            if (is_file($layoutFile)) {
                require $layoutFile;
                return;
            }
        }
        echo $content;
    }

    public static function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function flash(string $type, string $message): void
    {
        $_SESSION['_flash'] = ['type' => $type, 'message' => $message];
    }

    public static function getFlash(): ?array
    {
        $flash = $_SESSION['_flash'] ?? null;
        unset($_SESSION['_flash']);
        return $flash;
    }

    public static function baseUrl(): string
    {
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
        $dir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
        return $dir === '' ? '' : $dir;
    }

    public static function url(string $path = '/'): string
    {
        $clean = '/' . ltrim($path, '/');
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
        if ($clean === '/') {
            return rtrim(dirname($scriptName), '/') . '/' ?: '/';
        }
        return $scriptName . $clean;
    }

    public static function redirect(string $path): void
    {
        $target = self::url($path);
        header('Location: ' . $target);
        exit;
    }
}
