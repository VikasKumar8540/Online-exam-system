<?php
session_start();

// Check if user is logged in and is admin or teacher
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'teacher'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config/database.php';

// Define filter for teacher
$teacher_filter = $_SESSION['role'] === 'teacher' ? "AND created_by = " . $_SESSION['user_id'] : "";

// Get overall statistics
$total_exams = $conn->query("SELECT COUNT(*) as count FROM exams WHERE 1=1 $teacher_filter")->fetch_assoc()['count'];
$total_students = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'student' AND status = 'active'")->fetch_assoc()['count'];
$total_results = $conn->query("SELECT COUNT(*) as count FROM results r JOIN exams e ON r.exam_id = e.id WHERE 1=1 $teacher_filter")->fetch_assoc()['count'];
$published_exams = $conn->query("SELECT COUNT(*) as count FROM exams WHERE status = 'published' $teacher_filter")->fetch_assoc()['count'];

// Get recent results
$recent_results_query = "
    SELECT r.*, e.title as exam_title, u.name as student_name, u.email as student_email
    FROM results r
    JOIN exams e ON r.exam_id = e.id
    JOIN users u ON r.student_id = u.id
    WHERE 1=1 $teacher_filter
    ORDER BY r.submitted_at DESC
    LIMIT 10
";
$recent_results = $conn->query($recent_results_query)->fetch_all(MYSQLI_ASSOC);

// Get exam performance summary
$exam_performance_query = "
    SELECT e.id, e.title, COUNT(r.id) as total_attempts,
           AVG(r.score) as avg_score, MAX(r.score) as max_score, MIN(r.score) as min_score
    FROM exams e
    LEFT JOIN results r ON e.id = r.exam_id
    WHERE 1=1 $teacher_filter
    GROUP BY e.id, e.title
    ORDER BY e.created_at DESC
";
$exam_performance = $conn->query($exam_performance_query)->fetch_all(MYSQLI_ASSOC);

// Get student performance summary - for teachers, only students assigned to their exams
if ($_SESSION['role'] === 'teacher') {
    $student_performance = $conn->query("
        SELECT u.id, u.name, u.email, COUNT(r.id) as exams_taken,
               AVG(r.score) as avg_score, MAX(r.score) as max_score
        FROM users u
        LEFT JOIN results r ON u.id = r.student_id
        LEFT JOIN exams e ON r.exam_id = e.id
        WHERE u.role = 'student' AND (e.created_by = " . $_SESSION['user_id'] . " OR e.created_by IS NULL)
        GROUP BY u.id, u.name, u.email
        ORDER BY avg_score DESC
        LIMIT 20
    ")->fetch_all(MYSQLI_ASSOC);
} else {
    $student_performance = $conn->query("
        SELECT u.id, u.name, u.email, COUNT(r.id) as exams_taken,
               AVG(r.score) as avg_score, MAX(r.score) as max_score
        FROM users u
        LEFT JOIN results r ON u.id = r.student_id
        WHERE u.role = 'student'
        GROUP BY u.id, u.name, u.email
        ORDER BY avg_score DESC
        LIMIT 20
    ")->fetch_all(MYSQLI_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Results - Online Exam System</title>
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
                            <a href="manage_questions.php" class="list-group-item list-group-item-action">Manage Questions</a>
                            <a href="view_results.php" class="list-group-item list-group-item-action active">View Results</a>
                            <a href="profile.php" class="list-group-item list-group-item-action">Profile</a>
                        <?php else: ?>
                            <a href="../teacher/dashboard.php" class="list-group-item list-group-item-action">Dashboard</a>
                            <a href="manage_exams.php" class="list-group-item list-group-item-action">My Exams</a>
                            <a href="manage_questions.php" class="list-group-item list-group-item-action">Questions</a>
                            <a href="../teacher/assign_students.php" class="list-group-item list-group-item-action">Assign Students</a>
                            <a href="view_results.php" class="list-group-item list-group-item-action active">Results</a>
                            <a href="profile.php" class="list-group-item list-group-item-action">Profile</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-9">
                <h2>Exam Reports & Results</h2>

                <!-- Statistics Cards -->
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
                                <h5 class="card-title"><?php echo $published_exams; ?></h5>
                                <p class="card-text">Published Exams</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo $total_students; ?></h5>
                                <p class="card-text">Total Students</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo $total_results; ?></h5>
                                <p class="card-text">Total Results</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Results -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5>Recent Results</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recent_results)): ?>
                            <p class="text-muted">No results available yet.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Student</th>
                                            <th>Exam</th>
                                            <th>Score</th>
                                            <th>Total Marks</th>
                                            <th>Percentage</th>
                                            <th>Status</th>
                                            <th>Submitted</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_results as $result): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($result['student_name']); ?><br><small class="text-muted"><?php echo htmlspecialchars($result['student_email']); ?></small></td>
                                                <td><?php echo htmlspecialchars($result['exam_title']); ?></td>
                                                <td><?php echo $result['score']; ?></td>
                                                <td><?php echo $result['total_marks']; ?></td>
                                                <td><?php echo round(($result['score'] / $result['total_marks']) * 100, 1); ?>%</td>
                                                <td>
                                                    <span class="badge bg-<?php echo $result['status'] === 'completed' ? 'success' : 'warning'; ?>">
                                                        <?php echo ucfirst($result['status']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('M d, Y H:i', strtotime($result['submitted_at'])); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Exam Performance -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5>Exam Performance Summary</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($exam_performance)): ?>
                            <p class="text-muted">No exam data available.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Exam Title</th>
                                            <th>Total Attempts</th>
                                            <th>Average Score</th>
                                            <th>Highest Score</th>
                                            <th>Lowest Score</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($exam_performance as $exam): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($exam['title']); ?></td>
                                                <td><?php echo $exam['total_attempts']; ?></td>
                                                <td><?php echo $exam['total_attempts'] > 0 ? round($exam['avg_score'], 1) : 'N/A'; ?></td>
                                                <td><?php echo $exam['total_attempts'] > 0 ? $exam['max_score'] : 'N/A'; ?></td>
                                                <td><?php echo $exam['total_attempts'] > 0 ? $exam['min_score'] : 'N/A'; ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Student Performance -->
                <div class="card">
                    <div class="card-header">
                        <h5>Top Student Performance</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($student_performance)): ?>
                            <p class="text-muted">No student data available.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Student</th>
                                            <th>Exams Taken</th>
                                            <th>Average Score</th>
                                            <th>Highest Score</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($student_performance as $student): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($student['name']); ?><br><small class="text-muted"><?php echo htmlspecialchars($student['email']); ?></small></td>
                                                <td><?php echo $student['exams_taken']; ?></td>
                                                <td><?php echo $student['exams_taken'] > 0 ? round($student['avg_score'], 1) : 'N/A'; ?></td>
                                                <td><?php echo $student['exams_taken'] > 0 ? $student['max_score'] : 'N/A'; ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>