<?php
session_start();
require_once '../db.php';

// Only admin can access this page
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// Fetch live counts from DB
$students = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'student'")->fetch_assoc()['total'];
$teachers  = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'teacher'")->fetch_assoc()['total'];
$subjects  = $conn->query("SELECT COUNT(*) as total FROM subjects")->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard</title>
    <meta charset="UTF-8">
    <style>
        * { box-sizing: border-box; }

        body {
            font-family: Arial;
            margin: 0;
            background: #f2f2f2;
        }

        .navbar {
            background: #333;
            color: white;
            padding: 14px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .navbar span {
            font-size: 14px;
        }

        .navbar a.logout {
            color: #ff6b6b;
            text-decoration: none;
            font-size: 14px;
        }

        .navbar a.logout:hover {
            text-decoration: underline;
        }

        .sidebar {
            width: 200px;
            height: calc(100vh - 46px);
            background: #f4f4f4;
            position: fixed;
            top: 46px;
            left: 0;
            padding: 15px 10px;
            border-right: 1px solid #ddd;
        }

        .sidebar a {
            display: block;
            margin: 8px 0;
            padding: 8px 10px;
            text-decoration: none;
            color: #333;
            border-radius: 4px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #333;
            color: white;
        }

        .content {
            margin-left: 200px;
            padding: 30px;
        }

        .content h2 {
            margin-top: 0;
        }

        .cards {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            margin-top: 20px;
        }

        .card {
            background: white;
            border-radius: 6px;
            padding: 25px 30px;
            text-align: center;
            box-shadow: 0 2px 6px rgba(0,0,0,0.1);
            min-width: 150px;
        }

        .card h3 {
            font-size: 36px;
            margin: 0 0 8px 0;
            color: #333;
        }

        .card p {
            margin: 0;
            color: #777;
            font-size: 14px;
        }

        .card.students h3 { color: #4CAF50; }
        .card.teachers  h3 { color: #2196F3; }
        .card.subjects  h3 { color: #FF9800; }
    </style>
</head>
<body>

<div class="navbar">
    <strong>Admin Dashboard</strong>
    <span>
        Welcome, <?= htmlspecialchars($_SESSION['user_name']) ?> &nbsp;|&nbsp;
        <a class="logout" href="auth/logout.php">Logout</a>
    </span>
</div>

<div class="sidebar">
    <a href="admin_dashboard.php" class="active">Dashboard</a>
    <a href="manage-users.php">Manage Users</a>
    <a href="manage-students.php">Manage Students</a>
    <a href="manage-subjects.php">Manage Subjects</a>
    <a href="assign-teachers.php">Assign Teachers</a>
</div>

<div class="content">
    <h2>Welcome, <?= htmlspecialchars($_SESSION['user_name']) ?></h2>
    <p style="color:#777;">Here's a quick overview of the platform.</p>

    <div class="cards">
        <div class="card students">
            <h3><?= $students ?></h3>
            <p>Students</p>
        </div>
        <div class="card teachers">
            <h3><?= $teachers ?></h3>
            <p>Teachers</p>
        </div>
        <div class="card subjects">
            <h3><?= $subjects ?></h3>
            <p>Subjects</p>
        </div>
    </div>
</div>

</body>
</html>