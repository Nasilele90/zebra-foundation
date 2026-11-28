<?php
require_once __DIR__ . '/includes/auth_admin.php';
require_once __DIR__ . '/includes/admin_ui.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $delete_id = (int) $_POST['delete_id'];
    $stmt = $conn->prepare('DELETE FROM testimonials WHERE id = ?');
    $stmt->bind_param('i', $delete_id);
    $stmt->execute();
    $stmt->close();
    flash_set('success', 'Testimonial deleted.');
    header('Location: admin_testimonials.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $id     = (int) $_POST['id'];
    $status = isset($_POST['approve']) ? 'approved' : (isset($_POST['reject']) ? 'rejected' : '');
    if ($status !== '') {
        $stmt = $conn->prepare('UPDATE testimonials SET status = ?, updated_at = NOW() WHERE id = ?');
        $stmt->bind_param('si', $status, $id);
        $stmt->execute();
        $stmt->close();
        flash_set('success', 'Testimonial ' . $status . '.');
    }
    header('Location: admin_testimonials.php');
    exit;
}

function fetch_testimonials(mysqli $conn, string $status, int $limit = 0): array
{
    $sql = 'SELECT t.*, u.first_name, u.last_name, u.photo
            FROM testimonials t
            JOIN users u ON t.user_id = u.id
            WHERE t.status = ?
            ORDER BY t.created_at DESC' . ($limit > 0 ? ' LIMIT ' . $limit : '');
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s', $status);
    $stmt->execute();
    $res  = $stmt->get_result();
    $rows = [];
    while ($r = $res->fetch_assoc()) {
        $rows[] = $r;
    }
    $stmt->close();
    return $rows;
}

$pending  = fetch_testimonials($conn, 'pending');
$approved = fetch_testimonials($conn, 'approved', 5);
$approvedTotal = 0;
if ($res = $conn->query("SELECT COUNT(*) AS c FROM testimonials WHERE status = 'approved'")) {
    $approvedTotal = (int) $res->fetch_assoc()['c'];
    $res->close();
}

/* Page layout lives in includes/views/admin_testimonials_view.php */
require __DIR__ . '/includes/views/admin_testimonials_view.php';
