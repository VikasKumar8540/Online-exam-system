<?php
session_start();

// Check if user is logged in and is student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config/database.php';

// Get student's assigned exams
$assigned_exams = $conn->query("
    SELECT e.*, es.assigned_at,
           CASE WHEN r.id IS NOT NULL THEN 'completed'
                WHEN e.status != 'published' THEN 'unpublished'
                WHEN NOW() > e.exam_date THEN 'expired'
                ELSE 'available' END as status,
           r.score, r.total_marks
    FROM exam_students es
    JOIN exams e ON es.exam_id = e.id
    LEFT JOIN results r ON e.id = r.exam_id AND r.student_id = es.student_id
    WHERE es.student_id = {$_SESSION['user_id']}
    ORDER BY e.exam_date DESC
")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Exams - Student Dashboard</title>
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
                        <a href="dashboard.php" class="list-group-item list-group-item-action">Dashboard</a>
                        <a href="my_exams.php" class="list-group-item list-group-item-action active">My Exams</a>
                        <a href="take_exam.php" class="list-group-item list-group-item-action">Take Exam</a>
                        <a href="results.php" class="list-group-item list-group-item-action">My Results</a>
                        <a href="profile.php" class="list-group-item list-group-item-action">Profile</a>
                    </div>
                </div>
            </div>
            <div class="col-md-9">
                <h2>My Exams</h2>

                <?php if (empty($assigned_exams)): ?>
                    <div class="alert alert-info">
                        <h5>No exams assigned yet</h5>
                        <p>You haven't been assigned to any exams. Please contact your teacher or administrator.</p>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($assigned_exams as $exam): ?>
                            <div class="col-md-6 mb-4">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="card-title"><?php echo htmlspecialchars($exam['title']); ?></h5>
                                        <span class="badge bg-<?php
                                            echo $exam['status'] === 'completed' ? 'success' :
                                                 ($exam['status'] === 'expired' ? 'danger' :
                                                 ($exam['status'] === 'unpublished' ? 'secondary' : 'warning'));
                                        ?>">
                                            <?php
                                            if ($exam['status'] === 'completed') {
                                                echo 'Completed';
                                            } elseif ($exam['status'] === 'expired') {
                                                echo 'Expired';
                                            } elseif ($exam['status'] === 'unpublished') {
                                                echo 'Not Available';
                                            } else {
                                                echo 'Available';
                                            }
                                            ?>
                                        </span>
                                    </div>
                                    <div class="card-body">
                                        <p class="card-text"><?php echo htmlspecialchars($exam['description']); ?></p>
                                        <div class="row">
                                            <div class="col-6">
                                                <strong>Date:</strong><br>
                                                <?php echo date('M d, Y H:i', strtotime($exam['exam_date'])); ?>
                                            </div>
                                            <div class="col-6">
                                                <strong>Duration:</strong><br>
                                                <?php echo $exam['duration']; ?> minutes
                                            </div>
                                        </div>
                                        <div class="row mt-2">
                                            <div class="col-6">
                                                <strong>Total Marks:</strong><br>
                                                <?php echo $exam['total_marks']; ?>
                                            </div>
                                            <div class="col-6">
                                                <?php if ($exam['status'] === 'completed'): ?>
                                                    <strong>Score:</strong><br>
                                                    <?php echo $exam['score']; ?>/<?php echo $exam['total_marks']; ?>
                                                    (<?php echo round(($exam['score'] / $exam['total_marks']) * 100, 1); ?>%)
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="mt-3">
                                            <?php if ($exam['status'] === 'completed'): ?>
                                                <a href="results.php?exam_id=<?php echo $exam['id']; ?>" class="btn btn-primary">View Result</a>
                                            <?php elseif ($exam['status'] === 'expired'): ?>
                                                <button class="btn btn-secondary" disabled>Exam Expired</button>
                                            <?php elseif ($exam['status'] === 'unpublished'): ?>
                                                <button class="btn btn-secondary" disabled>Not Available</button>
                                            <?php else: ?>
                                                <a href="take_exam.php?exam_id=<?php echo $exam['id']; ?>" class="btn btn-success">Take Exam</a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>