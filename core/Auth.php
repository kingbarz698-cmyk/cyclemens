<?php
// ============================================================
//  core/Auth.php — Manajemen autentikasi & session
// ============================================================

class Auth
{
    /**
     * Login: simpan data user ke session
     */
    public static function login(array $user): void
    {
        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id'                => (int) $user['id'],
            'name'              => $user['name'],
            'email'             => $user['email'],
            'avatar'            => $user['avatar'] ?? null,
            'cycle_length_avg'  => $user['cycle_length_avg']  ?? 28,
            'period_length_avg' => $user['period_length_avg'] ?? 5,
        ];

        $_SESSION['logged_in'] = true;
        $_SESSION['login_time'] = time();
    }

    /**
     * Logout: hancurkan session
     */
    public static function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
    }

    /**
     * Cek apakah user sudah login
     */
    public static function check(): bool
    {
        return isset($_SESSION['logged_in'], $_SESSION['user']['id'])
            && $_SESSION['logged_in'] === true;
    }

    /**
     * Ambil data user dari session
     */
    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    /**
     * Refresh data user di session (setelah update profil)
     */
    public static function refreshSession(array $userData): void
    {
        if (!self::check()) return;

        $_SESSION['user'] = array_merge($_SESSION['user'], [
            'name'              => $userData['name'],
            'email'             => $userData['email'],
            'avatar'            => $userData['avatar'] ?? $_SESSION['user']['avatar'],
            'cycle_length_avg'  => $userData['cycle_length_avg']  ?? 28,
            'period_length_avg' => $userData['period_length_avg'] ?? 5,
        ]);
    }

    /**
     * Catat aktivitas ke tabel activity_logs
     */
    public static function logActivity(int $userId, string $activity): void
    {
        try {
            $db        = getDB();
            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
            $device    = substr($userAgent, 0, 100);

            $ip = $_SERVER['HTTP_X_FORWARDED_FOR']
               ?? $_SERVER['HTTP_X_REAL_IP']
               ?? $_SERVER['REMOTE_ADDR']
               ?? '0.0.0.0';
            $ip = trim(substr(explode(',', $ip)[0], 0, 45));

            $stmt = $db->prepare(
                "INSERT INTO activity_logs (user_id, activity, device, ip_address)
                 VALUES (:user_id, :activity, :device, :ip)"
            );
            $stmt->execute([
                ':user_id'  => $userId,
                ':activity' => $activity,
                ':device'   => $device,
                ':ip'       => $ip,
            ]);
        } catch (PDOException $e) {
            error_log('Auth::logActivity error: ' . $e->getMessage());
        }
    }
}
