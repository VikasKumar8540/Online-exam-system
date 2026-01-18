<?php
session_start();

// Check if user is logged in and is admin or teacher
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'teacher'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config/database.php';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        
        // Validate input
        if (empty($name)) {
            $error = "Name is required.";
        } elseif ($_SESSION['role'] === 'admin' && (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
            $error = "Valid email is required for admins.";
        } elseif ($_SESSION['role'] === 'admin') {
            // Check if email is already taken by another user (only for admins)
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->bind_param("si", $email, $_SESSION['user_id']);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $error = "Email is already taken.";
            }
        }
        
        if (!isset($error)) {
            if ($_SESSION['role'] === 'admin') {
                // Update both name and email for admins
                $stmt = $conn->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
                $stmt->bind_param("ssi", $name, $email, $_SESSION['user_id']);
            } else {
                // Update only name for teachers
                $stmt = $conn->prepare("UPDATE users SET name = ? WHERE id = ?");
                $stmt->bind_param("si", $name, $_SESSION['user_id']);
            }
            
            if ($stmt->execute()) {
                $_SESSION['name'] = $name;
                $success = "Profile updated successfully.";
            } else {
                $error = "Failed to update profile.";
            }
        }
    } elseif (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Validate input
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error = "All password fields are required.";
        } elseif ($new_password !== $confirm_password) {
            $error = "New passwords do not match.";
        } elseif (strlen($new_password) < 6) {
            $error = "New password must be at least 6 characters long.";
        } else {
            // Get current password hash
            $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->bind_param("i", $_SESSION['user_id']);
            $stmt->execute();
            $result = $stmt->get_result();
            $user_data = $result->fetch_assoc();
            
            if (!password_verify($current_password, $user_data['password'])) {
                $error = "Current password is incorrect.";
            } else {
                // Update password
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->bind_param("si", $hashed_password, $_SESSION['user_id']);
                if ($stmt->execute()) {
                    $success = "Password changed successfully.";
                } else {
                    $error = "Failed to change password.";
                }
            }
        }
    }
}

// Get current user data
$stmt = $conn->prepare("SELECT name, email, role, status, created_at FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Profile - Online Exam System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="#">Online Exam System - <?php echo ucfirst($_SESSION['role']); ?></a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">Welcome, <?php echo $_SESSION['name']; ?></span>
                <a class="nav-link" href="../logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-3">
                <div class="card">
                    <div class="card-header">
                        <h5>Navigation</h5>
                    </div>
                    <div class="list-group list-group-flush">
                        <?php if ($_SESSION['role'] === 'admin'): ?>
                            <a href="dashboard.php" class="list-group-item list-group-item-action">Dashboard</a>
                            <a href="manage_teachers.php" class="list-group-item list-group-item-action">Manage Teachers</a>
                            <a href="manage_students.php" class="list-group-item list-group-item-action">Manage Students</a>
                            <a href="manage_exams.php" class="list-group-item list-group-item-action">Manage Exams</a>
                            <a href="view_results.php" class="list-group-item list-group-item-action">View Results</a>
                            <a href="profile.php" class="list-group-item list-group-item-action active">Profile</a>
                        <?php else: ?>
                            <a href="../teacher/dashboard.php" class="list-group-item list-group-item-action">Dashboard</a>
                            <a href="manage_exams.php" class="list-group-item list-group-item-action">My Exams</a>
                            <a href="manage_questions.php" class="list-group-item list-group-item-action">Questions</a>
                            <a href="../teacher/assign_students.php" class="list-group-item list-group-item-action">Assign Students</a>
                            <a href="view_results.php" class="list-group-item list-group-item-action">Results</a>
                            <a href="profile.php" class="list-group-item list-group-item-action active">Profile</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-9">
                <h2>My Profile</h2>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-header">
                        <h5>Profile Information</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="update_profile" value="1">
                            <div class="mb-3">
                                <label for="name" class="form-label">Name</label>
                                <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" <?php echo $_SESSION['role'] === 'teacher' ? 'readonly' : 'required'; ?>>
                                <?php if ($_SESSION['role'] === 'teacher'): ?>
                                    <small class="form-text text-muted">Email cannot be changed by teachers.</small>
                                <?php endif; ?>
                            </div>
                            <div class="mb-3">
                                <label for="role" class="form-label">Role</label>
                                <input type="text" class="form-control" id="role" name="role" value="<?php echo htmlspecialchars($user['role']); ?>" readonly>
                            </div>
                            <div class="mb-3">
                                <label for="status" class="form-label">Status</label>
                                <input type="text" class="form-control" id="status" name="status" value="<?php echo htmlspecialchars($user['status']); ?>" readonly>
                            </div>
                            <div class="mb-3">
                                <label for="created_at" class="form-label">Account Created</label>
                                <input type="text" class="form-control" id="created_at" name="created_at" value="<?php echo htmlspecialchars($user['created_at']); ?>" readonly>
                            </div>
                            <button type="submit" class="btn btn-primary">Update Profile</button>
                        </form>
                    </div>
                </div>
                
                <div class="card mt-4">
                    <div class="card-header">
                        <h5>Change Password</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="change_password" value="1">
                            <div class="mb-3">
                                <label for="current_password" class="form-label">Current Password</label>
                                <input type="password" class="form-control" id="current_password" name="current_password" required>
                            </div>
                            <div class="mb-3">
                                <label for="new_password" class="form-label">New Password</label>
                                <input type="password" class="form-control" id="new_password" name="new_password" required>
                                <div class="form-text">Password must be at least 6 characters long.</div>
                            </div>
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Confirm New Password</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                            </div>
                            <button type="submit" class="btn btn-warning">Change Password</button>
                        </form>
                    </div>
                </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>