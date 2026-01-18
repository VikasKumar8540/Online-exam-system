<?php
session_start();

// Check if user is logged in and is student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config/database.php';

// Get student's results
$results = $conn->query("
    SELECT r.*, e.title as exam_title, e.total_marks as exam_total_marks,
           e.exam_date, e.duration
    FROM results r
    JOIN exams e ON r.exam_id = e.id
    WHERE r.student_id = {$_SESSION['user_id']}
    ORDER BY r.submitted_at DESC
")->fetch_all(MYSQLI_ASSOC);

// Calculate statistics
$total_exams = count($results);
$total_score = 0;
$highest_score = 0;
$lowest_score = PHP_INT_MAX;

if ($total_exams > 0) {
    foreach ($results as $result) {
        $total_score += $result['score'];
        $highest_score = max($highest_score, $result['score']);
        $lowest_score = min($lowest_score, $result['score']);
    }
    $average_score = $total_score / $total_exams;
} else {
    $lowest_score = 0;
    $average_score = 0;
}

// Get specific exam result if exam_id is provided
$specific_result = null;
if (isset($_GET['exam_id'])) {
    $exam_id = (int)$_GET['exam_id'];
    foreach ($results as $result) {
        if ($result['exam_id'] == $exam_id) {
            $specific_result = $result;
            break;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Results - Student Dashboard</title>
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
                        <a href="my_exams.php" class="list-group-item list-group-item-action">My Exams</a>
                        <a href="take_exam.php" class="list-group-item list-group-item-action">Take Exam</a>
                        <a href="results.php" class="list-group-item list-group-item-action active">My Results</a>
                        <a href="profile.php" class="list-group-item list-group-item-action">Profile</a>
                    </div>
                </div>
            </div>
            <div class="col-md-9">
                <h2>My Results</h2>

                <?php if ($specific_result): ?>
                    <!-- Specific Exam Result -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h4><?php echo htmlspecialchars($specific_result['exam_title']); ?> - Result</h4>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h5>Exam Details</h5>
                                    <p><strong>Exam Date:</strong> <?php echo date('M d, Y H:i', strtotime($specific_result['exam_date'])); ?></p>
                                    <p><strong>Duration:</strong> <?php echo $specific_result['duration']; ?> minutes</p>
                                    <p><strong>Submitted:</strong> <?php echo date('M d, Y H:i', strtotime($specific_result['submitted_at'])); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <h5>Your Score</h5>
                                    <div class="text-center">
                                        <h2 class="text-primary"><?php echo $specific_result['score']; ?>/<?php echo $specific_result['exam_total_marks']; ?></h2>
                                        <h4 class="text-success"><?php echo round(($specific_result['score'] / $specific_result['exam_total_marks']) * 100, 1); ?>%</h4>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-3">
                                <a href="results.php" class="btn btn-primary">Back to All Results</a>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Statistics Overview -->
                    <?php if ($total_exams > 0): ?>
                        <div class="row mb-4">
                            <div class="col-md-3">
                                <div class="card text-center">
                                    <div class="card-body">
                                        <h5 class="card-title"><?php echo $total_exams; ?></h5>
                                        <p class="card-text">Total Exams</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card text-center">
                                    <div class="card-body">
                                        <h5 class="card-title"><?php echo round($average_score, 1); ?></h5>
                                        <p class="card-text">Average Score</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card text-center">
                                    <div class="card-body">
                                        <h5 class="card-title"><?php echo $highest_score; ?></h5>
                                        <p class="card-text">Highest Score</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card text-center">
                                    <div class="card-body">
                                        <h5 class="card-title"><?php echo $lowest_score; ?></h5>
                                        <p class="card-text">Lowest Score</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- All Results -->
                    <div class="card">
                        <div class="card-header">
                            <h5>All Exam Results</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($results)): ?>
                                <div class="alert alert-info">
                                    <h5>No results yet</h5>
                                    <p>You haven't completed any exams yet. Take an exam to see your results here.</p>
                                    <a href="my_exams.php" class="btn btn-primary">View My Exams</a>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>Exam Title</th>
                                                <th>Score</th>
                                                <th>Percentage</th>
                                                <th>Grade</th>
                                                <th>Submitted</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($results as $result): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($result['exam_title']); ?></td>
                                                    <td><?php echo $result['score']; ?>/<?php echo $result['exam_total_marks']; ?></td>
                                                    <td>
                                                        <?php
                                                        $percentage = round(($result['score'] / $result['exam_total_marks']) * 100, 1);
                                                        echo $percentage . '%';
                                                        ?>
                                                    </td>
                                                    <td>
                                                        <?php
                                                        if ($percentage >= 90) echo '<span class="badge bg-success">A+</span>';
                                                        elseif ($percentage >= 80) echo '<span class="badge bg-success">A</span>';
                                                        elseif ($percentage >= 70) echo '<span class="badge bg-info">B</span>';
                                                        elseif ($percentage >= 60) echo '<span class="badge bg-warning">C</span>';
                                                        elseif ($percentage >= 50) echo '<span class="badge bg-warning">D</span>';
                                                        else echo '<span class="badge bg-danger">F</span>';
                                                        ?>
                                                    </td>
                                                    <td><?php echo date('M d, Y H:i', strtotime($result['submitted_at'])); ?></td>
                                                    <td>
                                                        <a href="?exam_id=<?php echo $result['exam_id']; ?>" class="btn btn-sm btn-primary">View Details</a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>