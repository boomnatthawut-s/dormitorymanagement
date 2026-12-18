<?php
require __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    redirect('index.php');
}

$error = '';
$lockedUntil = $_SESSION['login_locked_until'] ?? 0;

// รองรับรหัสผ่านเก่าที่ยังไม่ได้ hash แล้วแปลงให้เลย
function check_password(string $input, string $stored, callable $rehash): bool
{
    if (password_get_info($stored)['algoName'] !== 'unknown') {
        return password_verify($input, $stored);
    }
    if (hash_equals($stored, $input)) {
        $rehash(password_hash($input, PASSWORD_DEFAULT));
        return true;
    }
    return false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    if ($lockedUntil > time()) {
        $error = 'พยายามเข้าสู่ระบบผิดหลายครั้ง กรุณารอ ' . ($lockedUntil - time()) . ' วินาที';
    } elseif ($username === '' || $password === '') {
        $error = 'กรุณากรอกชื่อผู้ใช้และรหัสผ่าน';
    } else {
        $ok = false;
        $tenant = db_one('SELECT * FROM tenant WHERE tenant_username = ?', [$username]);
        if ($tenant && check_password($password, $tenant['tenant_password'], fn($h) => db_exec(
            'UPDATE tenant SET tenant_password = ? WHERE tenant_id = ?', [$h, $tenant['tenant_id']]))) {
            $ok = true;
            if ($tenant['tenant_status'] === 'pending') {
                $error = 'บัญชีของคุณอยู่ระหว่างรอผู้ดูแลอนุมัติ กรุณาติดต่อสำนักงานหอพัก';
            } elseif ($tenant['tenant_status'] !== 'active') {
                $error = 'บัญชีนี้ถูกปิดการใช้งานแล้ว (สิ้นสุดสัญญาเช่า)';
            } else {
                session_regenerate_id(true);
                $_SESSION['role'] = 'tenant';
                $_SESSION['tenant_id'] = $tenant['tenant_id'];
                $_SESSION['fname'] = $tenant['tenant_fname'];
                unset($_SESSION['login_fail'], $_SESSION['login_locked_until']);
                redirect('index.php');
            }
        }
        if (!$ok) {
            $admin = db_one('SELECT * FROM admin WHERE admin_username = ?', [$username]);
            if ($admin && check_password($password, $admin['admin_password'], fn($h) => db_exec(
                'UPDATE admin SET admin_password = ? WHERE admin_id = ?', [$h, $admin['admin_id']]))) {
                session_regenerate_id(true);
                $_SESSION['role'] = 'admin';
                $_SESSION['admin_id'] = $admin['admin_id'];
                $_SESSION['fname'] = $admin['admin_fname'];
                unset($_SESSION['login_fail'], $_SESSION['login_locked_until']);
                redirect('index.php');
            }
            $_SESSION['login_fail'] = ($_SESSION['login_fail'] ?? 0) + 1;
            if ($_SESSION['login_fail'] >= 5) {
                $_SESSION['login_locked_until'] = time() + 60;
                $_SESSION['login_fail'] = 0;
            }
            $error = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
        }
    }
}
$flashes = take_flashes();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>เข้าสู่ระบบ · <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/app.css?v=<?= filemtime(__DIR__ . '/assets/css/app.css') ?>" rel="stylesheet">
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
</head>
<body>
<div class="auth">
    <section class="auth-art">
        <a href="login.php" class="brand">
            <img src="assets/img/logo-mark-white.png" alt="" class="brand-logo">
            <span class="brand-name"><?= e(setting('dorm_name', APP_NAME)) ?></span>
        </a>
        <div>
            <h1>ระบบหอพักสำหรับผู้เช่าและเจ้าหน้าที่</h1>
            <div class="features">
                <div class="feature"><i class="bi bi-geo-alt"></i><span><?= e(setting('dorm_address')) ?></span></div>
                <div class="feature"><i class="bi bi-telephone"></i><span>สำนักงาน <?= e(setting('dorm_phone')) ?> (08:00–20:00 น.)</span></div>
            </div>
        </div>
        <div class="small" style="color:#8fa39f">ลืมรหัสผ่าน ติดต่อสำนักงานหอพัก</div>
    </section>

    <section class="auth-form">
        <div class="auth-card">
            <img src="assets/img/logo.png" alt="<?= e(APP_NAME) ?>" class="auth-logo mb-4">
            <h2 class="mb-1" style="font-size:28px">เข้าสู่ระบบ</h2>
            <p class="text-muted mb-4">ผู้เช่าและเจ้าหน้าที่ใช้หน้านี้เข้าระบบ</p>

            <?php foreach ($flashes as $f): ?>
                <div class="alert alert-<?= e($f['type']) ?> py-2"><?= e($f['message']) ?></div>
            <?php endforeach; ?>
            <?php if ($error): ?>
                <div class="alert alert-soft-danger py-2 d-flex gap-2" role="alert"><i class="bi bi-exclamation-circle mt-1"></i><span><?= e($error) ?></span></div>
            <?php endif; ?>

            <form method="post" novalidate>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="username">ชื่อผู้ใช้</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input type="text" id="username" name="username" class="form-control" value="<?= old('username') ?>" autocomplete="username" required autofocus>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="password">รหัสผ่าน</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" id="password" name="password" class="form-control" autocomplete="current-password" required>
                        <button class="btn btn-light" type="button" id="togglePw" aria-label="แสดงรหัสผ่าน"><i class="bi bi-eye"></i></button>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-lg w-100">เข้าสู่ระบบ</button>
            </form>

            <p class="text-center mt-4 mb-4 text-muted">ยังไม่มีบัญชีผู้เช่า? <a href="register.php" class="fw-semibold">สมัครเข้าพัก</a></p>

            <div class="demo-box">
                <div class="fw-semibold mb-1">Demo</div>
                <div class="d-flex justify-content-between"><span>แอดมิน: admin / admin123</span><button type="button" data-fill="admin|admin123">กรอกให้</button></div>
                <div class="d-flex justify-content-between"><span>ผู้เช่า: tenant / tenant123</span><button type="button" data-fill="tenant|tenant123">กรอกให้</button></div>
            </div>
        </div>
    </section>
</div>
<script>
    document.getElementById('togglePw').addEventListener('click', function () {
        const pw = document.getElementById('password');
        pw.type = pw.type === 'password' ? 'text' : 'password';
        this.innerHTML = pw.type === 'password' ? '<i class="bi bi-eye"></i>' : '<i class="bi bi-eye-slash"></i>';
    });
    document.querySelectorAll('[data-fill]').forEach((b) => b.addEventListener('click', () => {
        const [u, p] = b.dataset.fill.split('|');
        document.getElementById('username').value = u;
        document.getElementById('password').value = p;
    }));
</script>
</body>
</html>
