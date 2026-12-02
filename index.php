<?php
include 'db.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
if ($_SESSION['role'] === 'admin') {
    header("Location: admin_dashboard.php");
} elseif ($_SESSION['role'] === 'teacher') {
    header("Location: teacher_dashboard.php");
} else {
    header("Location: student_dashboard.php");
}
exit();
?>