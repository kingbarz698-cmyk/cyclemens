<?php
// ============================================================
//  models/User.php
// ============================================================

class User
{
    public static function findByEmail(string $email): ?array
    {
        try {
            $stmt = getDB()->prepare(
                "SELECT * FROM users WHERE email = :email LIMIT 1"
            );
            $stmt->execute([':email' => $email]);
            return $stmt->fetch() ?: null;
        } catch (PDOException $e) {
            error_log('User::findByEmail: ' . $e->getMessage());
            return null;
        }
    }

    public static function findById(int $id): ?array
    {
        try {
            $stmt = getDB()->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
            $stmt->execute([':id' => $id]);
            return $stmt->fetch() ?: null;
        } catch (PDOException $e) {
            error_log('User::findById: ' . $e->getMessage());
            return null;
        }
    }

    public static function create(array $data): int|false
    {
        try {
            $stmt = getDB()->prepare(
                "INSERT INTO users (name, email, password) VALUES (:name, :email, :password)"
            );
            $stmt->execute([
                ':name'     => $data['name'],
                ':email'    => $data['email'],
                ':password' => password_hash($data['password'], PASSWORD_BCRYPT),
            ]);
            return (int) getDB()->lastInsertId();
        } catch (PDOException $e) {
            error_log('User::create: ' . $e->getMessage());
            return false;
        }
    }

    public static function updatePassword(int $userId, string $newPassword): bool
    {
        try {
            $stmt = getDB()->prepare(
                "UPDATE users SET password = :password WHERE id = :id"
            );
            $stmt->execute([
                ':password' => password_hash($newPassword, PASSWORD_BCRYPT),
                ':id'       => $userId,
            ]);
            return true;
        } catch (PDOException $e) {
            error_log('User::updatePassword: ' . $e->getMessage());
            return false;
        }
    }

    public static function update(int $userId, array $data): bool
    {
        try {
            $stmt = getDB()->prepare(
                "UPDATE users
                 SET name = :name, date_of_birth = :dob,
                     cycle_length_avg = :cycle, period_length_avg = :period,
                     updated_at = NOW()
                 WHERE id = :id"
            );
            $stmt->execute([
                ':name'   => $data['name'],
                ':dob'    => $data['date_of_birth'] ?? null,
                ':cycle'  => $data['cycle_length_avg']  ?? 28,
                ':period' => $data['period_length_avg'] ?? 5,
                ':id'     => $userId,
            ]);
            return true;
        } catch (PDOException $e) {
            error_log('User::update: ' . $e->getMessage());
            return false;
        }
    }

    public static function updateAvatar(int $userId, string $avatarPath): bool
    {
        try {
            $stmt = getDB()->prepare(
                "UPDATE users SET avatar = :avatar, updated_at = NOW() WHERE id = :id"
            );
            $stmt->execute([':avatar' => $avatarPath, ':id' => $userId]);
            return true;
        } catch (PDOException $e) {
            error_log('User::updateAvatar: ' . $e->getMessage());
            return false;
        }
    }

    public static function getActivityLogs(int $userId, int $limit = 10): array
    {
        try {
            $stmt = getDB()->prepare(
                "SELECT activity, device, ip_address, created_at
                 FROM activity_logs
                 WHERE user_id = :id
                 ORDER BY created_at DESC
                 LIMIT :limit"
            );
            $stmt->bindValue(':id',    $userId, PDO::PARAM_INT);
            $stmt->bindValue(':limit', $limit,  PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log('User::getActivityLogs: ' . $e->getMessage());
            return [];
        }
    }
}
