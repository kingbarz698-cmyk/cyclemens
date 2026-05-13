<?php
// ============================================================
//  core/Controller.php — Base controller
// ============================================================

class Controller
{
    /**
     * Render view.
     * Jika file layout tersedia di views/layouts/<layout>.php,
     * konten view dibuffer lalu di-inject sebagai $content.
     *
     * @param string $template  e.g. 'auth/login' atau 'dashboard/index'
     * @param array  $data      Variabel yang tersedia di dalam view
     * @param string $layout    'auth' | 'app' | '' (tanpa layout)
     */
    protected function view(string $template, array $data = [], string $layout = ''): void
    {
        // Auto-detect layout berdasarkan prefix template
        if ($layout === '') {
            if (str_starts_with($template, 'auth/') || $template === 'auth/splash') {
                $layout = 'auth';
            } else {
                $layout = 'app';
            }
        }

        $viewFile   = __DIR__ . '/../views/' . $template . '.php';
        $layoutFile = $layout
            ? __DIR__ . '/../views/layouts/' . $layout . '.php'
            : null;

        if (!file_exists($viewFile)) {
            http_response_code(500);
            die('View tidak ditemukan: ' . htmlspecialchars($template));
        }

        // Extract semua data sebagai variabel lokal
        extract($data);

        // ---- Render view ke dalam buffer ----
        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        // ---- Jika ada layout, inject $content ke dalamnya ----
        if ($layoutFile && file_exists($layoutFile)) {
            require $layoutFile;
        } else {
            // Tidak ada layout — output langsung
            echo $content;
        }
    }

    /**
     * Kirim response JSON
     */
    protected function json(array $data, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Redirect ke URL relatif atau absolut
     */
    protected function redirect(string $url): void
    {
        if (!str_starts_with($url, 'http')) {
            $url = rtrim(APP_URL, '/') . '/' . ltrim($url, '/');
        }
        header('Location: ' . $url);
        exit;
    }

    /**
     * Wajib login — redirect ke /login jika belum
     */
    protected function requireAuth(): void
    {
        if (!Auth::check()) {
            $_SESSION['intended_url'] = $_SERVER['REQUEST_URI'] ?? '/dashboard';
            $this->redirect('/login');
        }
    }

    /**
     * Ambil data user yang sedang login
     */
    protected function currentUser(): ?array
    {
        return Auth::user();
    }

    // ----------------------------------------------------------------
    //  CSRF
    // ----------------------------------------------------------------

    protected function generateCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    protected function validateCsrf(): bool
    {
        if (empty($_SESSION['csrf_token'])) return false;

        // 1. Form biasa — $_POST
        $token = $_POST['csrf_token'] ?? '';

        // 2. AJAX header — X-CSRF-Token
        if (empty($token)) {
            $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        }

        // 3. JSON body — Content-Type: application/json
        if (empty($token)) {
            $rawBody = file_get_contents('php://input');
            if (!empty($rawBody)) {
                $json = json_decode($rawBody, true);
                if (is_array($json)) {
                    $token = $json['csrf_token'] ?? '';
                    // Inject ke $_POST supaya controller bisa baca field lain
                    if (empty($_POST)) {
                        foreach ($json as $k => $v) {
                            $_POST[$k] = $v;
                        }
                    }
                }
            }
        }

        return !empty($token) && hash_equals($_SESSION['csrf_token'], $token);
    }

    // ----------------------------------------------------------------
    //  Flash Message
    // ----------------------------------------------------------------

    protected function setFlash(string $type, string $message): void
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    /**
     * Ambil & hapus flash dari session
     */
    protected function getFlash(): ?array
    {
        if (isset($_SESSION['flash'])) {
            $flash = $_SESSION['flash'];
            unset($_SESSION['flash']);
            return $flash;
        }
        return null;
    }

    // ----------------------------------------------------------------
    //  Input helpers
    // ----------------------------------------------------------------

    protected function post(string $key, string $default = ''): string
    {
        $val = $_POST[$key] ?? $default;
        return htmlspecialchars(trim((string) $val), ENT_QUOTES, 'UTF-8');
    }

    protected function postRaw(string $key, string $default = ''): string
    {
        return (string) ($_POST[$key] ?? $default);
    }

    protected function get(string $key, string $default = ''): string
    {
        $val = $_GET[$key] ?? $default;
        return htmlspecialchars(trim((string) $val), ENT_QUOTES, 'UTF-8');
    }
}
