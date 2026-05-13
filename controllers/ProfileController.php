<?php
// ============================================================
//  controllers/ProfileController.php
//  Controller untuk halaman profil dan pengaturan akun
// ============================================================

require_once __DIR__ . '/../models/User.php';

class ProfileController extends Controller
{
    /**
     * Tampilkan halaman profil
     */
    public function index(): void
    {
        $this->requireAuth();
        $sessionUser = $this->currentUser();

        // Ambil data user terbaru dari database
        $user = User::findById($sessionUser['id']);

        if (!$user) {
            Auth::logout();
            $this->redirect('/login');
        }

        // Ambil 10 aktivitas terakhir
        $activityLogs = $this->getRecentActivities($user['id'], 10);

        $csrfToken = $this->generateCsrfToken();
        $flash     = $this->getFlash();

        $this->view('profile/index', [
            'pageTitle'    => 'Profil Saya',
            'user'         => $user,
            'activityLogs' => $activityLogs,   // FIX: nama variabel sesuai view
            'csrf_token'   => $csrfToken,
            'flash'        => $flash,
        ]);
    }

    /**
     * Update data profil (POST) — return JSON (AJAX)
     */
    public function update(): void
    {
        $this->requireAuth();

        if (!$this->validateCsrf()) {
            $this->json(['success' => false, 'message' => 'Permintaan tidak valid.'], 403);
        }

        $user      = $this->currentUser();
        // FIX: field name sesuai form di view (name, birth_date, avg_cycle)
        $name      = trim($_POST['name']       ?? '');
        $dob       = trim($_POST['birth_date'] ?? '');
        $cycleLen  = (int) ($_POST['avg_cycle'] ?? 28);

        // Validasi input
        $errors = [];

        if (empty($name) || strlen($name) < 2) {
            $errors['name'] = 'Nama minimal 2 karakter.';
        }
        if (strlen($name) > 100) {
            $errors['name'] = 'Nama maksimal 100 karakter.';
        }
        if (!empty($dob) && !$this->isValidDate($dob)) {
            $errors['birth_date'] = 'Format tanggal lahir tidak valid.';
        }
        if ($cycleLen < 21 || $cycleLen > 45) {
            $errors['avg_cycle'] = 'Panjang siklus harus antara 21–45 hari.';
        }

        if (!empty($errors)) {
            $this->json(['success' => false, 'message' => 'Data tidak valid.', 'errors' => $errors], 422);
        }

        try {
            // Handle upload avatar
            $avatarPath = null;
            if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
                $avatarPath = $this->handleAvatarUpload($_FILES['avatar'], $user['id']);
                if ($avatarPath === false) {
                    $this->json(['success' => false, 'message' => 'Gagal upload foto. Format harus JPG/PNG/GIF/WEBP, maks 2MB.'], 422);
                }
            }

            // Update data profil
            User::update($user['id'], [
                'name'             => htmlspecialchars($name, ENT_QUOTES, 'UTF-8'),
                'date_of_birth'    => $dob ?: null,
                'cycle_length_avg' => $cycleLen,
            ]);

            // Update avatar jika ada file baru
            if ($avatarPath) {
                User::updateAvatar($user['id'], $avatarPath);
            }

            // Refresh data session
            $updatedUser = User::findById($user['id']);
            if ($updatedUser) {
                Auth::refreshSession($updatedUser);
            }

            Auth::logActivity($user['id'], 'Update profil');

            $this->json(['success' => true, 'message' => 'Profil berhasil diperbarui.']);
        } catch (Exception $e) {
            error_log('ProfileController::update error: ' . $e->getMessage());
            $this->json(['success' => false, 'message' => 'Terjadi kesalahan saat memperbarui profil.'], 500);
        }
    }

    /**
     * Ganti password (POST) — return JSON (AJAX)
     */
    public function changePassword(): void
    {
        $this->requireAuth();

        if (!$this->validateCsrf()) {
            $this->json(['success' => false, 'message' => 'Permintaan tidak valid.'], 403);
        }

        $user = $this->currentUser();
        // FIX: field name sesuai form di view (old_password, new_password, confirm_password)
        $oldPassword     = $_POST['old_password']     ?? '';
        $newPassword     = $_POST['new_password']     ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        // Validasi
        $errors = [];
        if (empty($oldPassword)) {
            $errors['old_password'] = 'Password saat ini wajib diisi.';
        }
        if (empty($newPassword)) {
            $errors['new_password'] = 'Password baru wajib diisi.';
        } elseif (strlen($newPassword) < 8) {
            $errors['new_password'] = 'Password baru minimal 8 karakter.';
        }
        if ($newPassword !== $confirmPassword) {
            $errors['confirm_password'] = 'Konfirmasi password tidak cocok.';
        }

        if (!empty($errors)) {
            $this->json(['success' => false, 'message' => 'Data tidak valid.', 'errors' => $errors], 422);
        }

        try {
            $db   = getDB();
            $stmt = $db->prepare("SELECT password FROM users WHERE id = :id LIMIT 1");
            $stmt->execute([':id' => $user['id']]);
            $row  = $stmt->fetch();

            if (!$row || !password_verify($oldPassword, $row['password'])) {
                $this->json(['success' => false, 'message' => 'Password saat ini salah.', 'errors' => ['old_password' => 'Password saat ini salah.']], 422);
            }

            $result = User::updatePassword($user['id'], $newPassword);
            if (!$result) {
                throw new Exception('Gagal mengupdate password.');
            }

            Auth::logActivity($user['id'], 'Ganti password');

            $this->json(['success' => true, 'message' => 'Password berhasil diubah.']);
        } catch (Exception $e) {
            error_log('ProfileController::changePassword error: ' . $e->getMessage());
            $this->json(['success' => false, 'message' => 'Terjadi kesalahan saat mengganti password.'], 500);
        }
    }

    // ================================================================
    //  HELPER PRIVATE
    // ================================================================

    /**
     * Handle upload foto avatar
     */
    private function handleAvatarUpload(array $file, int $userId): string|false
    {
        $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $finfo        = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType     = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mimeType, $allowedMimes, true)) return false;
        if ($file['size'] > 2 * 1024 * 1024) return false;

        $ext      = match ($mimeType) {
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/gif'  => 'gif',
            'image/webp' => 'webp',
            default      => 'jpg',
        };
        $filename = 'avatar_' . $userId . '_' . time() . '.' . $ext;

        $uploadDir = defined('AVATAR_PATH') ? AVATAR_PATH : __DIR__ . '/../assets/uploads/avatars/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

        $destination = $uploadDir . $filename;
        if (!move_uploaded_file($file['tmp_name'], $destination)) return false;

        // Hapus avatar lama
        $db   = getDB();
        $stmt = $db->prepare("SELECT avatar FROM users WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $userId]);
        $row  = $stmt->fetch();
        if ($row && !empty($row['avatar']) && $row['avatar'] !== $filename) {
            $oldFile = $uploadDir . basename($row['avatar']);
            if (file_exists($oldFile)) @unlink($oldFile);
        }

        return $filename;
    }

    /**
     * Ambil aktivitas terakhir user
     * FIX: kolom query disesuaikan dengan yang ada di DB dan dipakai di view
     */
    private function getRecentActivities(int $userId, int $limit = 10): array
    {
        try {
            $db   = getDB();
            $stmt = $db->prepare(
                "SELECT action_type, description, device, ip_address, created_at
                 FROM activity_logs
                 WHERE user_id = :user_id
                 ORDER BY created_at DESC
                 LIMIT :limit"
            );
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':limit',   $limit,  PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            // Fallback: coba kolom 'activity' jika schema berbeda
            try {
                $db2   = getDB();
                $stmt2 = $db2->prepare(
                    "SELECT activity AS description, ip_address, created_at
                     FROM activity_logs
                     WHERE user_id = :user_id
                     ORDER BY created_at DESC
                     LIMIT :limit"
                );
                $stmt2->bindValue(':user_id', $userId, PDO::PARAM_INT);
                $stmt2->bindValue(':limit',   $limit,  PDO::PARAM_INT);
                $stmt2->execute();
                return $stmt2->fetchAll();
            } catch (PDOException $e2) {
                error_log('ProfileController::getRecentActivities error: ' . $e2->getMessage());
                return [];
            }
        }
    }

    /**
     * Validasi format tanggal Y-m-d
     */
    private function isValidDate(string $date): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }
}
