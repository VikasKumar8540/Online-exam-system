<?php
session_start();

// Check if user is logged in and is admin or teacher
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'teacher'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config/database.php';

// Handle exam creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_exam'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $exam_date = $_POST['exam_date'];
    $duration = (int)$_POST['duration'];
    $total_marks = (int)$_POST['total_marks'];

    if (empty($title) || empty($exam_date) || $duration <= 0 || $total_marks <= 0) {
        $error = "Please fill all required fields with valid values.";
    } else {
        $stmt = $conn->prepare("INSERT INTO exams (created_by, title, description, exam_date, duration, total_marks) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssii", $_SESSION['user_id'], $title, $description, $exam_date, $duration, $total_marks);
        if ($stmt->execute()) {
            $success = "Exam created successfully.";
        } else {
            $error = "Failed to create exam.";
        }
    }
}

// Handle exam rescheduling
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reschedule_exam'])) {
    $exam_id = (int)$_POST['exam_id'];
    $new_date = $_POST['new_exam_date'];

    if (empty($new_date)) {
        $error = "Please select a new exam date and time.";
    } else {
        // Check if user can modify this exam (admin can modify all, teacher only their own)
        $can_modify = $_SESSION['role'] === 'admin';
        if (!$can_modify) {
            $exam_check = $conn->prepare("SELECT created_by FROM exams WHERE id = ?");
            $exam_check->bind_param("i", $exam_id);
            $exam_check->execute();
            $exam_owner = $exam_check->get_result()->fetch_assoc();
            $can_modify = $exam_owner && $exam_owner['created_by'] == $_SESSION['user_id'];
        }

        if (!$can_modify) {
            $error = "You don't have permission to modify this exam.";
        } else {
            $stmt = $conn->prepare("UPDATE exams SET exam_date = ? WHERE id = ?");
            $stmt->bind_param("si", $new_date, $exam_id);
            if ($stmt->execute()) {
                $success = "Exam rescheduled successfully.";
            } else {
                $error = "Failed to reschedule exam.";
            }
        }
    }
}

