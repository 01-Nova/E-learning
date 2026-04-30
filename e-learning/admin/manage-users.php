<?php
session_start();
require_once '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

$success = "";
$error   = "";

// ---------- DELETE ----------
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    if ($del_id === (int)$_SESSION['user_id']) {
        $error = "You cannot delete your own account.";
    } else {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $del_id);
        $stmt->execute();
        $stmt->close();
        $success = "User deleted successfully.";
    }
}

// ---------- ADD ----------
if (isset($_POST['action']) && $_POST['action'] === 'add') {
    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $password = $_POST['password'];
    $role     = $_POST['role'];

    if (empty($name) || empty($email) || empty($password) || empty($role)) {
        $error = "All fields are required.";
    } else {
        $hashed = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $name, $email, $hashed, $role);
        if ($stmt->execute()) {
            $success = "User added successfully.";
        } else {
            $error = "Email already exists.";
        }
        $stmt->close();
    }
}

// ---------- EDIT ----------
if (isset($_POST['action']) && $_POST['action'] === 'edit') {
    $edit_id  = (int)$_POST['edit_id'];
    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $role     = $_POST['role'];
    $password = $_POST['password'];

    if (empty($name) || empty($email) || empty($role)) {
        $error = "Name, email and role are required.";
    } else {
        if (!empty($password)) {
            $hashed = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $conn->prepare("UPDATE users SET name=?, email=?, password=?, role=? WHERE id=?");
            $stmt->bind_param("ssssi", $name, $email, $hashed, $role, $edit_id);
        } else {
            $stmt = $conn->prepare("UPDATE users SET name=?, email=?, role=? WHERE id=?");
            $stmt->bind_param("sssi", $name, $email, $role, $edit_id);
        }
        if ($stmt->execute()) {
            $success = "User updated successfully.";
        } else {
            $error = "Could not update user.";
        }
        $stmt->close();
    }
}

// ---------- FETCH ALL USERS ----------
$users = $conn->query("SELECT id, name, email, role, created_at FROM users ORDER BY id ASC");

