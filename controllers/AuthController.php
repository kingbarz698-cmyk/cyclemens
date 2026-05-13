<?php
// ============================================================
//  controllers/AuthController.php
// ============================================================

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../services/MailService.php';

class AuthController extends Controller
{
    // ----------------------------------------------------------------
    //  ROOT
    // ----------------------------------------------------------------

    public function redirectRoot(): void
    {
        $this->redirect(Auth::check() ? '/dashboard' : '/login');
    }

    // ----------------------------------------------------------------
    //  LOGIN
    // ----------------------------------------------------------------

    public function loginForm(): void
    {
        if (Auth::check()) {
            $this->redirect('/dashboard');
        }

        $this->view('auth/login', [
            'pageTitle'  => 'Masuk',
            'csrf_token' => $this->generateCsrfToken(),
            'flash'      => $this->getFlash(),
        ]);
    }

    public function loginProcess(): void
    {
        if (!$this->validateCsrf()) {
            $this->setFlash('error', 'Permintaan tidak valid. Silakan coba lagi.');
            $this->redirect('/login');
        }

        $email    = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $this->setFlash('error', 'Email dan password wajib diisi.');
            $this->redirect('/login');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->setFlash('error', 'Format email tidak valid.');
            $this->redirect('/login');
        }

        try {
            $user = User::findByEmail($email);

            if (!$user || !password_verify($password, $user['password'])) {
                $this->setFlash('error', 'Email atau password salah.');
                $this->redirect('/login');
            }

            Auth::login($user);
            Auth::logActivity((int) $user['id'], 'Login');

            $intended = $_SESSION['intended_url'] ?? '/dashboard';
            unset($_SESSION['intended_url']);
            $this->redirect($intended);

        } catch (Exception $e) {
            error_log('AuthController::loginProcess: ' . $e->getMessage());
            $this->setFlash('error', 'Terjadi kesalahan. Silakan coba lagi.');
            $this->redirect('/login');
        }
    }

    // ----------------------------------------------------------------
    //  REGISTER
    // ----------------------------------------------------------------

    public function registerForm(): void
    {
        if (Auth::check()) {
            $this->redirect('/dashboard');
        }

        $this->view('auth/register', [
            'pageTitle'  => 'Daftar Akun',
            'csrf_token' => $this->generateCsrfToken(),
            'flash'      => $this->getFlash(),
        ]);
    }

    public function registerProcess(): void
    {
        if (!$this->validateCsrf()) {
            $this->setFlash('error', 'Permintaan tidak valid. Silakan coba lagi.');
            $this->redirect('/register');
        }

        $name     = trim($_POST['name'] ?? '');
        $email    = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';
        $passConf = $_POST['password_confirmation'] ?? '';

        $errors = [];

        if (strlen($name) < 2) {
            $errors[] = 'Nama minimal 2 karakter.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Password minimal 8 karakter.';
        }
        if ($password !== $passConf) {
            $errors[] = 'Konfirmasi password tidak cocok.';
        }

        if (!empty($errors)) {
            $this->setFlash('error', implode(' ', $errors));
            $this->redirect('/register');
        }

        try {
            if (User::findByEmail($email)) {
                $this->setFlash('error', 'Email sudah terdaftar. Silakan login.');
                $this->redirect('/register');
            }

            $userId = User::create([
                'name'     => htmlspecialchars($name, ENT_QUOTES, 'UTF-8'),
                'email'    => $email,
                'password' => $password,
            ]);

            if (!$userId) {
                throw new Exception('Gagal membuat akun.');
            }

            Auth::logActivity((int) $userId, 'Registrasi akun');

            // Email sambutan (opsional, tidak crash jika gagal)
            try {
                (new MailService())->sendWelcome($email, $name);
            } catch (Exception $me) {
                error_log('Email sambutan gagal: ' . $me->getMessage());
            }

            $this->setFlash('success', 'Akun berhasil dibuat! Silakan login dengan akun Anda.');
            $this->redirect('/login');

        } catch (Exception $e) {
            error_log('AuthController::registerProcess: ' . $e->getMessage());
            $this->setFlash('error', 'Terjadi kesalahan saat mendaftar. Silakan coba lagi.');
            $this->redirect('/register');
        }
    }

    // ----------------------------------------------------------------
    //  LOGOUT
    // ----------------------------------------------------------------

    public function logout(): void
    {
        if (Auth::check()) {
            Auth::logActivity((int) Auth::user()['id'], 'Logout');
        }
        Auth::logout();
        $this->redirect('/login');
    }

    // ----------------------------------------------------------------
    //  FORGOT PASSWORD
    // ----------------------------------------------------------------

    public function forgotForm(): void
    {
        $this->view('auth/forgot-password', [
            'pageTitle'  => 'Lupa Password',
            'csrf_token' => $this->generateCsrfToken(),
            'flash'      => $this->getFlash(),
        ]);
    }

    public function forgotProcess(): void
    {
        if (!$this->validateCsrf()) {
            $this->setFlash('error', 'Permintaan tidak valid. Silakan coba lagi.');
            $this->redirect('/forgot-password');
        }

        $email = strtolower(trim($_POST['email'] ?? ''));

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->setFlash('error', 'Format email tidak valid.');
            $this->redirect('/forgot-password');
        }

        try {
            $user = User::findByEmail($email);

            if ($user) {
                $token = bin2hex(random_bytes(32));

                // Gunakan date() biasa — timezone sudah WIB via config.php
                // MySQL juga sudah diset '+07:00' di database.php
                // Keduanya sinkron, NOW() dan expires_at sama-sama WIB
                $expiresAt = date('Y-m-d H:i:s', time() + TOKEN_EXPIRY);

                $db   = getDB();
                $stmt = $db->prepare(
                    "INSERT INTO password_resets (user_id, token, expires_at)
                     VALUES (:user_id, :token, :expires_at)"
                );
                $stmt->execute([
                    ':user_id'    => $user['id'],
                    ':token'      => $token,
                    ':expires_at' => $expiresAt,
                ]);

                $resetUrl = APP_URL . '/reset-password?token=' . $token;

                try {
                    (new MailService())->sendResetLink($email, $user['name'], $resetUrl);
                } catch (Exception $me) {
                    error_log('Email reset gagal: ' . $me->getMessage());
                }

                Auth::logActivity((int) $user['id'], 'Request reset password');
            }

            // Selalu tampilkan pesan generik (keamanan — jangan bocorkan email terdaftar atau tidak)
            $this->setFlash('success',
                'Jika email terdaftar, link reset telah dikirim. Periksa kotak masuk Anda.'
            );
            $this->redirect('/forgot-password');

        } catch (Exception $e) {
            error_log('AuthController::forgotProcess: ' . $e->getMessage());
            $this->setFlash('error', 'Terjadi kesalahan. Silakan coba lagi.');
            $this->redirect('/forgot-password');
        }
    }

    // ----------------------------------------------------------------
    //  RESET PASSWORD
    // ----------------------------------------------------------------

    public function resetForm(): void
    {
        $token = $_GET['token'] ?? '';

        if (empty($token)) {
            $this->setFlash('error', 'Token tidak valid.');
            $this->redirect('/forgot-password');
        }

        $resetData = $this->findValidResetToken($token);
        if (!$resetData) {
            $this->setFlash('error', 'Token tidak valid atau sudah kadaluarsa. Silakan minta link baru.');
            $this->redirect('/forgot-password');
        }

        $this->view('auth/reset-password', [
            'pageTitle'  => 'Reset Password',
            'csrf_token' => $this->generateCsrfToken(),
            'flash'      => $this->getFlash(),
            'token'      => htmlspecialchars($token),
        ]);
    }

    public function resetProcess(): void
    {
        if (!$this->validateCsrf()) {
            $this->setFlash('error', 'Permintaan tidak valid.');
            $this->redirect('/login');
        }

        $token    = $_POST['token'] ?? '';
        $password = $_POST['password'] ?? '';
        $passConf = $_POST['password_confirmation'] ?? '';

        if (empty($token)) {
            $this->setFlash('error', 'Token tidak valid.');
            $this->redirect('/forgot-password');
        }

        if (strlen($password) < 8) {
            $this->setFlash('error', 'Password minimal 8 karakter.');
            $this->redirect('/reset-password?token=' . urlencode($token));
        }

        if ($password !== $passConf) {
            $this->setFlash('error', 'Konfirmasi password tidak cocok.');
            $this->redirect('/reset-password?token=' . urlencode($token));
        }

        try {
            $resetData = $this->findValidResetToken($token);
            if (!$resetData) {
                $this->setFlash('error', 'Token tidak valid atau sudah kadaluarsa.');
                $this->redirect('/forgot-password');
            }

            User::updatePassword((int) $resetData['user_id'], $password);

            $db = getDB();
            $db->prepare("UPDATE password_resets SET used = 1 WHERE token = :token")
               ->execute([':token' => $token]);

            Auth::logActivity((int) $resetData['user_id'], 'Reset password berhasil');

            $this->setFlash('success', 'Password berhasil diubah. Silakan login.');
            $this->redirect('/login');

        } catch (Exception $e) {
            error_log('AuthController::resetProcess: ' . $e->getMessage());
            $this->setFlash('error', 'Terjadi kesalahan. Silakan coba lagi.');
            $this->redirect('/forgot-password');
        }
    }

    // ----------------------------------------------------------------
    //  Helper
    // ----------------------------------------------------------------

    private function findValidResetToken(string $token): ?array
    {
        try {
            $stmt = getDB()->prepare(
                "SELECT id, user_id, token, expires_at
                 FROM password_resets
                 WHERE token = :token
                   AND used = 0
                   AND expires_at > NOW()
                 LIMIT 1"
            );
            $stmt->execute([':token' => $token]);
            return $stmt->fetch() ?: null;
        } catch (PDOException $e) {
            error_log('AuthController::findValidResetToken: ' . $e->getMessage());
            return null;
        }
    }
}