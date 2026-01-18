<?php
session_start();

// Check if user is logged in and is teacher
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config/database.php';

// Get teacher's exam stats
$exam_count = $conn->query("SELECT COUNT(*) as count FROM exams WHERE created_by = " . $_SESSION['user_id'])->fetch_assoc()['count'];
$question_count = $conn->query("SELECT COUNT(*) as count FROM questions q JOIN exams e ON q.exam_id = e.id WHERE e.created_by = " . $_SESSION['user_id'])->fetch_assoc()['count'];
$result_count = $conn->query("SELECT COUNT(*) as count FROM results r JOIN exams e ON r.exam_id = e.id WHERE e.created_by = " . $_SESSION['user_id'])->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard - Online Exam System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-success">
        <div class="container">
            <a class="navbar-brand" href="#">Online Exam System - Teacher</a>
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
                        <a href="../admin/manage_exams.php" class="list-group-item list-group-item-action">Create Exam</a>
                        <a href="manage_exams.php" class="list-group-item list-group-item-action">My Exams</a>
                        <a href="../admin/manage_questions.php" class="list-group-item list-group-item-action">Questions</a>
                        <a href="assign_students.php" class="list-group-item list-group-item-action">Assign Students</a>
                        <a href="../admin/view_results.php" class="list-group-item list-group-item-action">Results</a>
                        <a href="../admin/profile.php" class="list-group-item list-group-item-action">Profile</a>
                    </div>
                </div>
            </div>
            <div class="col-md-9">
                <h2>Teacher Dashboard</h2>
                <div class="row mt-4">
                    <div class="col-md-4">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo $exam_count; ?></h5>
                                <p class="card-text">My Exams</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo $question_count; ?></h5>
                                <p class="card-text">Questions</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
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
                        <div class="col-md-6">
                            <a href="../admin/manage_exams.php" class="btn btn-success btn-lg w-100">Create New Exam</a>
                        </div>
                        <div class="col-md-6">
                            <a href="manage_exams.php" class="btn btn-primary btn-lg w-100">Manage Exams</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>