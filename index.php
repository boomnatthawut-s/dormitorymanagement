<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();

$pageTitle = 'หน้าหลัก';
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

    $billMonth = date('Y-m', strtotime('first day of last month'));
    $tasks = [
        ['ตรวจสลิปโอนเงิน', (int)db_val("SELECT COUNT(*) FROM payment WHERE verify_status='pending'"), 'รายการ', 'admin_payment.php', 'blue'],
        ['รับเรื่องแจ้งซ่อม', (int)db_val("SELECT COUNT(*) FROM maintenance_request WHERE repair_status='รอดำเนินการ'"), 'งาน', 'admin_maintenance.php', 'gold'],
        ['อนุมัติผู้สมัครใหม่', (int)db_val("SELECT COUNT(*) FROM tenant WHERE tenant_status='pending'"), 'คน', 'approve.php', 'green'],
        ['ตามบิลเกินกำหนด', (int)$stats['overdue_count'], 'บิล', 'admin_history.php#bills', 'red'],
    ];
    $toBill = (int)db_val(
        "SELECT COUNT(*) FROM contract c WHERE c.contract_status='active' AND c.start_date <= LAST_DAY(?)
         AND NOT EXISTS (SELECT 1 FROM bill b WHERE b.contract_id=c.contract_id AND b.bill_month=?)",
        [$billMonth . '-01', $billMonth]
    );
    $expiring = db_all(
        "SELECT c.room_id, c.end_date, t.tenant_fname FROM contract c JOIN tenant t ON t.tenant_id=c.tenant_id
         WHERE c.contract_status='active' AND c.end_date <= DATE_ADD(CURDATE(), INTERVAL 45 DAY) ORDER BY c.end_date"
    );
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
        <h1>งานที่ต้องทำ</h1>
        <a href="meter.php" class="btn btn-primary"><i class="bi bi-lightning-charge me-1"></i>จดมิเตอร์ / ออกบิล</a>
    </div>

    <?php if ($toBill): ?>
        <div class="alert alert-soft-warning d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>ยังไม่ได้ออกบิลรอบ <?= thai_month($billMonth) ?> อีก <?= $toBill ?> ห้อง</span>
            <a href="meter.php" class="btn btn-sm btn-primary">ไปออกบิล</a>
        </div>
    <?php endif; ?>

    <div class="tasks mb-4">
        <?php foreach ($tasks as [$label, $num, $unit, $href, $color]): ?>
            <a href="<?= e($href) ?>" class="task <?= $num ? 'task-' . $color : 'task-done' ?>">
                <span class="task-label"><?= e($label) ?></span>
                <span class="task-num"><?= $num ?: 'ไม่มีค้าง' ?><?php if ($num): ?> <small><?= $unit ?></small><?php endif; ?></span>
            </a>
        <?php endforeach; ?>
    </div>
    <div class="panel row g-0 mx-0 mb-4 stat-row">
        <div class="col-6 col-xl-3">
            <div class="stat">
                <div class="stat-label">รายรับเดือนนี้</div>
                <div class="stat-value"><?= money($stats['income_month']) ?></div>
                <div class="stat-meta">ตรวจสลิปแล้ว · เดือนก่อน <?= money($stats['income_prev']) ?></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <a href="admin_history.php#bills" class="stat text-reset">
                <div class="stat-label">ยอดค้างชำระ</div>
                <div class="stat-value"><?= money($stats['unpaid_total']) ?></div>
                <div class="stat-meta"><?= (int)$stats['unpaid_count'] ?> บิล · เกินกำหนด <?= (int)$stats['overdue_count'] ?> บิล</div>
            </a>
        </div>
        <div class="col-6 col-xl-3">
            <a href="rooms.php" class="stat text-reset">
                <div class="stat-label">อัตราการเข้าพัก</div>
                <div class="stat-value"><?= $occupancy ?>%</div>
                <div class="stat-meta">มีผู้เช่า <?= (int)$stats['rooms_occupied'] ?>/<?= (int)$stats['rooms_total'] ?> ห้อง · ว่าง <?= (int)$stats['rooms_vacant'] ?> ห้อง</div>
            </a>
        </div>
        <div class="col-6 col-xl-3">
            <a href="admin_maintenance.php" class="stat text-reset">
                <div class="stat-label">งานซ่อมที่ยังไม่เสร็จ</div>
                <div class="stat-value"><?= (int)$stats['repairs_open'] ?> <span class="fs-6 fw-normal text-muted">งาน</span></div>
                <div class="stat-meta">ค่าซ่อมเดือนนี้ <?= money($stats['repair_cost_month']) ?></div>
            </a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-xl-8">
            <div class="panel">
                <div class="panel-head flex-wrap">
                    <div><h2>ผังห้องพัก</h2><div class="sub">กดที่ห้องเพื่อดูผู้เช่า ออกบิล หรือแก้ไขห้อง</div></div>
                    <div class="legend">
                        <span style="--c:var(--room-free)">ว่าง</span><span style="--c:var(--room-used)">มีผู้เช่า</span>
                        <span style="--c:var(--room-booked)">จอง</span><span style="--c:var(--room-closed)">ปิดปรับปรุง</span>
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
                                        <?php if ($r['unpaid'] > 0): ?><span class="chip chip-danger chip-plain" title="มีบิลค้างชำระ">ค้าง <?= (int)$r['unpaid'] ?></span><?php endif; ?>
                                    </div>
                                    <div class="type"><?= e($r['room_type']) ?> <?= number_format((float)$r['monthly_rent']) ?></div>
                                    <div class="who"><?= $r['tenant_fname'] ? '' . e($r['tenant_fname'] . ' ' . $r['tenant_lname']) : '<span class="text-muted">' . e($r['room_status']) . '</span>' ?></div>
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
                <div class="panel-head"><h2>สัญญาใกล้หมด</h2><a href="admin_history.php">ต่อสัญญา</a></div>
                <?php if (!$expiring): ?>
                    <div class="empty">ไม่มีสัญญาที่จะหมดใน 45 วัน</div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($expiring as $x): ?>
                            <div class="list-group-item d-flex justify-content-between px-3 py-2">
                                <span><b><?= e($x['room_id']) ?></b> <?= e($x['tenant_fname']) ?></span>
                                <span>เหลือ <?= max(0, days_until($x['end_date'])) ?> วัน <span class="text-muted">(<?= thai_date($x['end_date']) ?>)</span></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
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
                <div class="modal-footer" id="roomModalActions"></div>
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
    Chart.defaults.color = "#5f6773";
    new Chart(document.getElementById("incomeChart"), {
        type: "bar",
        data: { labels: D.labels, datasets: [
            { label: "ค่าเช่า", data: D.rent, backgroundColor: "#1d4f91" },
            { label: "ค่าไฟ", data: D.elec, backgroundColor: "#e0ad1c" },
            { label: "ค่าน้ำ", data: D.water, backgroundColor: "#4fa3a5" },
            { label: "ค่าปรับ", data: D.penalty, backgroundColor: "#c8322b" }
        ]},
        options: {
            maintainAspectRatio: false,
            datasets: { bar: { maxBarThickness: 46 } },
            scales: { x: { stacked: true, grid: { display: false } },
                      y: { stacked: true, grid: { color: "#e6e8eb" }, ticks: { callback: v => "฿" + v.toLocaleString() } } },
            plugins: { legend: { position: "bottom", labels: { boxWidth: 12 } },
                       tooltip: { callbacks: { label: c => c.dataset.label + ": ฿" + c.parsed.y.toLocaleString(undefined,{minimumFractionDigits:2}) } } }
        }
    });

    const esc = s => String(s ?? "").replace(/[&<>"\']/g, c => ({"&":"&amp;","<":"&lt;",">":"&gt;","\"":"&quot;","\'":"&#39;"}[c]));
    document.getElementById("roomModal").addEventListener("show.bs.modal", e => {
        const r = JSON.parse(e.relatedTarget.dataset.room);
        document.getElementById("roomModalTitle").textContent = "ห้อง " + r.room_id + " · ชั้น " + r.floor;
        const links = [];
        if (r.contract_status === "pending") links.push(["approve.php", "ดูใบสมัคร", "btn-primary"]);
        if (r.contract_status === "active") links.push(["meter.php", "ออกบิล", "btn-primary"]);
        if (r.unpaid > 0) links.push(["admin_history.php#bills", "ดูบิลค้าง", "btn-light"]);
        links.push(["rooms.php?room=" + encodeURIComponent(r.room_id), "ทรัพย์สินในห้อง", "btn-light"]);
        document.getElementById("roomModalActions").innerHTML = links.map(l => `<a href="${l[0]}" class="btn ${l[2]}">${l[1]}</a>`).join("");
        const assets = (r.assets || "").split("|").filter(Boolean).map(a => "<li>" + esc(a) + "</li>").join("") || "<li class=\"text-muted\">ยังไม่มีรายการ</li>";
        const tenant = r.tenant_fname
            ? `<dl class="kv"><dt>ชื่อ</dt><dd>${esc(r.tenant_fname)} ${esc(r.tenant_lname)}</dd>
               <dt>โทร</dt><dd><a href="tel:${esc(r.tenant_phone)}">${esc(r.tenant_phone)}</a></dd>
               <dt>สถานะสัญญา</dt><dd>${r.contract_status === "pending" ? "รออนุมัติ" : "สิ้นสุด " + new Date(r.end_date).toLocaleDateString("th-TH", {day:"numeric",month:"short",year:"numeric"})}</dd>
               <dt>บิลค้าง</dt><dd>${r.unpaid > 0 ? "<span class=\"text-danger\">" + r.unpaid + " บิล</span>" : "ไม่มี"}</dd></dl>`
            : "<p class=\"text-muted mb-0\">ยังไม่มีผู้เช่า</p>";
        document.getElementById("roomModalBody").innerHTML =
            `<div class="d-flex justify-content-between mb-3"><span>${esc(r.room_type)} · ฿${Number(r.monthly_rent).toLocaleString()}/เดือน</span><span class="chip chip-muted">${esc(r.room_status)}</span></div>
             <div class="form-section mt-0">ผู้เช่า</div>${tenant}
             <div class="form-section">ทรัพย์สินในห้อง</div><ul class="mb-0 ps-3">${assets}</ul>`;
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

    <div class="quick mb-3">
        <a href="maintenance.php"><i class="bi bi-tools"></i>แจ้งซ่อม</a>
        <a href="payment_history.php"><i class="bi bi-receipt"></i>บิลย้อนหลัง</a>
        <a href="contract.php"><i class="bi bi-file-earmark-text"></i>สัญญาเช่า</a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-7">
            <?php if ($toPay): ?>
                <div class="due <?= $isLate ? 'is-late' : '' ?> h-100">
                    <div class="label"><?= $isLate ? 'เกินกำหนดชำระ · มีค่าปรับวันละ ' . money(setting('penalty_per_day')) : 'ยอดที่ต้องชำระ' ?></div>
                    <div class="amount my-2"><?= money($outstanding) ?></div>
                    <div class="mb-3">
                        <?= count($toPay) ?> บิล · รอบ <?= e(implode(', ', array_map(fn($b) => thai_month($b['bill_month']), $toPay))) ?><br>
                        ครบกำหนด <?= thai_date($toPay[0]['due_date']) ?>
                    </div>
                    <a href="payment.php" class="btn btn-gold btn-lg">จ่ายเงิน / ส่งสลิป</a>
                    <a href="payment_history.php" class="btn btn-link text-white">ดูรายละเอียดบิล</a>
                </div>
            <?php else: ?>
                <div class="due is-clear h-100">
                    <div class="label">สถานะการชำระเงิน</div>
                    <div class="amount my-2">ไม่มียอดค้างชำระ</div>
                    <div class="mb-3">
                        <?= $waitingVerify ? 'ส่งสลิปแล้ว ' . count($waitingVerify) . ' รายการ รอเจ้าหน้าที่ตรวจสอบ' : 'ชำระครบทุกบิลแล้ว' ?>
                    </div>
                    <a href="payment_history.php" class="btn btn-light">ดูประวัติบิล</a>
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
                            เหลืออีก <?= max(0, $left) ?> วัน<?= $left <= 45 ? ' · ติดต่อสำนักงานหากต้องการต่อสัญญา' : '' ?>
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
            type: "bar",
            data: { labels: ' . json_encode(array_map(fn($u) => thai_month($u['bill_month'], true), $usage), JSON_UNESCAPED_UNICODE) . ',
                    datasets: [{ label: "หน่วยไฟฟ้า", data: ' . json_encode(array_map(fn($u) => (float)$u['electric_units'], $usage)) . ',
                    backgroundColor: "#1d4f91", maxBarThickness: 40 }] },
            options: { maintainAspectRatio: false, plugins: { legend: { display: false } },
                       scales: { x: { grid: { display: false } }, y: { beginAtZero: true, grid: { color: "#e6e8eb" } } } }
        });</script>';
    endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
