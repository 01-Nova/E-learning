<?php
session_start();

// If not logged in, redirect to login page
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}

// If logged in, redirect to the correct dashboard
switch ($_SESSION['user_role']) {
    case 'admin':
        header("Location: admin_dashboard.php");
        break;
    case 'teacher':
        header("Location: teacher_dashboard.php");
        break;
    case 'student':
        header("Location: student_dashboard.php");
        break;
    default:
        session_destroy();
        header("Location: auth/login.php");
        break;
}
exit();
?>