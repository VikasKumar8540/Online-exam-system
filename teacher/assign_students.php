<?php
session_start();

// Check if user is logged in and is teacher
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config/database.php';

// Handle student assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_students'])) {
    $exam_id = (int)$_POST['exam_id'];
    $student_ids = isset($_POST['student_ids']) ? $_POST['student_ids'] : [];
    $assign_all = isset($_POST['assign_all']);

    // Verify exam belongs to teacher
    $exam_check = $conn->prepare("SELECT id, title FROM exams WHERE id = ? AND created_by = ?");
    $exam_check->bind_param("ii", $exam_id, $_SESSION['user_id']);
    $exam_check->execute();
    $exam = $exam_check->get_result()->fetch_assoc();

    if (!$exam) {
        $error = "Exam not found or access denied.";
    } else {
        // Remove existing assignments
        $conn->query("DELETE FROM exam_students WHERE exam_id = $exam_id");

        // Add new assignments
        if ($assign_all) {
            // Assign to all active students
            $conn->query("INSERT INTO exam_students (exam_id, student_id)
                          SELECT $exam_id, id FROM users WHERE role = 'student' AND status = 'active'");
            $success = "Exam assigned to all active students successfully.";
        } elseif (!empty($student_ids)) {
            // Assign to selected students
            $stmt = $conn->prepare("INSERT INTO exam_students (exam_id, student_id) VALUES (?, ?)");
            foreach ($student_ids as $student_id) {
                $stmt->bind_param("ii", $exam_id, $student_id);
                $stmt->execute();
            }
            $success = "Exam assigned to selected students successfully.";
        } else {
            $error = "Please select students to assign or check 'Assign to all active students'.";
        }
    }
}

