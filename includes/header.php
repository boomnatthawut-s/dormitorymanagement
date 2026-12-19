<?php
// Layout ส่วนบน: ต้องกำหนด $pageTitle และ $active ก่อน include
$pageTitle = $pageTitle ?? APP_NAME;
$active = $active ?? '';
$role = $_SESSION['role'] ?? '';

if ($role === 'admin') {
    $counts = db_one(
        "SELECT
            (SELECT COUNT(*) FROM tenant WHERE tenant_status = 'pending') AS approvals,
            (SELECT COUNT(*) FROM payment WHERE verify_status = 'pending') AS payments,
            (SELECT COUNT(*) FROM maintenance_request WHERE repair_status NOT IN ('เสร็จสิ้น','ยกเลิก')) AS repairs"
    );
    $menu = [
        ['dashboard', 'index.php', 'bi-house-door', 'หน้าหลัก', 0],
        ['งานประจำ', null],
        ['meter', 'meter.php', 'bi-lightning-charge', 'จดมิเตอร์ / ออกบิล', 0],
        ['payments', 'admin_payment.php', 'bi-receipt', 'ตรวจสลิป', (int)$counts['payments']],
        ['maintenance', 'admin_maintenance.php', 'bi-tools', 'งานซ่อม', (int)$counts['repairs']],
        ['approve', 'approve.php', 'bi-person-plus', 'ผู้สมัครใหม่', (int)$counts['approvals']],
        ['ข้อมูลหอพัก', null],
        ['rooms', 'rooms.php', 'bi-door-open', 'ห้องพัก', 0],
        ['contacts', 'admin_contact.php', 'bi-people', 'ผู้เช่า', 0],
        ['history', 'admin_history.php', 'bi-file-earmark-text', 'สัญญาและบิลทั้งหมด', 0],
        ['settings', 'settings.php', 'bi-gear', 'ตั้งค่า', 0],
    ];
    $tabs = ['dashboard' => 'หน้าหลัก', 'meter' => 'ออกบิล', 'payments' => 'ตรวจสลิป', 'maintenance' => 'งานซ่อม'];
    $roleLabel = 'ผู้ดูแลระบบ';
} else {
    $unpaid = (int)db_val(
        "SELECT COUNT(*) FROM bill b JOIN contract c ON c.contract_id = b.contract_id
         WHERE c.tenant_id = ? AND b.bill_status = 'pending'",
        [tenant_id()]
    );
    $menu = [
        ['dashboard', 'index.php', 'bi-house-door', 'หน้าหลัก', 0],
        ['payment', 'payment.php', 'bi-wallet2', 'จ่ายค่าเช่า', $unpaid],
        ['bills', 'payment_history.php', 'bi-receipt', 'บิลย้อนหลัง', 0],
        ['maintenance', 'maintenance.php', 'bi-tools', 'แจ้งซ่อม', 0],
        ['contract', 'contract.php', 'bi-file-earmark-text', 'สัญญาเช่า', 0],
        ['profile', 'profile.php', 'bi-person-gear', 'ข้อมูลส่วนตัว', 0],
    ];
    $tabs = ['dashboard' => 'หน้าหลัก', 'payment' => 'จ่ายเงิน', 'bills' => 'บิล', 'maintenance' => 'แจ้งซ่อม'];
    $roleLabel = 'ผู้เช่า';
}
$displayName = $_SESSION['fname'] ?? 'ผู้ใช้งาน';
$initial = mb_substr($displayName, 0, 1);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/app.css?v=<?= filemtime(__DIR__ . '/../assets/css/app.css') ?>" rel="stylesheet">
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
</head>
<body>
<div class="app">
    <aside class="sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="sidebar" aria-label="เมนูหลัก">
        <div class="sidebar-brand">
            <a href="index.php" aria-label="หน้าหลัก">
                <img src="assets/img/logo.png" alt="<?= e(APP_NAME) ?>">
            </a>
            <button type="button" class="btn-close d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="ปิดเมนู"></button>
        </div>
        <nav class="sidebar-nav">
            <?php foreach ($menu as $item): ?>
                <?php if ($item[1] === null): ?>
                    <div class="nav-section"><?= e($item[0]) ?></div>
                <?php else: [$key, $href, $icon, $label, $count] = $item; ?>
                    <a href="<?= e($href) ?>" class="nav-item<?= $active === $key ? ' active' : '' ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>>
                        <i class="bi <?= e($icon) ?>"></i>
                        <span><?= e($label) ?></span>
                        <?php if ($count > 0): ?><span class="nav-count"><?= $count ?></span><?php endif; ?>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-foot">
            <a href="logout.php" class="nav-item"><i class="bi bi-box-arrow-left"></i><span>ออกจากระบบ</span></a>
        </div>
    </aside>

    <div class="main">
        <header class="topbar">
            <a href="index.php" class="d-lg-none"><img src="assets/img/logo.png" alt="<?= e(APP_NAME) ?>" class="topbar-logo"></a>
            <div class="topbar-date d-none d-md-block"><?= thai_date(date('Y-m-d')) ?></div>
            <div class="dropdown ms-auto">
                <button class="user-btn" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="avatar"><?= e($initial) ?></span>
                    <span class="d-none d-sm-block text-start">
                        <span class="user-name"><?= e($displayName) ?></span>
                        <span class="user-role"><?= e($roleLabel) ?></span>
                    </span>
                    <i class="bi bi-chevron-down small text-muted"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <?php if ($role === 'tenant'): ?>
                        <li><a class="dropdown-item" href="profile.php"><i class="bi bi-person-gear me-2"></i>ข้อมูลส่วนตัว</a></li>
                    <?php else: ?>
                        <li><a class="dropdown-item" href="settings.php"><i class="bi bi-sliders me-2"></i>ตั้งค่าระบบ</a></li>
                    <?php endif; ?>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-left me-2"></i>ออกจากระบบ</a></li>
                </ul>
            </div>
        </header>

        <main class="content">
            <?php foreach (take_flashes() as $f): ?>
                <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show flash" role="alert">
                    <?= e($f['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="ปิด"></button>
                </div>
            <?php endforeach; ?>