// Handle exam status change
if (isset($_GET['action']) && isset($_GET['exam_id'])) {
    $exam_id = (int)$_GET['exam_id'];
    $action = $_GET['action'];

    // Check if user can modify this exam (admin can modify all, teacher only their own)
    $can_modify = $_SESSION['role'] === 'admin';
    if (!$can_modify) {
        $exam_check = $conn->prepare("SELECT created_by FROM exams WHERE id = ?");
        $exam_check->bind_param("i", $exam_id);
        $exam_check->execute();
        $exam_owner = $exam_check->get_result()->fetch_assoc();
        $can_modify = $exam_owner && $exam_owner['created_by'] == $_SESSION['user_id'];
    }

    if (!$can_modify) {
        $error = "You don't have permission to modify this exam.";
    } elseif ($action === 'publish') {
        // First publish the exam
        $stmt = $conn->prepare("UPDATE exams SET status = 'published' WHERE id = ?");
        $stmt->bind_param("i", $exam_id);
        $stmt->execute();

        // Then assign the exam to all active students
        $conn->query("INSERT IGNORE INTO exam_students (exam_id, student_id)
                      SELECT $exam_id, id FROM users WHERE role = 'student' AND status = 'active'");

        $success = "Exam published and assigned to all students successfully.";
    } elseif ($action === 'unpublish') {
        $stmt = $conn->prepare("UPDATE exams SET status = 'draft' WHERE id = ?");
        $stmt->bind_param("i", $exam_id);
        $stmt->execute();
        $success = "Exam unpublished successfully.";
    } elseif ($action === 'delete') {
        $stmt = $conn->prepare("DELETE FROM exams WHERE id = ?");
        $stmt->bind_param("i", $exam_id);
        $stmt->execute();
        $success = "Exam deleted successfully.";
    }
}

// Get exams (all for admin, only own for teacher)
$where_clause = $_SESSION['role'] === 'admin' ? "" : "WHERE e.created_by = " . $_SESSION['user_id'];
$exams = $conn->query("SELECT e.*, u.name as creator_name FROM exams e JOIN users u ON e.created_by = u.id $where_clause ORDER BY e.created_at DESC")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Exams - Online Exam System</title>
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
                            <a href="manage_exams.php" class="list-group-item list-group-item-action active">Manage Exams</a>
                            <a href="manage_questions.php" class="list-group-item list-group-item-action">Manage Questions</a>
                            <a href="view_results.php" class="list-group-item list-group-item-action">View Results</a>
                            <a href="profile.php" class="list-group-item list-group-item-action">Profile</a>
                        <?php else: ?>
                            <a href="../teacher/dashboard.php" class="list-group-item list-group-item-action">Dashboard</a>
                            <a href="manage_exams.php" class="list-group-item list-group-item-action active">My Exams</a>
                            <a href="manage_questions.php" class="list-group-item list-group-item-action">Questions</a>
                            <a href="../teacher/assign_students.php" class="list-group-item list-group-item-action">Assign Students</a>
                            <a href="view_results.php" class="list-group-item list-group-item-action">Results</a>
                            <a href="profile.php" class="list-group-item list-group-item-action">Profile</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-9">
                <h2>Manage Exams</h2>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>

                <!-- Create Exam Form -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5>Create New Exam</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="create_exam" value="1">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="title" class="form-label">Exam Title *</label>
                                        <input type="text" class="form-control" id="title" name="title" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="exam_date" class="form-label">Exam Date & Time *</label>
                                        <input type="datetime-local" class="form-control" id="exam_date" name="exam_date" required>
                                    </div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="description" class="form-label">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="duration" class="form-label">Duration (minutes) *</label>
                                        <input type="number" class="form-control" id="duration" name="duration" min="1" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="total_marks" class="form-label">Total Marks *</label>
                                        <input type="number" class="form-control" id="total_marks" name="total_marks" min="1" required>
                                    </div>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-success">Create Exam</button>
                        </form>
                    </div>
                </div>

                <!-- Exams List -->
                <div class="card">
                    <div class="card-header">
                        <h5><?php echo $_SESSION['role'] === 'admin' ? 'All Exams' : 'My Exams'; ?></h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($exams)): ?>
                            <p class="text-muted">No exams created yet.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Title</th>
                                            <th>Date</th>
                                            <th>Duration</th>
                                            <th>Status</th>
                                            <th>Created By</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($exams as $exam): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($exam['title']); ?></td>
                                                <td><?php echo date('M d, Y H:i', strtotime($exam['exam_date'])); ?></td>
                                                <td><?php echo $exam['duration']; ?> min</td>
                                                <td>
                                                    <span class="badge bg-<?php
                                                        echo $exam['status'] === 'published' ? 'success' :
                                                             ($exam['status'] === 'completed' ? 'secondary' : 'warning');
                                                    ?>">
                                                        <?php echo ucfirst($exam['status']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo htmlspecialchars($exam['creator_name']); ?></td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <?php if ($exam['status'] === 'draft'): ?>
                                                            <a href="?action=publish&exam_id=<?php echo $exam['id']; ?>" class="btn btn-success btn-sm" onclick="return confirm('Publish this exam?')">Publish</a>
                                                        <?php elseif ($exam['status'] === 'published'): ?>
                                                            <a href="?action=unpublish&exam_id=<?php echo $exam['id']; ?>" class="btn btn-warning btn-sm" onclick="return confirm('Unpublish this exam?')">Unpublish</a>
                                                        <?php endif; ?>
                                                        <button type="button" class="btn btn-info btn-sm" onclick="openRescheduleModal(<?php echo $exam['id']; ?>, '<?php echo htmlspecialchars($exam['title']); ?>', '<?php echo $exam['exam_date']; ?>')">Reschedule</button>
                                                        <a href="manage_questions.php?exam_id=<?php echo $exam['id']; ?>" class="btn btn-primary btn-sm">Questions</a>
                                                        <a href="?action=delete&exam_id=<?php echo $exam['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this exam?')">Delete</a>
                                                    </div>
                                                </td>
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

    <!-- Reschedule Exam Modal -->
    <div class="modal fade" id="rescheduleModal" tabindex="-1" aria-labelledby="rescheduleModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="rescheduleModalLabel">Reschedule Exam</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="reschedule_exam" value="1">
                        <input type="hidden" name="exam_id" id="reschedule_exam_id">
                        <div class="mb-3">
                            <label for="reschedule_exam_title" class="form-label">Exam Title</label>
                            <input type="text" class="form-control" id="reschedule_exam_title" readonly>
                        </div>
                        <div class="mb-3">
                            <label for="current_exam_date" class="form-label">Current Date & Time</label>
                            <input type="text" class="form-control" id="current_exam_date" readonly>
                        </div>
                        <div class="mb-3">
                            <label for="new_exam_date" class="form-label">New Date & Time *</label>
                            <input type="datetime-local" class="form-control" id="new_exam_date" name="new_exam_date" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Reschedule Exam</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function openRescheduleModal(examId, examTitle, currentDate) {
            document.getElementById('reschedule_exam_id').value = examId;
            document.getElementById('reschedule_exam_title').value = examTitle;
            document.getElementById('current_exam_date').value = new Date(currentDate).toLocaleString();
            document.getElementById('new_exam_date').value = currentDate.substring(0, 16); // Format for datetime-local input
            new bootstrap.Modal(document.getElementById('rescheduleModal')).show();
        }
    </script>
</body>
</html>