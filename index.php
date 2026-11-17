<?php
require_once __DIR__ . '/includes/helpers.php';
if (!is_login()) redirect('auth/login.php');
redirect($_SESSION['user']['role'] === 'admin' ? 'admin/index.php' : 'absensi/index.php');
