<?php
session_start();

// Check if user is logged in and is student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config/database.php';

$message = '';
$message_type = '';

// Get all assigned, published exams for the student
$assigned_exams = $conn->prepare("
    SELECT e.*, es.assigned_at,
           CASE
               WHEN r.id IS NOT NULL THEN 'completed'
               WHEN e.exam_date > NOW() THEN 'upcoming'
               WHEN e.exam_date <= NOW() AND DATE_ADD(e.exam_date, INTERVAL (e.duration + 5) MINUTE) >= NOW() THEN 'active'
               ELSE 'expired'
           END as exam_status
    FROM exams e
    JOIN exam_students es ON e.id = es.exam_id
    LEFT JOIN results r ON e.id = r.exam_id AND r.student_id = ?
    WHERE es.student_id = ? AND e.status = 'published'
    ORDER BY e.exam_date ASC
");
$assigned_exams->bind_param("ii", $_SESSION['user_id'], $_SESSION['user_id']);
$assigned_exams->execute();
$exams = $assigned_exams->get_result()->fetch_all(MYSQLI_ASSOC);

// Handle exam selection
$selected_exam = null;
$questions = [];
$exam_started = false;
$time_remaining = 0;

if (isset($_GET['exam_id'])) {
    $exam_id = (int)$_GET['exam_id'];

    // Find the selected exam
    foreach ($exams as $exam) {
        if ($exam['id'] == $exam_id) {
            $selected_exam = $exam;
            break;
        }
    }

    if (!$selected_exam) {
        $message = "Exam not found or you are not assigned to this exam.";
        $message_type = "danger";
    } elseif ($selected_exam['exam_status'] === 'completed') {
        $message = "You have already completed this exam.";
        $message_type = "warning";
    } elseif ($selected_exam['exam_status'] === 'upcoming') {
        $message = "This exam is not yet available. Exam starts at: " . date('M d, Y H:i', strtotime($selected_exam['exam_date']));
        $message_type = "info";
    } elseif ($selected_exam['exam_status'] === 'expired') {
        // Double-check with PHP time calculation in case of timing issues
        $exam_end_time = strtotime($selected_exam['exam_date']) + ($selected_exam['duration'] * 60) + (5 * 60); // 5 minute grace period
        $current_time = time();
        
        if ($current_time <= $exam_end_time && strtotime($selected_exam['exam_date']) <= $current_time) {
            // Exam should actually be active, override the SQL status
            $exam_started = true;
            $time_remaining = max(0, $exam_end_time - $current_time);
            $questions_result = $conn->query("SELECT * FROM questions WHERE exam_id = $exam_id ORDER BY id");
            while ($q = $questions_result->fetch_assoc()) {
                $questions[] = $q;
            }
        } else {
            $message = "This exam has expired.";
            $message_type = "warning";
        }
    } else {
        // Exam is active, load questions
        $exam_started = true;
        $exam_end_time = strtotime($selected_exam['exam_date']) + ($selected_exam['duration'] * 60);
        $current_time = time();
        $time_remaining = max(0, $exam_end_time - $current_time);

        $questions_result = $conn->query("SELECT * FROM questions WHERE exam_id = $exam_id ORDER BY id");
        while ($q = $questions_result->fetch_assoc()) {
            $questions[] = $q;
        }
    }
}

// Handle exam submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_exam']) && $selected_exam && $exam_started) {
    $answers = $_POST['answers'] ?? [];
    $score = 0;
    $total_questions = 0;

    // Get questions and calculate score
    $questions_check = $conn->query("SELECT * FROM questions WHERE exam_id = " . $selected_exam['id'] . " ORDER BY id");

    while ($question = $questions_check->fetch_assoc()) {
        $total_questions++;
        $question_id = $question['id'];
        $correct_answer = $question['correct_option'];
        $user_answer = $answers[$question_id] ?? '';

        if (strtoupper($user_answer) === strtoupper($correct_answer)) {
            $score += $question['marks'];
        }
    }

    // Save result
    $stmt = $conn->prepare("INSERT INTO results (student_id, exam_id, score, total_marks) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiii", $_SESSION['user_id'], $selected_exam['id'], $score, $selected_exam['total_marks']);
    $stmt->execute();

    $message = "Exam submitted successfully! Your score: $score/" . $selected_exam['total_marks'];
    $message_type = "success";

    // Refresh the page to show updated status
    header("Location: take_exam.php?exam_id=" . $selected_exam['id']);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Take Exam - Student Dashboard</title>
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
                        <a href="take_exam.php" class="list-group-item list-group-item-action active">Take Exam</a>
                        <a href="results.php" class="list-group-item list-group-item-action">My Results</a>
                        <a href="profile.php" class="list-group-item list-group-item-action">Profile</a>
                    </div>
                </div>
            </div>
            <div class="col-md-9">
                <?php if (!$selected_exam): ?>
                    <h2>Available Exams</h2>

                    <?php if ($message): ?>
                        <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                            <?php echo $message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (empty($exams)): ?>
                        <div class="alert alert-info">
                            <h5>No exams available</h5>
                            <p>You don't have any assigned exams at the moment.</p>
                        </div>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach ($exams as $exam): ?>
                                <div class="col-md-6 mb-4">
                                    <div class="card h-100">
                                        <div class="card-header">
                                            <h5 class="card-title"><?php echo htmlspecialchars($exam['title']); ?></h5>
                                            <span class="badge bg-<?php
                                                echo $exam['exam_status'] === 'completed' ? 'success' :
                                                     ($exam['exam_status'] === 'active' ? 'primary' :
                                                     ($exam['exam_status'] === 'upcoming' ? 'warning' : 'secondary'));
                                            ?>">
                                                <?php echo ucfirst($exam['exam_status']); ?>
                                            </span>
                                        </div>
                                        <div class="card-body">
                                            <p class="card-text"><?php echo htmlspecialchars($exam['description'] ?? 'No description available.'); ?></p>
                                            <div class="mb-2">
                                                <strong>Exam Date:</strong> <?php echo date('M d, Y H:i', strtotime($exam['exam_date'])); ?>
                                            </div>
                                            <div class="mb-2">
                                                <strong>Duration:</strong> <?php echo $exam['duration']; ?> minutes
                                            </div>
                                            <div class="mb-2">
                                                <strong>Total Marks:</strong> <?php echo $exam['total_marks']; ?>
                                            </div>
                                            <div class="mb-3">
                                                <strong>Questions:</strong> <?php echo $conn->query("SELECT COUNT(*) as count FROM questions WHERE exam_id = " . $exam['id'])->fetch_assoc()['count']; ?>
                                            </div>
                                        </div>
                                        <div class="card-footer">
                                            <?php if ($exam['exam_status'] === 'active'): ?>
                                                <a href="?exam_id=<?php echo $exam['id']; ?>" class="btn btn-success btn-sm">Start Exam</a>
                                            <?php elseif ($exam['exam_status'] === 'upcoming'): ?>
                                                <button class="btn btn-warning btn-sm" disabled>Starts <?php echo date('M d, H:i', strtotime($exam['exam_date'])); ?></button>
                                            <?php elseif ($exam['exam_status'] === 'completed'): ?>
                                                <a href="results.php" class="btn btn-info btn-sm">View Result</a>
                                            <?php else: ?>
                                                <button class="btn btn-secondary btn-sm" disabled>Expired</button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                <?php else: ?>
                    <!-- Exam Taking Interface -->
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="take_exam.php">Available Exams</a></li>
                            <li class="breadcrumb-item active"><?php echo htmlspecialchars($selected_exam['title']); ?></li>
                        </ol>
                    </nav>

                    <h2><?php echo htmlspecialchars($selected_exam['title']); ?></h2>

                    <?php if ($message): ?>
                        <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                            <?php echo $message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($exam_started && !empty($questions)): ?>
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <span><strong>Time Remaining:</strong> <span id="timer" class="text-danger fw-bold">--:--</span></span>
                                <span><strong>Total Questions:</strong> <?php echo count($questions); ?></span>
                            </div>
                            <div class="card-body">
                                <form method="POST" id="examForm">
                                    <?php foreach ($questions as $index => $question): ?>
                                        <div class="question mb-4 p-3 border rounded">
                                            <h5>Question <?php echo $index + 1; ?> (<?php echo $question['marks']; ?> marks)</h5>
                                            <p><?php echo htmlspecialchars($question['question']); ?></p>

                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="radio" name="answers[<?php echo $question['id']; ?>]" value="A" id="q<?php echo $question['id']; ?>a" required>
                                                        <label class="form-check-label" for="q<?php echo $question['id']; ?>a">
                                                            A) <?php echo htmlspecialchars($question['option_a']); ?>
                                                        </label>
                                                    </div>
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="radio" name="answers[<?php echo $question['id']; ?>]" value="B" id="q<?php echo $question['id']; ?>b">
                                                        <label class="form-check-label" for="q<?php echo $question['id']; ?>b">
                                                            B) <?php echo htmlspecialchars($question['option_b']); ?>
                                                        </label>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="radio" name="answers[<?php echo $question['id']; ?>]" value="C" id="q<?php echo $question['id']; ?>c">
                                                        <label class="form-check-label" for="q<?php echo $question['id']; ?>c">
                                                            C) <?php echo htmlspecialchars($question['option_c']); ?>
                                                        </label>
                                                    </div>
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="radio" name="answers[<?php echo $question['id']; ?>]" value="D" id="q<?php echo $question['id']; ?>d">
                                                        <label class="form-check-label" for="q<?php echo $question['id']; ?>d">
                                                            D) <?php echo htmlspecialchars($question['option_d']); ?>
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>

                                    <div class="text-center">
                                        <button type="submit" name="submit_exam" class="btn btn-success btn-lg" onclick="return confirm('Are you sure you want to submit the exam?')">Submit Exam</button>
                                        <a href="take_exam.php" class="btn btn-secondary btn-lg ms-2">Back to Exams</a>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <?php if ($exam_started && $time_remaining > 0): ?>
    <script>
        let timeRemaining = <?php echo $time_remaining; ?>;

        function updateTimer() {
            const minutes = Math.floor(timeRemaining / 60);
            const seconds = timeRemaining % 60;
            document.getElementById('timer').textContent = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;

            if (timeRemaining <= 0) {
                document.getElementById('examForm').submit();
            } else {
                timeRemaining--;
                setTimeout(updateTimer, 1000);
            }
        }

        updateTimer();
    </script>
    <?php endif; ?>
</body>
</html>