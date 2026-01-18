<?php
session_start();

// Check if user is logged in and is student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config/database.php';

// Get student's exam stats
$assigned_exams = $conn->query("SELECT COUNT(*) as count FROM exam_students WHERE student_id = " . $_SESSION['user_id'])->fetch_assoc()['count'];
$completed_exams = $conn->query("SELECT COUNT(*) as count FROM results WHERE student_id = " . $_SESSION['user_id'])->fetch_assoc()['count'];
$upcoming_exams = $conn->query("SELECT COUNT(*) as count FROM exam_students es JOIN exams e ON es.exam_id = e.id WHERE es.student_id = " . $_SESSION['user_id'] . " AND e.exam_date > NOW() AND es.exam_id NOT IN (SELECT exam_id FROM results WHERE student_id = " . $_SESSION['user_id'] . ")")->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - Online Exam System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-info">
        <div class="container">
            <a class="navbar-brand" href="#">Online Exam System - Student</a>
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
                        <a href="my_exams.php" class="list-group-item list-group-item-action">My Exams</a>
                        <a href="take_exam.php" class="list-group-item list-group-item-action">Take Exam</a>
                        <a href="results.php" class="list-group-item list-group-item-action">My Results</a>
                        <a href="profile.php" class="list-group-item list-group-item-action">Profile</a>
                    </div>
                </div>
            </div>
            <div class="col-md-9">
                <h2>Student Dashboard</h2>
                <div class="row mt-4">
                    <div class="col-md-4">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo $assigned_exams; ?></h5>
                                <p class="card-text">Assigned Exams</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo $completed_exams; ?></h5>
                                <p class="card-text">Completed Exams</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo $upcoming_exams; ?></h5>
                                <p class="card-text">Upcoming Exams</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <h4>Quick Actions</h4>
                    <div class="row">
                        <div class="col-md-6">
                            <a href="my_exams.php" class="btn btn-info btn-lg w-100">View My Exams</a>
                        </div>
                        <div class="col-md-6">
                            <a href="results.php" class="btn btn-success btn-lg w-100">View Results</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>