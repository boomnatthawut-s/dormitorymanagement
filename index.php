<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();

$pageTitle = 'แดชบอร์ด';
$active = 'dashboard';

if (is_admin()) {
    $thisMonth = date('Y-m');
    $stats = db_one(
        "SELECT
            (SELECT COALESCE(SUM(total_paid),0) FROM payment WHERE verify_status='verified' AND DATE_FORMAT(verified_at,'%Y-%m') = ?) AS income_month,
            (SELECT COALESCE(SUM(total_paid),0) FROM payment WHERE verify_status='verified' AND DATE_FORMAT(verified_at,'%Y-%m') = ?) AS income_prev,
            (SELECT COUNT(*) FROM bill WHERE bill_status='pending') AS unpaid_count,
            (SELECT COALESCE(SUM(net_total),0) FROM bill WHERE bill_status='pending') AS unpaid_total,
            (SELECT COUNT(*) FROM bill WHERE bill_status='pending' AND due_date < CURDATE()) AS overdue_count,
            (SELECT COUNT(*) FROM room) AS rooms_total,
            (SELECT COUNT(*) FROM room WHERE room_status='ไม่ว่าง') AS rooms_occupied,
            (SELECT COUNT(*) FROM room WHERE room_status='ว่าง') AS rooms_vacant,
            (SELECT COUNT(*) FROM maintenance_request WHERE repair_status NOT IN ('เสร็จสิ้น','ยกเลิก')) AS repairs_open,
            (SELECT COALESCE(SUM(spare_part_cost),0) FROM maintenance_request WHERE DATE_FORMAT(request_date,'%Y-%m') = ?) AS repair_cost_month",
        [$thisMonth, date('Y-m', strtotime('first day of last month')), $thisMonth]
    );
    $occupancy = $stats['rooms_total'] ? round($stats['rooms_occupied'] / $stats['rooms_total'] * 100) : 0;

    $monthly = db_all(
        "SELECT bill_month, SUM(room_rent) rent, SUM(electric_total) elec, SUM(water_total) water, SUM(penalty_total) penalty
         FROM bill WHERE bill_status='paid' GROUP BY bill_month ORDER BY bill_month DESC LIMIT 6"
    );
    $monthly = array_reverse($monthly);

    $todo = [];
    $n = (int)db_val("SELECT COUNT(*) FROM tenant WHERE tenant_status='pending'");
    if ($n) $todo[] = ['bi-person-plus', 'tone-info', "ผู้สมัครเข้าพักรออนุมัติ $n ราย", 'approve.php'];
    $n = (int)db_val("SELECT COUNT(*) FROM payment WHERE verify_status='pending'");
    if ($n) $todo[] = ['bi-receipt', 'tone-warning', "สลิปโอนเงินรอตรวจสอบ $n รายการ", 'admin_payment.php'];
    if ($stats['overdue_count']) $todo[] = ['bi-exclamation-triangle', 'tone-danger', "บิลเกินกำหนดชำระ {$stats['overdue_count']} รายการ", 'admin_history.php#bills'];
    $n = (int)db_val("SELECT COUNT(*) FROM maintenance_request WHERE repair_status='รอดำเนินการ'");
    if ($n) $todo[] = ['bi-tools', 'tone-accent', "แจ้งซ่อมใหม่ยังไม่รับเรื่อง $n รายการ", 'admin_maintenance.php'];
    $billMonth = date('Y-m', strtotime('first day of last month'));
    $n = (int)db_val(
        "SELECT COUNT(*) FROM contract c WHERE c.contract_status='active' AND c.start_date <= LAST_DAY(?)
         AND NOT EXISTS (SELECT 1 FROM bill b WHERE b.contract_id=c.contract_id AND b.bill_month=?)",
        [$billMonth . '-01', $billMonth]
    );
    if ($n) $todo[] = ['bi-lightning-charge', 'tone-primary', "ยังไม่ออกบิลรอบ " . thai_month($billMonth) . " $n ห้อง", 'meter.php'];
    $expiring = db_all(
        "SELECT c.room_id, c.end_date, t.tenant_fname FROM contract c JOIN tenant t ON t.tenant_id=c.tenant_id
         WHERE c.contract_status='active' AND c.end_date <= DATE_ADD(CURDATE(), INTERVAL 45 DAY) ORDER BY c.end_date"
    );
    foreach ($expiring as $x) {
        $todo[] = ['bi-calendar-x', 'tone-warning', "สัญญาห้อง {$x['room_id']} ({$x['tenant_fname']}) หมดอายุ " . thai_date($x['end_date']), 'admin_history.php'];
    }

    $rooms = db_all(
        "SELECT r.*, t.tenant_fname, t.tenant_lname, t.tenant_phone, c.end_date, c.contract_status,
            (SELECT GROUP_CONCAT(CONCAT(asset_name, ' (', asset_condition, ')') SEPARATOR '|') FROM room_asset a WHERE a.room_id=r.room_id) AS assets,
            (SELECT COUNT(*) FROM bill b WHERE b.room_id=r.room_id AND b.bill_status='pending') AS unpaid
         FROM room r
         LEFT JOIN contract c ON c.room_id=r.room_id AND c.contract_status IN ('active','pending')
         LEFT JOIN tenant t ON t.tenant_id=c.tenant_id
         ORDER BY r.floor, r.room_id"
    );
    $byFloor = [];
    foreach ($rooms as $r) {
        $byFloor[$r['floor']][] = $r;
    }
    $recentPayments = db_all(
        "SELECT p.*, b.room_id, b.bill_month FROM payment p JOIN bill b ON b.bill_id=p.bill_id
         ORDER BY p.payment_date DESC LIMIT 5"
    );
} else {
    $tid = tenant_id();
    $contract = active_contract($tid);
    $unpaidBills = db_all(
        "SELECT b.*, (SELECT verify_status FROM payment p WHERE p.bill_id=b.bill_id ORDER BY payment_date DESC LIMIT 1) AS pay_status
         FROM bill b JOIN contract c ON c.contract_id=b.contract_id
         WHERE c.tenant_id=? AND b.bill_status='pending' ORDER BY b.bill_month",
        [$tid]
    );
    $outstanding = array_sum(array_map(fn($b) => $b['pay_status'] === 'pending' ? 0 : (float)$b['net_total'], $unpaidBills));
    $waitingVerify = array_filter($unpaidBills, fn($b) => $b['pay_status'] === 'pending');
    $toPay = array_values(array_filter($unpaidBills, fn($b) => $b['pay_status'] !== 'pending'));
    $isLate = $toPay && $toPay[0]['due_date'] < date('Y-m-d');
    $usage = db_all(
        "SELECT b.bill_month, b.electric_units, b.net_total FROM bill b JOIN contract c ON c.contract_id=b.contract_id
         WHERE c.tenant_id=? ORDER BY b.bill_month DESC LIMIT 6",
        [$tid]
    );
    $usage = array_reverse($usage);
    $repairs = db_all("SELECT * FROM maintenance_request WHERE tenant_id=? ORDER BY request_date DESC, request_id DESC LIMIT 3", [$tid]);
}

