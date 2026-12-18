<?php
require __DIR__ . '/includes/bootstrap.php';

$_SESSION = [];
session_destroy();
session_start();
flash('success', 'ออกจากระบบเรียบร้อยแล้ว');
redirect('login.php');
