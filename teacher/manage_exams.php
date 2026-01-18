<?php
session_start();

// Check if user is logged in and is teacher
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../auth/login.php");
    exit();
}

// Redirect to admin manage_exams.php which now supports teachers
header("Location: ../admin/manage_exams.php");
exit();
?>