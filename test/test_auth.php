<?php
/**
 * test/test_auth.php
 * Testing manual untuk Auth Flow — CycleJels
 * Jalankan via CLI: php test/test_auth.php
 * Atau via browser: http://localhost/cycle-j/test/test_auth.php
 *
 * ⚠️  HAPUS folder test/ sebelum deploy ke production!
 */

define('ROOT', dirname(__DIR__));
require_once ROOT . '/config/config.php';
require_once ROOT . '/config/database.php';

// ─── Helper ───────────────────────────────────────────────
$pass  = 0;
$fail  = 0;
$tests = [];

function test(string $name, bool $result, string $detail = ''): void {
    global $pass, $fail, $tests;
    $status  = $result ? 'PASS' : 'FAIL';
    $icon    = $result ? '✅' : '❌';
    $tests[] = compact('name', 'status', 'icon', 'detail');
    $result ? $pass++ : $fail++;
}

function dbQuery(string $sql, array $params = []): mixed {
    $pdo  = getDB();
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

// ─── Cleanup sebelum test ──────────────────────────────────
$testEmail = 'test_runner_' . time() . '@cyclej.test';
dbQuery("DELETE FROM users WHERE email LIKE 'test_runner_%@cyclej.test'");

// ─────────────────────────────────────────────────────────
// TEST 1: Koneksi database
// ─────────────────────────────────────────────────────────
try {
    $pdo = getDB();
    test('Koneksi database', true, 'PDO terhubung ke cyclej_db');
} catch (Exception $e) {
    test('Koneksi database', false, $e->getMessage());
}

// ─────────────────────────────────────────────────────────
// TEST 2: Tabel wajib tersedia
// ─────────────────────────────────────────────────────────
$tables = ['users', 'cycles', 'mood_logs', 'password_resets', 'activity_logs'];
foreach ($tables as $tbl) {
    try {
        $r = dbQuery("SELECT COUNT(*) FROM `$tbl`")->fetchColumn();
        test("Tabel '$tbl' tersedia", true, "Jumlah baris: $r");
    } catch (Exception $e) {
        test("Tabel '$tbl' tersedia", false, $e->getMessage());
    }
}

// ─────────────────────────────────────────────────────────
// TEST 3: Register — user baru berhasil dibuat
// ─────────────────────────────────────────────────────────
try {
    $hash = password_hash('TestPass123!', PASSWORD_BCRYPT);
    dbQuery(
        "INSERT INTO users (name, email, password) VALUES (?, ?, ?)",
        ['Test Runner', $testEmail, $hash]
    );
    $newUser = dbQuery("SELECT * FROM users WHERE email = ?", [$testEmail])->fetch(PDO::FETCH_ASSOC);
    test('Register user baru', !empty($newUser['id']), "User ID: " . ($newUser['id'] ?? '-'));
} catch (Exception $e) {
    test('Register user baru', false, $e->getMessage());
}

// ─────────────────────────────────────────────────────────
// TEST 4: Register — email duplikat harus gagal
// ─────────────────────────────────────────────────────────
try {
    $hash = password_hash('AnotherPass!', PASSWORD_BCRYPT);
    dbQuery(
        "INSERT INTO users (name, email, password) VALUES (?, ?, ?)",
        ['Duplicate', $testEmail, $hash]
    );
    test('Register email duplikat ditolak', false, 'Seharusnya throw exception');
} catch (PDOException $e) {
    $isDuplicate = str_contains($e->getMessage(), 'Duplicate entry');
    test('Register email duplikat ditolak', $isDuplicate, 'SQLSTATE: ' . $e->getCode());
}

// ─────────────────────────────────────────────────────────
// TEST 5: Login — password benar
// ─────────────────────────────────────────────────────────
$user = dbQuery("SELECT * FROM users WHERE email = ?", [$testEmail])->fetch(PDO::FETCH_ASSOC);
if ($user) {
    $loginOk = password_verify('TestPass123!', $user['password']);
    test('Login password benar', $loginOk, 'password_verify() = ' . ($loginOk ? 'true' : 'false'));
}

// ─────────────────────────────────────────────────────────
// TEST 6: Login — password salah
// ─────────────────────────────────────────────────────────
if ($user) {
    $loginFail = password_verify('WrongPassword!', $user['password']);
    test('Login password salah ditolak', !$loginFail, 'Harus return false');
}

// ─────────────────────────────────────────────────────────
// TEST 7: Login — user tidak terdaftar
// ─────────────────────────────────────────────────────────
$ghost = dbQuery("SELECT id FROM users WHERE email = ?", ['hantu@tidak.ada'])->fetch();
test('Login email tidak ada', $ghost === false, 'Query harus return false');

// ─────────────────────────────────────────────────────────
// TEST 8: Forgot password — generate & simpan token
// ─────────────────────────────────────────────────────────
if ($user) {
    $token     = bin2hex(random_bytes(32));
    $expiresAt = date('Y-m-d H:i:s', time() + TOKEN_EXPIRY);
    dbQuery(
        "INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)",
        [$user['id'], $token, $expiresAt]
    );
    $saved = dbQuery("SELECT * FROM password_resets WHERE token = ?", [$token])->fetch(PDO::FETCH_ASSOC);
    test('Token reset disimpan ke DB', !empty($saved['id']), "Token (8 char): " . substr($token, 0, 8) . '...');

    // ─────────────────────────────────────────────────────
    // TEST 9: Token valid & belum expired
    // ─────────────────────────────────────────────────────
    $validToken = dbQuery(
        "SELECT * FROM password_resets WHERE token = ? AND used = 0 AND expires_at > NOW()",
        [$token]
    )->fetch(PDO::FETCH_ASSOC);
    test('Token valid (belum expired & belum dipakai)', !empty($validToken), 'expires_at: ' . ($saved['expires_at'] ?? '-'));

    // ─────────────────────────────────────────────────────
    // TEST 10: Token kadaluarsa tidak bisa dipakai
    // ─────────────────────────────────────────────────────
    $expiredToken = bin2hex(random_bytes(32));
    $expiredAt    = date('Y-m-d H:i:s', time() - 3600); // 1 jam lalu
    dbQuery(
        "INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)",
        [$user['id'], $expiredToken, $expiredAt]
    );
    $shouldBeNull = dbQuery(
        "SELECT * FROM password_resets WHERE token = ? AND used = 0 AND expires_at > NOW()",
        [$expiredToken]
    )->fetch();
    test('Token kadaluarsa ditolak', $shouldBeNull === false, 'Harus return false');

    // ─────────────────────────────────────────────────────
    // TEST 11: Reset password — update & mark token used
    // ─────────────────────────────────────────────────────
    $newHash = password_hash('NewSecurePass!99', PASSWORD_BCRYPT);
    dbQuery("UPDATE users SET password = ? WHERE id = ?", [$newHash, $user['id']]);
    dbQuery("UPDATE password_resets SET used = 1 WHERE token = ?", [$token]);

    $updatedUser  = dbQuery("SELECT password FROM users WHERE id = ?", [$user['id']])->fetch(PDO::FETCH_ASSOC);
    $tokenMarked  = dbQuery("SELECT used FROM password_resets WHERE token = ?", [$token])->fetchColumn();
    $passChanged  = password_verify('NewSecurePass!99', $updatedUser['password']);
    test('Password berhasil direset', $passChanged, 'password_verify() dengan password baru = true');
    test('Token ditandai sudah dipakai (used=1)', (int)$tokenMarked === 1, "used = $tokenMarked");
}

// ─── Cleanup ──────────────────────────────────────────────
dbQuery("DELETE FROM users WHERE email LIKE 'test_runner_%@cyclej.test'");

// ─── Output ───────────────────────────────────────────────
$isCLI = PHP_SAPI === 'cli';
if ($isCLI) {
    echo "\n=== TEST AUTH — CycleJels ===\n\n";
    foreach ($tests as $t) {
        $detail = $t['detail'] ? " ({$t['detail']})" : '';
        echo "{$t['icon']} [{$t['status']}] {$t['name']}{$detail}\n";
    }
    echo "\n─────────────────────────\n";
    echo "Hasil: {$pass} PASS, {$fail} FAIL\n";
    echo ($fail === 0) ? "🎉 Semua test lulus!\n\n" : "⚠️  Ada {$fail} test gagal. Periksa log di atas.\n\n";
} else {
    // Browser output
    header('Content-Type: text/html; charset=utf-8');
    $total = $pass + $fail;
    echo "<!DOCTYPE html><html lang='id'><head><meta charset='UTF-8'><title>Test Auth — CycleJels</title>";
    echo "<style>body{font-family:system-ui,sans-serif;max-width:700px;margin:2rem auto;padding:0 1rem;background:#fff8f8}
    h1{color:#98415e}.card{background:#fff;border-radius:12px;padding:1rem;margin:.5rem 0;border:1px solid #efdfe1;display:flex;gap:.75rem;align-items:flex-start}
    .pass{border-left:4px solid #16a34a}.fail{border-left:4px solid #dc2626}
    .label{font-weight:600;font-size:.9rem}.detail{font-size:.8rem;color:#666;margin-top:.25rem}
    .summary{margin-top:1.5rem;padding:1rem;border-radius:12px;font-weight:700;text-align:center;font-size:1.1rem}
    .ok{background:#f0fdf4;color:#16a34a}.err{background:#fef2f2;color:#dc2626}</style></head><body>";
    echo "<h1>🌸 Test Auth — CycleJels</h1><p>Total: <b>$total</b> test | <b style='color:#16a34a'>$pass PASS</b> | <b style='color:#dc2626'>$fail FAIL</b></p>";
    foreach ($tests as $t) {
        $cls = $t['status'] === 'PASS' ? 'pass' : 'fail';
        echo "<div class='card $cls'><span style='font-size:1.25rem'>{$t['icon']}</span><div><div class='label'>{$t['name']}</div>" . ($t['detail'] ? "<div class='detail'>{$t['detail']}</div>" : '') . "</div></div>";
    }
    $sumCls = $fail === 0 ? 'ok' : 'err';
    $sumMsg = $fail === 0 ? '🎉 Semua test lulus!' : "⚠️ {$fail} test gagal — periksa konfigurasi.";
    echo "<div class='summary $sumCls'>$sumMsg</div>";
    echo "<p style='color:#888;font-size:.8rem;margin-top:1rem'>⚠️ Hapus folder <code>test/</code> sebelum deploy ke production.</p>";
    echo "</body></html>";
}
