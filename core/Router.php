<?php
// ============================================================
//  core/Router.php — Manual router
// ============================================================

class Router
{
    private array $routes = [];

    public function __construct()
    {
        $this->registerRoutes();
    }

    // ----------------------------------------------------------------
    //  Route definitions
    // ----------------------------------------------------------------

    private function registerRoutes(): void
    {
        // ---- Public ----
        $this->add('GET',  '/',                  'AuthController',       'redirectRoot',    false);
        $this->add('GET',  '/login',             'AuthController',       'loginForm',       false);
        $this->add('POST', '/login',             'AuthController',       'loginProcess',    false);
        $this->add('GET',  '/register',          'AuthController',       'registerForm',    false);
        $this->add('POST', '/register',          'AuthController',       'registerProcess', false);
        $this->add('GET',  '/logout',            'AuthController',       'logout',          false);
        $this->add('GET',  '/forgot-password',   'AuthController',       'forgotForm',      false);
        $this->add('POST', '/forgot-password',   'AuthController',       'forgotProcess',   false);
        $this->add('GET',  '/reset-password',    'AuthController',       'resetForm',       false);
        $this->add('POST', '/reset-password',    'AuthController',       'resetProcess',    false);

        // ---- Protected ----
        $this->add('GET',  '/dashboard',         'DashboardController',  'index',           true);
        $this->add('GET',  '/calendar',          'CycleController',      'calendar',        true);
        $this->add('POST', '/cycle/store',       'CycleController',      'store',           true);
        $this->add('POST', '/cycle/update',      'CycleController',      'update',          true);
        $this->add('POST', '/cycle/delete',      'CycleController',      'delete',          true);
        $this->add('GET',  '/mood',              'MoodController',       'index',           true);
        $this->add('POST', '/mood/save',         'MoodController',       'save',            true);
        $this->add('GET',  '/statistics',        'StatisticsController', 'index',           true);
        $this->add('GET',  '/export',            'ExportController',     'index',           true);
        $this->add('POST', '/export/download',   'ExportController',     'download',        true);
        $this->add('GET',  '/profile',           'ProfileController',    'index',           true);
        $this->add('POST', '/profile/update',    'ProfileController',    'update',          true);
        $this->add('POST', '/profile/password',  'ProfileController',    'changePassword',  true);
    }

    private function add(
        string $method,
        string $path,
        string $controller,
        string $action,
        bool   $requireAuth
    ): void {
        $key = strtoupper($method) . ':' . $path;
        $this->routes[$key] = compact('controller', 'action', 'requireAuth');
    }

    // ----------------------------------------------------------------
    //  Dispatch
    // ----------------------------------------------------------------

    public function dispatch(): void
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD']);
        $uri    = $this->parseUri();
        $key    = $method . ':' . $uri;

        if (!isset($this->routes[$key])) {
            $this->send404();
            return;
        }

        $route = $this->routes[$key];

        // Auth guard
        if ($route['requireAuth'] && !Auth::check()) {
            $_SESSION['intended_url'] = $uri;
            header('Location: ' . APP_URL . '/login');
            exit;
        }

        // Load & invoke controller
        $controllerName = $route['controller'];
        $controllerFile = __DIR__ . '/../controllers/' . $controllerName . '.php';

        if (!file_exists($controllerFile)) {
            $this->send500('Controller tidak ditemukan: ' . $controllerName);
            return;
        }

        require_once $controllerFile;

        if (!class_exists($controllerName)) {
            $this->send500('Class tidak ditemukan: ' . $controllerName);
            return;
        }

        $controller = new $controllerName();
        $action     = $route['action'];

        if (!method_exists($controller, $action)) {
            $this->send500('Method tidak ditemukan: ' . $controllerName . '::' . $action);
            return;
        }

        $controller->$action();
    }

    // ----------------------------------------------------------------
    //  URI parser
    // ----------------------------------------------------------------

    private function parseUri(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';

        // Buang query string
        if (($pos = strpos($uri, '?')) !== false) {
            $uri = substr($uri, 0, $pos);
        }

        // Buang base path /cycle-j
        $base = '/cycle-j';
        if (str_starts_with($uri, $base)) {
            $uri = substr($uri, strlen($base));
        }

        // Normalisasi
        $uri = '/' . ltrim($uri, '/');
        if ($uri !== '/') {
            $uri = rtrim($uri, '/');
        }

        return $uri;
    }

    // ----------------------------------------------------------------
    //  Error pages
    // ----------------------------------------------------------------

    private function send404(): void
    {
        http_response_code(404);
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8">
              <title>404 — Halaman Tidak Ditemukan</title></head><body>
              <h1>404 – Halaman Tidak Ditemukan</h1>
              <p><a href="' . APP_URL . '/dashboard">Kembali ke Dashboard</a></p>
              </body></html>';
        exit;
    }

    private function send500(string $msg): void
    {
        http_response_code(500);
        if (defined('DEBUG_MODE') && DEBUG_MODE) {
            die('Server Error: ' . htmlspecialchars($msg));
        }
        die('Terjadi kesalahan pada server.');
    }
}