require __DIR__ . '/includes/header.php';
?>

<?php if (is_admin()): ?>
    <div class="page-head">
        <div>
            <h1>ภาพรวมหอพัก</h1>
        </div>
        <div class="d-flex gap-2">
            <a href="meter.php" class="btn btn-primary"><i class="bi bi-lightning-charge me-1"></i>ออกบิลประจำเดือน</a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="panel stat">
                <div class="stat-label"><span class="stat-icon tone-success"><i class="bi bi-cash-coin"></i></span>รายรับเดือนนี้</div>
                <div class="stat-value"><?= money($stats['income_month']) ?></div>
                <div class="stat-meta">ตรวจสลิปแล้ว · เดือนก่อน <?= money($stats['income_prev']) ?></div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <a href="admin_history.php#bills" class="panel stat d-block text-reset">
                <div class="stat-label"><span class="stat-icon tone-danger"><i class="bi bi-receipt"></i></span>ยอดค้างชำระ</div>
                <div class="stat-value"><?= money($stats['unpaid_total']) ?></div>
                <div class="stat-meta"><?= (int)$stats['unpaid_count'] ?> บิล · เกินกำหนด <?= (int)$stats['overdue_count'] ?> บิล</div>
            </a>
        </div>
        <div class="col-sm-6 col-xl-3">
            <a href="rooms.php" class="panel stat d-block text-reset">
                <div class="stat-label"><span class="stat-icon tone-info"><i class="bi bi-door-closed"></i></span>อัตราการเข้าพัก</div>
                <div class="stat-value"><?= $occupancy ?>%</div>
                <div class="mini-bar my-1"><span style="width: <?= $occupancy ?>%"></span></div>
                <div class="stat-meta">มีผู้เช่า <?= (int)$stats['rooms_occupied'] ?>/<?= (int)$stats['rooms_total'] ?> ห้อง · ว่าง <?= (int)$stats['rooms_vacant'] ?> ห้อง</div>
            </a>
        </div>
        <div class="col-sm-6 col-xl-3">
            <a href="admin_maintenance.php" class="panel stat d-block text-reset">
                <div class="stat-label"><span class="stat-icon tone-accent"><i class="bi bi-tools"></i></span>งานซ่อมที่ยังไม่เสร็จ</div>
                <div class="stat-value"><?= (int)$stats['repairs_open'] ?> <span class="fs-6 fw-normal text-muted">งาน</span></div>
                <div class="stat-meta">ค่าซ่อมเดือนนี้ <?= money($stats['repair_cost_month']) ?></div>
            </a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-xl-8">
            <div class="panel h-100">
                <div class="panel-head">
                    <div><h2>รายรับตามรอบบิล</h2><div class="sub">เฉพาะบิลที่ชำระแล้ว 6 รอบล่าสุด</div></div>
                </div>
                <div class="panel-body"><div class="chart-box"><canvas id="incomeChart" aria-label="กราฟรายรับตามรอบบิล" role="img"></canvas></div></div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="panel h-100">
                <div class="panel-head"><h2>ต้องจัดการ</h2><span class="chip chip-muted chip-plain"><?= count($todo) ?></span></div>
                <?php if (!$todo): ?>
                    <div class="empty"><i class="bi bi-check2-circle"></i><div class="title">ไม่มีงานค้าง</div></div>
                <?php else: ?>
                    <div class="list-group list-group-flush rounded-bottom">
                        <?php foreach ($todo as [$icon, $tone, $text, $href]): ?>
                            <a href="<?= e($href) ?>" class="list-group-item list-group-item-action d-flex align-items-center gap-3 py-3 px-4">
                                <span class="stat-icon <?= $tone ?>"><i class="bi <?= $icon ?>"></i></span>
                                <span class="flex-grow-1"><?= e($text) ?></span>
                                <i class="bi bi-chevron-right text-muted"></i>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-8">
            <div class="panel">
                <div class="panel-head flex-wrap">
                    <div><h2>ผังห้องพัก</h2><div class="sub">คลิกที่ห้องเพื่อดูรายละเอียด</div></div>
                    <div class="legend">
                        <span style="--c:var(--success)">ว่าง</span><span style="--c:var(--info)">มีผู้เช่า</span>
                        <span style="--c:#e0a100">จอง</span><span style="--c:#9aa19e">ปิดปรับปรุง</span>
                    </div>
                </div>
                <div class="panel-body">
                    <?php foreach ($byFloor as $floor => $list): ?>
                        <div class="floor-label">ชั้น <?= (int)$floor ?></div>
                        <div class="room-grid mb-3">
                            <?php foreach ($list as $r): ?>
                                <button type="button" class="room-tile" data-status="<?= e($r['room_status']) ?>"
                                        data-bs-toggle="modal" data-bs-target="#roomModal" data-room='<?= e(json_encode($r, JSON_UNESCAPED_UNICODE)) ?>'>
                                    <div class="d-flex justify-content-between align-items-start">
                                        <span class="no"><?= e($r['room_id']) ?></span>
                                        <?php if ($r['unpaid'] > 0): ?><span class="chip chip-danger chip-plain" title="มีบิลค้างชำระ"><?= (int)$r['unpaid'] ?> บิล</span><?php endif; ?>
                                    </div>
                                    <div class="type"><?= e($r['room_type']) ?> · <?= money($r['monthly_rent']) ?></div>
                                    <div class="who"><?= $r['tenant_fname'] ? '<i class="bi bi-person me-1"></i>' . e($r['tenant_fname'] . ' ' . $r['tenant_lname']) : '<span class="text-muted">' . e($r['room_status']) . '</span>' ?></div>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="panel h-100">
                <div class="panel-head"><h2>การชำระเงินล่าสุด</h2><a href="admin_payment.php" class="small">ดูทั้งหมด</a></div>
                <div class="list-group list-group-flush">
                    <?php foreach ($recentPayments as $p): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center px-4 py-3">
                            <div>
                                <div class="fw-semibold">ห้อง <?= e($p['room_id']) ?> <span class="text-muted fw-normal small">· <?= thai_month($p['bill_month'], true) ?></span></div>
                                <div class="small text-muted"><?= thai_date($p['payment_date'], true) ?></div>
                            </div>
                            <div class="text-end">
                                <div class="num fw-semibold"><?= money($p['total_paid']) ?></div>
                                <?= payment_badge($p['verify_status']) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- รายละเอียดห้อง (เติมข้อมูลด้วย JS) -->
    <div class="modal fade" id="roomModal" tabindex="-1" aria-labelledby="roomModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="roomModalTitle">ห้อง</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิด"></button>
                </div>
                <div class="modal-body" id="roomModalBody"></div>
                <div class="modal-footer"><a href="rooms.php" class="btn btn-light">จัดการห้องพัก</a></div>
            </div>
        </div>
    </div>

    <?php
    $chart = [
        'labels' => array_map(fn($m) => thai_month($m['bill_month'], true), $monthly),
        'rent' => array_map(fn($m) => (float)$m['rent'], $monthly),
        'elec' => array_map(fn($m) => (float)$m['elec'], $monthly),
        'water' => array_map(fn($m) => (float)$m['water'], $monthly),
        'penalty' => array_map(fn($m) => (float)$m['penalty'], $monthly),
    ];
    $pageScripts = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
    const D = ' . json_encode($chart, JSON_UNESCAPED_UNICODE) . ';
    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    Chart.defaults.color = "#6b7471";
    new Chart(document.getElementById("incomeChart"), {
        type: "bar",
        data: { labels: D.labels, datasets: [
            { label: "ค่าเช่า", data: D.rent, backgroundColor: "#172a4e" },
            { label: "ค่าไฟ", data: D.elec, backgroundColor: "#c9a227" },
            { label: "ค่าน้ำ", data: D.water, backgroundColor: "#5aa9e6" },
            { label: "ค่าปรับ", data: D.penalty, backgroundColor: "#d9574f" }
        ]},
        options: {
            maintainAspectRatio: false,
            datasets: { bar: { borderRadius: 4, maxBarThickness: 46 } },
            scales: { x: { stacked: true, grid: { display: false } },
                      y: { stacked: true, grid: { color: "#eeece6" }, ticks: { callback: v => "฿" + v.toLocaleString() } } },
            plugins: { legend: { position: "bottom", labels: { usePointStyle: true, boxWidth: 8 } },
                       tooltip: { callbacks: { label: c => c.dataset.label + ": ฿" + c.parsed.y.toLocaleString(undefined,{minimumFractionDigits:2}) } } }
        }
    });

    const esc = s => String(s ?? "").replace(/[&<>"\']/g, c => ({"&":"&amp;","<":"&lt;",">":"&gt;","\"":"&quot;","\'":"&#39;"}[c]));
    document.getElementById("roomModal").addEventListener("show.bs.modal", e => {
        const r = JSON.parse(e.relatedTarget.dataset.room);
        document.getElementById("roomModalTitle").textContent = "ห้อง " + r.room_id + " · ชั้น " + r.floor;
        const assets = (r.assets || "").split("|").filter(Boolean).map(a => "<li>" + esc(a) + "</li>").join("") || "<li class=\"text-muted\">ยังไม่มีรายการ</li>";
        const tenant = r.tenant_fname
            ? `<dl class="kv"><dt>ชื่อ</dt><dd>${esc(r.tenant_fname)} ${esc(r.tenant_lname)}</dd>
               <dt>โทร</dt><dd><a href="tel:${esc(r.tenant_phone)}">${esc(r.tenant_phone)}</a></dd>
               <dt>สถานะสัญญา</dt><dd>${r.contract_status === "pending" ? "รออนุมัติ" : "สิ้นสุด " + esc(r.end_date)}</dd>
               <dt>บิลค้าง</dt><dd>${r.unpaid > 0 ? "<span class=\"text-danger\">" + r.unpaid + " บิล</span>" : "ไม่มี"}</dd></dl>`
            : "<p class=\"text-muted mb-0\">ยังไม่มีผู้เช่า</p>";
        document.getElementById("roomModalBody").innerHTML =
            `<div class="d-flex justify-content-between mb-3"><span>${esc(r.room_type)} · ฿${Number(r.monthly_rent).toLocaleString()}/เดือน</span><span class="chip chip-muted">${esc(r.room_status)}</span></div>
             <div class="form-section mt-0"><i class="bi bi-person"></i> ผู้เช่า</div>${tenant}
             <div class="form-section"><i class="bi bi-box-seam"></i> ทรัพย์สินในห้อง</div><ul class="mb-0 ps-3">${assets}</ul>`;
    });
    </script>';
    ?>