// ---------- FETCH USER FOR EDIT MODAL ----------
$edit_user = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT id, name, email, role FROM users WHERE id = ?");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $edit_user = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Users</title>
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

        .navbar a.logout {
            color: #ff6b6b;
            text-decoration: none;
            font-size: 14px;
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

        .sidebar a:hover, .sidebar a.active {
            background: #333;
            color: white;
        }

        .content {
            margin-left: 200px;
            padding: 30px;
        }

        .content h2 { margin-top: 0; }

        .msg {
            padding: 10px 14px;
            border-radius: 4px;
            margin-bottom: 15px;
            font-size: 14px;
        }

        .msg.success { background: #d4edda; color: #155724; }
        .msg.error   { background: #f8d7da; color: #721c24; }

        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
            display: inline-block;
        }

        .btn-dark   { background: #333; color: white; }
        .btn-blue   { background: #2196F3; color: white; }
        .btn-red    { background: #e53935; color: white; }
        .btn:hover  { opacity: 0.85; }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 6px;
            overflow: hidden;
            box-shadow: 0 2px 6px rgba(0,0,0,0.08);
        }

        th {
            background: #333;
            color: white;
            padding: 10px 12px;
            text-align: left;
        }

        td {
            padding: 10px 12px;
            border-bottom: 1px solid #eee;
            font-size: 14px;
        }

        tr:last-child td { border-bottom: none; }
        tr:hover td { background: #f9f9f9; }

        .badge {
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .badge.admin   { background: #333; color: white; }
        .badge.teacher { background: #2196F3; color: white; }
        .badge.student { background: #4CAF50; color: white; }

        /* Modal */
        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.5);
            z-index: 999;
            justify-content: center;
            align-items: center;
        }

        .modal-overlay.open { display: flex; }

        .modal {
            background: white;
            padding: 25px;
            border-radius: 6px;
            width: 380px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.2);
        }

        .modal h3 { margin-top: 0; }

        .modal input,
        .modal select {
            width: 100%;
            padding: 8px 10px;
            margin: 6px 0 12px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 14px;
        }

        .modal label { font-size: 14px; color: #555; }

        .modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 5px;
        }
    </style>
</head>
<body>

<div class="navbar">
    <strong>Manage Users</strong>
    <span>
        <?= htmlspecialchars($_SESSION['user_name']) ?> &nbsp;|&nbsp;
        <a class="logout" href="../auth/logout.php">Logout</a>
    </span>
</div>

<div class="sidebar">
    <a href="dashboard.php">Dashboard</a>
    <a href="manage-users.php" class="active">Manage Users</a>
    <a href="manage-students.php">Manage Students</a>
    <a href="manage-subjects.php">Manage Subjects</a>
    <a href="assign-teachers.php">Assign Teachers</a>
</div>

<div class="content">
    <div class="top-bar">
        <h2>Users List</h2>
        <button class="btn btn-dark" onclick="openAddModal()">+ Add User</button>
    </div>

    <?php if ($success): ?>
        <div class="msg success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="msg error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Full Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Created At</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($user = $users->fetch_assoc()): ?>
            <tr>
                <td><?= $user['id'] ?></td>
                <td><?= htmlspecialchars($user['name']) ?></td>
                <td><?= htmlspecialchars($user['email']) ?></td>
                <td><span class="badge <?= $user['role'] ?>"><?= strtoupper($user['role']) ?></span></td>
                <td><?= date('Y-m-d', strtotime($user['created_at'])) ?></td>
                <td>
                    <a class="btn btn-blue"
                       href="?edit=<?= $user['id'] ?>"
                       onclick="openEditModal(<?= $user['id'] ?>, '<?= addslashes($user['name']) ?>', '<?= addslashes($user['email']) ?>', '<?= $user['role'] ?>'); return false;">
                       Edit
                    </a>
                    <?php if ($user['id'] !== (int)$_SESSION['user_id']): ?>
                    <a class="btn btn-red"
                       href="?delete=<?= $user['id'] ?>"
                       onclick="return confirm('Delete this user?')">
                       Delete
                    </a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- ADD MODAL -->
<div class="modal-overlay" id="addModal">
    <div class="modal">
        <h3>Add New User</h3>
        <form method="POST" action="">
            <input type="hidden" name="action" value="add">
            <label>Full Name</label>
            <input type="text" name="name" required>
            <label>Email</label>
            <input type="email" name="email" required>
            <label>Password</label>
            <input type="password" name="password" required>
            <label>Role</label>
            <select name="role" required>
                <option value="admin">Admin</option>
                <option value="teacher">Teacher</option>
                <option value="student">Student</option>
            </select>
            <div class="modal-actions">
                <button type="button" class="btn btn-red" onclick="closeModal('addModal')">Cancel</button>
                <button type="submit" class="btn btn-dark">Add User</button>
            </div>
        </form>
    </div>
</div>

<!-- EDIT MODAL -->
<div class="modal-overlay" id="editModal">
    <div class="modal">
        <h3>Edit User</h3>
        <form method="POST" action="">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="edit_id" id="edit_id">
            <label>Full Name</label>
            <input type="text" name="name" id="edit_name" required>
            <label>Email</label>
            <input type="email" name="email" id="edit_email" required>
            <label>New Password <small style="color:#999">(leave blank to keep current)</small></label>
            <input type="password" name="password">
            <label>Role</label>
            <select name="role" id="edit_role" required>
                <option value="admin">Admin</option>
                <option value="teacher">Teacher</option>
                <option value="student">Student</option>
            </select>
            <div class="modal-actions">
                <button type="button" class="btn btn-red" onclick="closeModal('editModal')">Cancel</button>
                <button type="submit" class="btn btn-dark">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openAddModal() {
        document.getElementById('addModal').classList.add('open');
    }

    function openEditModal(id, name, email, role) {
        document.getElementById('edit_id').value    = id;
        document.getElementById('edit_name').value  = name;
        document.getElementById('edit_email').value = email;
        document.getElementById('edit_role').value  = role;
        document.getElementById('editModal').classList.add('open');
    }

    function closeModal(id) {
        document.getElementById(id).classList.remove('open');
    }

    // Close modal when clicking outside
    document.querySelectorAll('.modal-overlay').forEach(overlay => {
        overlay.addEventListener('click', function(e) {
            if (e.target === this) closeModal(this.id);
        });
    });

    <?php if ($edit_user): ?>
    openEditModal(
        <?= $edit_user['id'] ?>,
        '<?= addslashes($edit_user['name']) ?>',
        '<?= addslashes($edit_user['email']) ?>',
        '<?= $edit_user['role'] ?>'
    );
    <?php endif; ?>
</script>

</body>
</html>