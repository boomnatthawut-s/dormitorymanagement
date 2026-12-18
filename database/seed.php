<?php
// สร้างฐานข้อมูลใหม่พร้อมข้อมูลตัวอย่าง (ใช้ผ่าน command line เท่านั้น)
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Run from command line only');
}

require __DIR__ . '/../includes/config.php';
date_default_timezone_set('Asia/Bangkok');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
mt_srand(2026);

$db = new mysqli(DB_HOST, DB_USER, DB_PASS);
$db->set_charset('utf8mb4');
$db->query('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$db->select_db(DB_NAME);
$db->multi_query(file_get_contents(__DIR__ . '/schema.sql'));
while ($db->more_results()) {
    $db->next_result();
}
$db->query('SET FOREIGN_KEY_CHECKS = 0');

function ins(mysqli $db, string $table, array $row): void
{
    $cols = implode(',', array_keys($row));
    $ph = implode(',', array_fill(0, count($row), '?'));
    $st = $db->prepare("INSERT INTO $table ($cols) VALUES ($ph)");
    $vals = array_values($row);
    $st->bind_param(str_repeat('s', count($vals)), ...$vals);
    $st->execute();
}

$hash = fn(string $p) => password_hash($p, PASSWORD_DEFAULT);
$today = date('Y-m-d');

/* การตั้งค่า */
$settings = [
    'dorm_name' => 'IDMS DORMITORY',
    'dorm_address' => '99/9 ถนนพหลโยธิน แขวงลาดยาว เขตจตุจักร กรุงเทพฯ 10900',
    'dorm_phone' => '02-123-4567',
    'electric_rate' => '8',
    'water_flat' => '150',
    'penalty_per_day' => '50',
    'penalty_cap' => '1500',
    'due_day' => '10',
    'deposit_default' => '5000',
    'bank_name' => 'ธนาคารไทยพาณิชย์ (SCB)',
    'bank_account' => '123-4-56789-0',
    'bank_account_name' => 'บจก. ไอดีเอ็มเอส ดอร์มิทอรี่',
];
foreach ($settings as $k => $v) {
    ins($db, 'setting', ['setting_key' => $k, 'setting_value' => $v]);
}

/* ผู้ดูแลระบบ */
ins($db, 'admin', [
    'admin_id' => 'ADM01', 'admin_username' => 'admin', 'admin_password' => $hash('admin123'),
    'admin_fname' => 'วรวุฒิ', 'admin_lname' => 'ผู้ดูแล', 'admin_phone' => '0812345678',
    'admin_email' => 'admin@idms-dorm.test',
]);

/* ห้องพัก + ทรัพย์สิน */
$rooms = [];
$floors = [1 => ['A', 'ห้องแอร์', 3500], 2 => ['B', 'ห้องแอร์', 3200], 3 => ['C', 'ห้องพัดลม', 2500]];
$assetNo = 1;
foreach ($floors as $floor => [$prefix, $type, $rent]) {
    for ($i = 1; $i <= 5; $i++) {
        $id = $prefix . str_pad((string)$i, 2, '0', STR_PAD_LEFT);
        $rooms[$id] = ['room_id' => $id, 'floor' => $floor, 'room_type' => $type, 'monthly_rent' => $rent, 'room_status' => 'ว่าง'];
        $assets = ['เตียง 5 ฟุต พร้อมที่นอน', 'ตู้เสื้อผ้า', 'โต๊ะทำงานพร้อมเก้าอี้', 'เครื่องทำน้ำอุ่น'];
        $assets[] = $type === 'ห้องแอร์' ? 'เครื่องปรับอากาศ 12,000 BTU' : 'พัดลมติดผนัง';
        $rooms[$id]['assets'] = $assets;
    }
}
$rooms['C05']['room_status'] = 'ปิดปรับปรุง';

/* ผู้เช่า */
// [username, password, fname, lname, phone, room, start, status, parent]
$tenants = [
    ['tenant', 'tenant123', 'สมชาย', 'ใจดี', '0811111111', 'A01', '2026-01-05', 'active', ['ประเสริฐ', 'ใจดี', 'บิดา', '0810000001', '123 ถ.สุขุมวิท กรุงเทพฯ']],
    ['somying', 'password123', 'สมหญิง', 'รักเรียน', '0822222222', 'A02', '2026-02-01', 'active', ['มาลี', 'รักเรียน', 'มารดา', '0810000002', '45 ถ.พหลโยธิน กรุงเทพฯ']],
    ['manop', 'password123', 'มานพ', 'มั่นคง', '0833333333', 'A03', '2026-03-01', 'active', ['วิรัช', 'มั่นคง', 'บิดา', '0810000003', '78 ถ.มิตรภาพ ขอนแก่น']],
    ['kanda', 'password123', 'กานดา', 'มานะ', '0844444444', 'A05', '2026-01-16', 'active', ['สมศรี', 'มานะ', 'มารดา', '0810000004', '99 ถ.เพชรเกษม นครปฐม']],
    ['wichai', 'password123', 'วิชัย', 'กล้าหาญ', '0855555555', 'B01', '2026-04-01', 'active', ['บัญชา', 'กล้าหาญ', 'บิดา', '0810000005', '12 ถ.นิมมานเหมินท์ เชียงใหม่']],
    ['suchada', 'password123', 'สุชาดา', 'ศรีสุข', '0866666666', 'B02', '2026-05-01', 'active', ['ดวงใจ', 'ศรีสุข', 'มารดา', '0810000006', '55 ถ.ศรีโสธร ฉะเชิงเทรา']],
    ['thanapon', 'password123', 'ธนพล', 'ดีงาม', '0877777777', 'B04', '2026-06-01', 'active', ['ธนา', 'ดีงาม', 'บิดา', '0810000007', '67 ถ.ศรีจันทร์ ขอนแก่น']],
    ['napa', 'password123', 'นภา', 'แจ่มใส', '0888888888', 'C01', '2026-06-15', 'active', ['นงเยาว์', 'แจ่มใส', 'มารดา', '0810000008', '101 ถ.เพชรบุรี กรุงเทพฯ']],
    ['anucha', 'password123', 'อนุชา', 'วงษ์สว่าง', '0899999999', 'C02', '2026-07-01', 'active', ['สมเกียรติ', 'วงษ์สว่าง', 'บิดา', '0810000009', '88 ถ.สุขสวัสดิ์ สมุทรปราการ']],
    ['rattana', 'password123', 'รัตนา', 'พรหมมา', '0800000000', 'C03', '2026-08-01', 'active', ['ลำไย', 'พรหมมา', 'มารดา', '0810000010', '33 ถ.สุรนารี นครราชสีมา']],
    // ย้ายออกแล้ว
    ['piya', 'password123', 'ปิยะ', 'ทองดี', '0861234567', 'B03', '2025-10-01', 'inactive', ['สมพร', 'ทองดี', 'บิดา', '0811112222', '7 ถ.ราชดำเนิน นครศรีธรรมราช']],
    ['siriporn', 'password123', 'ศิริพร', 'บุญมา', '0867654321', 'C04', '2025-06-01', 'inactive', null],
    // รออนุมัติ
    ['kitti', 'password123', 'กิตติ', 'ศักดิ์ดี', '0912345678', 'A04', $today, 'pending', ['วันชัย', 'ศักดิ์ดี', 'บิดา', '0819998888', '15 ถ.มหิดล เชียงใหม่']],
    ['pimchanok', 'password123', 'พิมพ์ชนก', 'แก้วใส', '0923456789', 'C04', $today, 'pending', ['อรุณี', 'แก้วใส', 'มารดา', '0817776666', '200 ถ.ธนะรัชต์ นครราชสีมา']],
];

$contracts = [];
foreach ($tenants as $i => [$user, $pass, $fn, $ln, $phone, $room, $start, $status, $parent]) {
    $n = $i + 1;
    $tid = 'T' . str_pad((string)$n, 3, '0', STR_PAD_LEFT);
    ins($db, 'tenant', [
        'tenant_id' => $tid, 'tenant_username' => $user, 'tenant_password' => $hash($pass),
        'tenant_fname' => $fn, 'tenant_lname' => $ln, 'tenant_phone' => $phone,
        'tenant_lineid' => $user . '.line', 'tenant_status' => $status,
        'created_at' => ($status === 'pending' ? date('Y-m-d H:i:s', strtotime('-' . ($n - 12) . ' hours')) : $start . ' 10:00:00'),
    ]);
    if ($parent) {
        ins($db, 'parent', [
            'parent_id' => 'P' . str_pad((string)$n, 3, '0', STR_PAD_LEFT), 'tenant_id' => $tid,
            'parent_fname' => $parent[0], 'parent_lname' => $parent[1], 'relation_tenant' => $parent[2],
            'parent_phone' => $parent[3], 'parent_address' => $parent[4],
        ]);
    }
    $cid = 'CNT' . str_pad((string)$n, 3, '0', STR_PAD_LEFT);
    $end = date('Y-m-d', strtotime($start . ' +1 year -1 day'));
    $cStatus = ['active' => 'active', 'inactive' => 'terminated', 'pending' => 'pending'][$status];
    $moveOut = null;
    if ($user === 'piya') {
        $moveOut = '2026-09-30';
    } elseif ($user === 'siriporn') {
        $moveOut = '2026-05-31';
    }
    ins($db, 'contract', [
        'contract_id' => $cid, 'signed_date' => $status === 'pending' ? null : $start,
        'start_date' => $start, 'end_date' => $end, 'move_out_date' => $moveOut,
        'deposit_total' => $settings['deposit_default'], 'contract_status' => $cStatus,
        'room_id' => $room, 'tenant_id' => $tid,
    ]);
    $contracts[] = ['id' => $cid, 'tenant' => $tid, 'room' => $room, 'start' => $start, 'status' => $cStatus, 'move_out' => $moveOut, 'user' => $user];
    if ($cStatus === 'active') {
        $rooms[$room]['room_status'] = 'ไม่ว่าง';
    } elseif ($cStatus === 'pending') {
        $rooms[$room]['room_status'] = 'จอง';
    }
}

foreach ($rooms as $r) {
    $assets = $r['assets'];
    unset($r['assets']);
    ins($db, 'room', $r);
    foreach ($assets as $a) {
        ins($db, 'room_asset', [
            'asset_id' => 'AS' . str_pad((string)$assetNo++, 3, '0', STR_PAD_LEFT), 'room_id' => $r['room_id'],
            'asset_name' => $a, 'quantity' => 1,
            'asset_condition' => ($r['room_id'] === 'C05' && str_contains($a, 'พัดลม')) ? 'ชำรุด' : 'ปกติ',
        ]);
    }
}

/* มิเตอร์ บิล และการชำระเงิน */
// รอบบิล ก.ค. - พ.ย. 2569 (ออกบิลวันที่ 1 ของเดือนถัดไป ครบกำหนดวันที่ 10)
$months = ['2026-07', '2026-08', '2026-09', '2026-10', '2026-11'];
$rate = (float)$settings['electric_rate'];
$water = (float)$settings['water_flat'];
$perDay = (float)$settings['penalty_per_day'];
$cap = (float)$settings['penalty_cap'];
$recNo = $billNo = $payNo = 1;
$slip = 'demo_slip.png';

// รอบ พ.ย. ทำให้มีหลายสถานะไว้เดโม่
$novScenario = [
    'tenant' => 'overdue',        // ผู้เช่าเดโม่: ค้างชำระ + มีค่าปรับ ให้ทดลองจ่ายได้
    'kanda' => 'pending_ontime',  // ส่งสลิปแล้ว รอแอดมินตรวจ
    'suchada' => 'rejected',      // สลิปไม่ผ่าน ต้องส่งใหม่
    'thanapon' => 'overdue',
    'anucha' => 'pending_late',   // ส่งสลิปช้า 5 วัน (มีค่าปรับ) รอตรวจ
];

foreach ($contracts as $c) {
    if ($c['status'] === 'pending') {
        continue;
    }
    $meter = (float)mt_rand(800, 3200);
    foreach ($months as $ym) {
        $monthStart = $ym . '-01';
        $monthEnd = date('Y-m-t', strtotime($monthStart));
        if ($c['start'] > $monthEnd) {
            continue;
        }
        if ($c['move_out'] && $c['move_out'] < $monthStart) {
            continue;
        }
        $isAir = $rooms[$c['room']]['room_type'] === 'ห้องแอร์';
        $units = (float)($isAir ? mt_rand(140, 260) : mt_rand(60, 120));
        $prev = $meter;
        $meter += $units;
        $billDate = date('Y-m-01', strtotime($monthStart . ' +1 month'));
        $due = date('Y-m-10', strtotime($billDate));
        $rid = 'REC' . str_pad((string)$recNo++, 3, '0', STR_PAD_LEFT);
        ins($db, 'utility_record', [
            'record_id' => $rid, 'room_id' => $c['room'], 'record_date' => $billDate,
            'prev_meter' => $prev, 'electric_meter' => $meter, 'electric_rate' => $rate, 'water_rate' => $water,
        ]);

        $rent = (float)$rooms[$c['room']]['monthly_rent'];
        $elec = $units * $rate;
        $scenario = $ym === '2026-11' ? ($novScenario[$c['user']] ?? 'paid') : 'paid';
        $lateDays = 0;
        if ($scenario === 'paid' && mt_rand(1, 8) === 1) {
            $lateDays = mt_rand(1, 4);
        }
        if ($scenario === 'pending_late') {
            $lateDays = 5;
        }
        $penalty = min($lateDays * $perDay, $cap);
        $bid = 'BIL' . str_pad((string)$billNo++, 3, '0', STR_PAD_LEFT);
        $paid = $scenario === 'paid';
        $payDate = $lateDays > 0
            ? date('Y-m-d', strtotime($due . " +$lateDays day"))
            : date('Y-m-d', strtotime($billDate . ' +' . mt_rand(2, 8) . ' day'));

        ins($db, 'bill', [
            'bill_id' => $bid, 'bill_month' => $ym, 'bill_date' => $billDate, 'due_date' => $due,
            'room_rent' => $rent, 'electric_units' => $units, 'electric_total' => $elec, 'water_total' => $water,
            'penalty_total' => $penalty, 'net_total' => $rent + $elec + $water + $penalty,
            'bill_status' => $paid ? 'paid' : 'pending', 'paid_date' => $paid ? $payDate : null,
            'record_id' => $rid, 'room_id' => $c['room'], 'contract_id' => $c['id'],
        ]);

        $total = $rent + $elec + $water + $penalty;
        $time = sprintf(' %02d:%02d:00', mt_rand(8, 21), mt_rand(0, 59));
        if ($paid) {
            ins($db, 'payment', [
                'payment_id' => 'PAY' . str_pad((string)$payNo++, 3, '0', STR_PAD_LEFT), 'payment_date' => $payDate . $time,
                'total_paid' => $total, 'slip_image' => $slip, 'verify_status' => 'verified',
                'verified_at' => date('Y-m-d H:i:s', strtotime($payDate . $time . ' +3 hour')), 'bill_id' => $bid,
            ]);
        } elseif ($scenario === 'pending_ontime' || $scenario === 'pending_late') {
            $d = $scenario === 'pending_ontime' ? '2026-12-08' : $payDate;
            ins($db, 'payment', [
                'payment_id' => 'PAY' . str_pad((string)$payNo++, 3, '0', STR_PAD_LEFT), 'payment_date' => $d . $time,
                'total_paid' => $total, 'slip_image' => $slip, 'verify_status' => 'pending', 'bill_id' => $bid,
            ]);
        } elseif ($scenario === 'rejected') {
            ins($db, 'payment', [
                'payment_id' => 'PAY' . str_pad((string)$payNo++, 3, '0', STR_PAD_LEFT), 'payment_date' => '2026-12-07' . $time,
                'total_paid' => $total - 1000, 'slip_image' => $slip, 'verify_status' => 'rejected',
                'admin_note' => 'ยอดเงินในสลิปไม่ตรงกับยอดบิล กรุณาโอนส่วนที่ขาดและส่งสลิปใหม่',
                'verified_at' => '2026-12-07 18:30:00', 'bill_id' => $bid,
            ]);
        }
    }
}

/* แจ้งซ่อม */
$tid = fn(string $u) => 'T' . str_pad((string)(array_search($u, array_column($tenants, 0)) + 1), 3, '0', STR_PAD_LEFT);
$roomOf = fn(string $u) => $tenants[array_search($u, array_column($tenants, 0))][5];
$requests = [
    ['tenant', 'แอร์มีน้ำหยดจากท่อ ไหลลงผนังห้อง', 'demo_issue_ac.jpg', 'เสาร์-อาทิตย์ ช่วงบ่าย', '2026-12-15', 0, 'รอคิวช่าง', 'นัดช่างแอร์เข้าวันเสาร์ที่ 20 ธ.ค. เวลา 13:00', null],
    ['tenant', 'หลอดไฟห้องน้ำขาด', null, 'ช่วงเย็นหลัง 18:00', '2026-10-03', 85, 'เสร็จสิ้น', 'เปลี่ยนหลอด LED ใหม่แล้ว', '2026-10-04'],
    ['manop', 'ก๊อกน้ำอ่างล้างหน้ารั่วซึม', null, 'สะดวกทุกวัน', '2026-12-12', 350, 'กำลังดำเนินการ', 'สั่งอะไหล่ก๊อกใหม่ รอของ 1-2 วัน', null],
    ['wichai', 'พัดลมเพดานมีเสียงดังผิดปกติ', null, 'ช่วงเช้า', '2026-12-17', 0, 'รอดำเนินการ', null, null],
    ['napa', 'ลูกบิดประตูห้องฝืด ล็อกยาก', null, 'ช่วงบ่าย', '2026-12-16', 0, 'รอดำเนินการ', null, null],
    ['rattana', 'ท่อน้ำทิ้งในห้องน้ำระบายช้า', null, 'ช่วงเช้า', '2026-11-20', 200, 'เสร็จสิ้น', 'ล้างท่อและเปลี่ยนตะแกรงกันกลิ่น', '2026-11-22'],
    ['kanda', 'ปลั๊กไฟข้างเตียงใช้งานไม่ได้', null, 'ช่วงเย็น', '2026-09-08', 120, 'เสร็จสิ้น', 'เปลี่ยนเต้ารับใหม่', '2026-09-09'],
    ['somying', 'หน้าต่างปิดไม่สนิท มีลมเข้า', null, 'วันเสาร์', '2026-11-28', 450, 'เสร็จสิ้น', 'ปรับบานพับและเปลี่ยนยางขอบหน้าต่าง', '2026-11-30'],
    ['anucha', 'เครื่องทำน้ำอุ่นไม่ร้อน', null, 'ช่วงเช้า', '2026-12-18', 0, 'รอดำเนินการ', null, null],
];
foreach ($requests as $i => [$u, $desc, $img, $pref, $date, $cost, $status, $note, $done]) {
    ins($db, 'maintenance_request', [
        'request_id' => 'REQ' . str_pad((string)($i + 1), 3, '0', STR_PAD_LEFT), 'description' => $desc,
        'issue_image' => $img, 'preferred_time' => $pref, 'request_date' => $date, 'spare_part_cost' => $cost,
        'repair_status' => $status, 'admin_note' => $note, 'completed_date' => $done,
        'tenant_id' => $tid($u), 'room_id' => $roomOf($u),
    ]);
}

$db->query('SET FOREIGN_KEY_CHECKS = 1');
echo "Seed complete: " . DB_NAME . PHP_EOL;