<?php else: ?>
    <div class="page-head">
        <div>
            <h1>สวัสดีคุณ<?= e($_SESSION['fname']) ?></h1>
            <p><?= $contract ? 'ห้อง ' . e($contract['room_id']) . ' · ' . e($contract['room_type']) . ' ชั้น ' . (int)$contract['floor'] : 'ยังไม่มีสัญญาเช่าที่ใช้งานอยู่' ?></p>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-7">
            <?php if ($toPay): ?>
                <div class="hero <?= $isLate ? 'is-late' : '' ?> h-100">
                    <div class="label"><?= $isLate ? '<i class="bi bi-exclamation-triangle me-1"></i>เกินกำหนดชำระ · มีค่าปรับวันละ ' . money(setting('penalty_per_day')) : 'ยอดที่ต้องชำระ' ?></div>
                    <div class="amount my-2"><?= money($outstanding) ?></div>
                    <div class="mb-3" style="opacity:.9">
                        <?= count($toPay) ?> บิล · รอบ <?= e(implode(', ', array_map(fn($b) => thai_month($b['bill_month']), $toPay))) ?><br>
                        ครบกำหนด <?= thai_date($toPay[0]['due_date']) ?>
                    </div>
                    <a href="payment.php" class="btn btn-light px-4"><i class="bi bi-wallet2 me-1"></i>ชำระเงิน</a>
                    <a href="payment_history.php" class="btn btn-link text-white">ดูรายละเอียดบิล</a>
                </div>
            <?php else: ?>
                <div class="hero is-clear h-100">
                    <div class="label"><i class="bi bi-check-circle me-1"></i>สถานะการชำระเงิน</div>
                    <div class="amount my-2">ไม่มียอดค้างชำระ</div>
                    <div class="mb-3" style="opacity:.9">
                        <?= $waitingVerify ? 'ส่งสลิปแล้ว ' . count($waitingVerify) . ' รายการ รอเจ้าหน้าที่ตรวจสอบ' : 'ชำระครบทุกบิลแล้ว' ?>
                    </div>
                    <a href="payment_history.php" class="btn btn-light px-4">ดูประวัติบิล</a>
                </div>
            <?php endif; ?>
        </div>
        <div class="col-lg-5">
            <div class="panel h-100">
                <div class="panel-head"><h2>สัญญาเช่าของฉัน</h2><a href="contract.php" class="small">รายละเอียด</a></div>
                <div class="panel-body">
                    <?php if ($contract):
                        $total = max(1, (strtotime($contract['end_date']) - strtotime($contract['start_date'])) / 86400);
                        $used = min($total, max(0, (time() - strtotime($contract['start_date'])) / 86400));
                        $left = days_until($contract['end_date']); ?>
                        <div class="d-flex justify-content-between align-items-end mb-2">
                            <div><div class="text-muted small">ห้องพัก</div><div class="fs-3 fw-bold" style="color:var(--primary)"><?= e($contract['room_id']) ?></div></div>
                            <div class="text-end"><div class="text-muted small">ค่าเช่า</div><div class="fw-semibold num"><?= money($contract['monthly_rent']) ?>/เดือน</div></div>
                        </div>
                        <div class="mini-bar mb-2"><span style="width: <?= round($used / $total * 100) ?>%"></span></div>
                        <div class="d-flex justify-content-between small text-muted">
                            <span><?= thai_date($contract['start_date']) ?></span>
                            <span><?= thai_date($contract['end_date']) ?></span>
                        </div>
                        <div class="mt-3 <?= $left <= 45 ? 'alert alert-soft-warning py-2 mb-0' : 'text-muted small' ?>">
                            <i class="bi bi-hourglass-split me-1"></i>เหลืออีก <?= max(0, $left) ?> วัน<?= $left <= 45 ? ' · ติดต่อสำนักงานหากต้องการต่อสัญญา' : '' ?>
                        </div>
                    <?php else: ?>
                        <div class="empty py-3"><i class="bi bi-file-earmark-x"></i>ไม่พบสัญญาเช่าที่ใช้งานอยู่</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="panel h-100">
                <div class="panel-head"><div><h2>การใช้ไฟฟ้า</h2><div class="sub">หน่วยต่อรอบบิล</div></div></div>
                <div class="panel-body">
                    <?php if ($usage): ?>
                        <div class="chart-box" style="height:220px"><canvas id="usageChart" role="img" aria-label="กราฟการใช้ไฟฟ้า"></canvas></div>
                    <?php else: ?>
                        <div class="empty"><i class="bi bi-lightning"></i>ยังไม่มีข้อมูลบิล</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="panel h-100">
                <div class="panel-head"><h2>แจ้งซ่อมล่าสุด</h2><a href="maintenance.php" class="btn btn-sm btn-outline-primary"><i class="bi bi-plus-lg"></i> แจ้งซ่อม</a></div>
                <?php if ($repairs): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($repairs as $r): ?>
                            <div class="list-group-item px-4 py-3">
                                <div class="d-flex justify-content-between gap-2">
                                    <div class="fw-semibold text-truncate"><?= e($r['description']) ?></div>
                                    <?= repair_badge($r['repair_status']) ?>
                                </div>
                                <div class="small text-muted">แจ้งเมื่อ <?= thai_date($r['request_date']) ?><?= $r['admin_note'] ? ' · ' . e($r['admin_note']) : '' ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty"><i class="bi bi-tools"></i>ยังไม่มีการแจ้งซ่อม</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php if ($usage):
        $pageScripts = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script><script>
        Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
        new Chart(document.getElementById("usageChart"), {
            type: "line",
            data: { labels: ' . json_encode(array_map(fn($u) => thai_month($u['bill_month'], true), $usage), JSON_UNESCAPED_UNICODE) . ',
                    datasets: [{ label: "หน่วยไฟฟ้า", data: ' . json_encode(array_map(fn($u) => (float)$u['electric_units'], $usage)) . ',
                    borderColor: "#172a4e", backgroundColor: "rgba(201,162,39,.15)", fill: true, tension: .35, pointRadius: 4, pointBackgroundColor: "#c9a227" }] },
            options: { maintainAspectRatio: false, plugins: { legend: { display: false } },
                       scales: { x: { grid: { display: false } }, y: { beginAtZero: true, grid: { color: "#eeece6" } } } }
        });</script>';
    endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
