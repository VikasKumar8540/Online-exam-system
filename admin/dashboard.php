<?php
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config/database.php';

// Get some stats
$user_count = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'student'")->fetch_assoc()['count'];
$teacher_count = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'teacher'")->fetch_assoc()['count'];
$exam_count = $conn->query("SELECT COUNT(*) as count FROM exams")->fetch_assoc()['count'];
$result_count = $conn->query("SELECT COUNT(*) as count FROM results")->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Online Exam System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="#">Online Exam System - Admin</a>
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
                        <a href="dashboard.php" class="list-group-item list-group-item-action active">Dashboard</a>
                        <a href="manage_teachers.php" class="list-group-item list-group-item-action">Manage Teachers</a>
                        <a href="manage_students.php" class="list-group-item list-group-item-action">Manage Students</a>
                        <a href="manage_exams.php" class="list-group-item list-group-item-action">Manage Exams</a>
                        <a href="view_results.php" class="list-group-item list-group-item-action">View Results</a>
                        <a href="profile.php" class="list-group-item list-group-item-action">Profile</a>
                    </div>
                </div>
            </div>
            <div class="col-md-9">
                <h2>Admin Dashboard</h2>
                <div class="row mt-4">
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo $user_count; ?></h5>
                                <p class="card-text">Students</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo $teacher_count; ?></h5>
                                <p class="card-text">Teachers</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo $exam_count; ?></h5>
                                <p class="card-text">Exams</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo $result_count; ?></h5>
                                <p class="card-text">Results</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <h4>Quick Actions</h4>
                    <div class="row">
                        <div class="col-md-4">
                            <a href="manage_students.php" class="btn btn-primary btn-lg w-100">Add Student</a>
                        </div>
                        <div class="col-md-4">
                            <a href="manage_exams.php" class="btn btn-success btn-lg w-100">Create Exam</a>
                        </div>
                        <div class="col-md-4">
                            <a href="view_results.php" class="btn btn-info btn-lg w-100">View Reports</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>