// Get teacher's exams
$exams = $conn->query("SELECT * FROM exams WHERE created_by = " . $_SESSION['user_id'] . " ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);

// Get all active students
$students = $conn->query("SELECT id, name, email FROM users WHERE role = 'student' AND status = 'active' ORDER BY name")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Students - Online Exam System</title>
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
                        <a href="dashboard.php" class="list-group-item list-group-item-action">Dashboard</a>
                        <a href="../admin/manage_exams.php" class="list-group-item list-group-item-action">Create Exam</a>
                        <a href="manage_exams.php" class="list-group-item list-group-item-action">My Exams</a>
                        <a href="../admin/manage_questions.php" class="list-group-item list-group-item-action">Questions</a>
                        <a href="assign_students.php" class="list-group-item list-group-item-action active">Assign Students</a>
                        <a href="../admin/view_results.php" class="list-group-item list-group-item-action">Results</a>
                        <a href="../admin/profile.php" class="list-group-item list-group-item-action">Profile</a>
                    </div>
                </div>
            </div>
            <div class="col-md-9">
                <h2>Assign Students to Exams</h2>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>

                <?php if (empty($exams)): ?>
                    <p class="text-muted">No exams created yet. <a href="../admin/manage_exams.php">Create an exam first</a>.</p>
                <?php else: ?>
                    <?php foreach ($exams as $exam): ?>
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5><?php echo htmlspecialchars($exam['title']); ?></h5>
                                <small class="text-muted">Status: <?php echo ucfirst($exam['status']); ?> | Date: <?php echo date('M d, Y H:i', strtotime($exam['exam_date'])); ?></small>
                            </div>
                            <div class="card-body">
                                <?php
                                // Get currently assigned students
                                $assigned_students = $conn->query("SELECT student_id FROM exam_students WHERE exam_id = " . $exam['id'])->fetch_all(MYSQLI_ASSOC);
                                $assigned_ids = array_column($assigned_students, 'student_id');
                                $assigned_count = count($assigned_ids);
                                $total_students = count($students);
                                ?>
                                <div class="mb-3">
                                    <strong>Currently Assigned:</strong> <?php echo $assigned_count; ?> of <?php echo $total_students; ?> students
                                </div>

                                <form method="POST">
                                    <input type="hidden" name="assign_students" value="1">
                                    <input type="hidden" name="exam_id" value="<?php echo $exam['id']; ?>">

                                    <!-- Assign All Checkbox -->
                                    <div class="form-check mb-3">
                                        <input class="form-check-input" type="checkbox" name="assign_all" value="1" id="assign_all_<?php echo $exam['id']; ?>">
                                        <label class="form-check-label" for="assign_all_<?php echo $exam['id']; ?>">
                                            <strong>Assign to all active students (<?php echo $total_students; ?> students)</strong>
                                        </label>
                                    </div>

                                    <!-- Individual Student Selection -->
                                    <div id="student_selection_<?php echo $exam['id']; ?>" style="max-height: 300px; overflow-y: auto; border: 1px solid #dee2e6; padding: 10px; border-radius: 5px;">
                                        <div class="mb-2">
                                            <strong>Or select individual students:</strong>
                                        </div>
                                        <div class="row">
                                            <?php foreach ($students as $student): ?>
                                                <div class="col-md-6">
                                                    <div class="form-check">
                                                        <input class="form-check-input student-checkbox" type="checkbox" name="student_ids[]" value="<?php echo $student['id']; ?>" id="student_<?php echo $exam['id']; ?>_<?php echo $student['id']; ?>" <?php echo in_array($student['id'], $assigned_ids) ? 'checked' : ''; ?>>
                                                        <label class="form-check-label" for="student_<?php echo $exam['id']; ?>_<?php echo $student['id']; ?>">
                                                            <?php echo htmlspecialchars($student['name']); ?> (<?php echo htmlspecialchars($student['email']); ?>)
                                                        </label>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>

                                    <div class="mt-3">
                                        <button type="submit" class="btn btn-primary">Update Assignments</button>
                                        <button type="button" class="btn btn-secondary ms-2" onclick="selectAllStudents(<?php echo $exam['id']; ?>)">Select All Students</button>
                                        <button type="button" class="btn btn-outline-secondary ms-2" onclick="clearAllStudents(<?php echo $exam['id']; ?>)">Clear All</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Function to select all students for a specific exam
        function selectAllStudents(examId) {
            const checkboxes = document.querySelectorAll(`#student_selection_${examId} input[type="checkbox"]`);
            checkboxes.forEach(checkbox => {
                checkbox.checked = true;
            });
        }

        // Function to clear all students for a specific exam
        function clearAllStudents(examId) {
            const checkboxes = document.querySelectorAll(`#student_selection_${examId} input[type="checkbox"]`);
            checkboxes.forEach(checkbox => {
                checkbox.checked = false;
            });
        }

        // Disable individual student selection when "Assign All" is checked
        document.addEventListener('DOMContentLoaded', function() {
            <?php foreach ($exams as $exam): ?>
                const assignAllCheckbox_<?php echo $exam['id']; ?> = document.getElementById('assign_all_<?php echo $exam['id']; ?>');
                const studentSelection_<?php echo $exam['id']; ?> = document.getElementById('student_selection_<?php echo $exam['id']; ?>');

                assignAllCheckbox_<?php echo $exam['id']; ?>.addEventListener('change', function() {
                    const checkboxes = studentSelection_<?php echo $exam['id']; ?>.querySelectorAll('input[type="checkbox"]');
                    if (this.checked) {
                        checkboxes.forEach(checkbox => {
                            checkbox.checked = false;
                            checkbox.disabled = true;
                        });
                        studentSelection_<?php echo $exam['id']; ?>.style.opacity = '0.5';
                    } else {
                        checkboxes.forEach(checkbox => {
                            checkbox.disabled = false;
                        });
                        studentSelection_<?php echo $exam['id']; ?>.style.opacity = '1';
                    }
                });
            <?php endforeach; ?>
        });
    </script>
</body>
</html>