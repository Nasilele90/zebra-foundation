<?php
require_once __DIR__ . '/includes/auth_admin.php';
require_once __DIR__ . '/includes/admin_ui.php';

$users  = [];
$online = 0;
if ($res = $conn->query('SELECT id, first_name, last_name, email, country, dob, photo, last_activity, status, created_at
                         FROM users ORDER BY id DESC')) {
    while ($row = $res->fetch_assoc()) {
        $last      = safe_strtotime($row['last_activity']);
        $is_online = $row['status'] === 'online' && $last !== false && $last > strtotime('-3 minutes');
        if ($is_online) {
            $online++;
        }
        $row['is_online'] = $is_online;
        $users[] = $row;
    }
    $res->close();
}

$countries = count(array_unique(array_filter(array_column($users, 'country'))));

/* Page layout lives in includes/views/admin_students.php */
require __DIR__ . '/includes/views/admin_students.php';
