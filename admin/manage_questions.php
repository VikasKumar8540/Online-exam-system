<?php
session_start();

// Check if user is logged in and is admin or teacher
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'teacher'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config/database.php';

$message = '';
$message_type = '';

$exam_id = isset($_GET['exam_id']) ? (int)$_GET['exam_id'] : 0;

// Get exam details
$exam = null;
if ($exam_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM exams WHERE id = ?");
    $stmt->bind_param("i", $exam_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $exam = $result->fetch_assoc();
    $stmt->close();
}

if (!$exam || ($_SESSION['role'] === 'teacher' && $exam['created_by'] != $_SESSION['user_id'])) {
    header("Location: manage_exams.php");
    exit();
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_question'])) {
        // Add new question
        $question = trim($_POST['question']);
        $option_a = trim($_POST['option_a']);
        $option_b = trim($_POST['option_b']);
        $option_c = trim($_POST['option_c']);
        $option_d = trim($_POST['option_d']);
        $correct_option = $_POST['correct_option'];
        $marks = (int)$_POST['marks'];

        if (!empty($question) && !empty($option_a) && !empty($option_b) && !empty($option_c) && !empty($option_d) && !empty($correct_option)) {
            $stmt = $conn->prepare("INSERT INTO questions (exam_id, question, option_a, option_b, option_c, option_d, correct_option, marks) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("issssssi", $exam_id, $question, $option_a, $option_b, $option_c, $option_d, $correct_option, $marks);

            if ($stmt->execute()) {
                $message = "Question added successfully!";
                $message_type = "success";
            } else {
                $message = "Error adding question: " . $conn->error;
                $message_type = "danger";
            }
            $stmt->close();
        } else {
            $message = "Please fill in all fields.";
            $message_type = "warning";
        }
    } elseif (isset($_POST['update_question'])) {
        // Update question
        $question_id = $_POST['question_id'];
        $question = trim($_POST['question']);
        $option_a = trim($_POST['option_a']);
        $option_b = trim($_POST['option_b']);
        $option_c = trim($_POST['option_c']);
        $option_d = trim($_POST['option_d']);
        $correct_option = $_POST['correct_option'];
        $marks = (int)$_POST['marks'];

        if (!empty($question) && !empty($option_a) && !empty($option_b) && !empty($option_c) && !empty($option_d) && !empty($correct_option)) {
            $stmt = $conn->prepare("UPDATE questions SET question = ?, option_a = ?, option_b = ?, option_c = ?, option_d = ?, correct_option = ?, marks = ? WHERE id = ? AND exam_id = ?");
            $stmt->bind_param("ssssssiii", $question, $option_a, $option_b, $option_c, $option_d, $correct_option, $marks, $question_id, $exam_id);

            if ($stmt->execute()) {
                $message = "Question updated successfully!";
                $message_type = "success";
            } else {
                $message = "Error updating question: " . $conn->error;
                $message_type = "danger";
            }
            $stmt->close();
        }
    } elseif (isset($_POST['delete_question'])) {
        // Delete question
        $question_id = $_POST['question_id'];

        $stmt = $conn->prepare("DELETE FROM questions WHERE id = ? AND exam_id = ?");
        $stmt->bind_param("ii", $question_id, $exam_id);

        if ($stmt->execute()) {
            $message = "Question deleted successfully!";
            $message_type = "success";
        } else {
            $message = "Error deleting question: " . $conn->error;
            $message_type = "danger";
        }
        $stmt->close();
    }
}

// Get all questions for this exam
$questions = $conn->query("SELECT * FROM questions WHERE exam_id = $exam_id ORDER BY id");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Questions - <?php echo htmlspecialchars($exam['title']); ?></title>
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
            <div class="col-12">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="<?php echo $_SESSION['role'] === 'admin' ? 'dashboard.php' : '../teacher/dashboard.php'; ?>"><?php echo ucfirst($_SESSION['role']); ?> Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="manage_exams.php">Manage Exams</a></li>
                        <li class="breadcrumb-item active"><?php echo htmlspecialchars($exam['title']); ?> - Questions</li>
                    </ol>
                </nav>

                <h2>Questions for: <?php echo htmlspecialchars($exam['title']); ?></h2>
                <p class="text-muted">Total Questions: <?php echo $questions->num_rows; ?></p>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Add Question Form -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5>Add New Question</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="" data-validate id="add-question-form">
                            <div class="mb-3">
                                <label for="question" class="form-label">Question *</label>
                                <textarea class="form-control" id="question" name="question" rows="3" required></textarea>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <label for="option_a" class="form-label">Option A *</label>
                                    <input type="text" class="form-control" id="option_a" name="option_a" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="option_b" class="form-label">Option B *</label>
                                    <input type="text" class="form-control" id="option_b" name="option_b" required>
                                </div>
                            </div>
                            <div class="row mt-3">
                                <div class="col-md-6">
                                    <label for="option_c" class="form-label">Option C *</label>
                                    <input type="text" class="form-control" id="option_c" name="option_c" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="option_d" class="form-label">Option D *</label>
                                    <input type="text" class="form-control" id="option_d" name="option_d" required>
                                </div>
                            </div>
                            <div class="row mt-3">
                                <div class="col-md-6">
                                    <label for="correct_option" class="form-label">Correct Option *</label>
                                    <select class="form-control" id="correct_option" name="correct_option" required>
                                        <option value="">Select correct answer</option>
                                        <option value="a">A</option>
                                        <option value="b">B</option>
                                        <option value="c">C</option>
                                        <option value="d">D</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="marks" class="form-label">Marks *</label>
                                    <input type="number" class="form-control" id="marks" name="marks" min="1" value="1" required>
                                </div>
                            </div>
                            <div class="mt-3">
                                <button type="submit" name="add_question" class="btn btn-success">Add Question</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Questions List -->
                <div class="card">
                    <div class="card-header">
                        <h5>All Questions</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($questions->num_rows > 0): ?>
                            <?php $count = 1; while ($question = $questions->fetch_assoc()): ?>
                                <div class="card mb-3">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <h6 class="mb-0">Question <?php echo $count++; ?> (<?php echo $question['marks']; ?> marks)</h6>
                                        <div>
                                            <button class="btn btn-sm btn-primary" onclick="editQuestion(<?php echo htmlspecialchars(json_encode($question)); ?>)">Edit</button>
                                            <button class="btn btn-sm btn-danger" onclick="deleteQuestion(<?php echo $question['id']; ?>)">Delete</button>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <p class="mb-3"><strong><?php echo htmlspecialchars($question['question']); ?></strong></p>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <p class="mb-1">A) <?php echo htmlspecialchars($question['option_a']); ?></p>
                                                <p class="mb-1">B) <?php echo htmlspecialchars($question['option_b']); ?></p>
                                            </div>
                                            <div class="col-md-6">
                                                <p class="mb-1">C) <?php echo htmlspecialchars($question['option_c']); ?></p>
                                                <p class="mb-1">D) <?php echo htmlspecialchars($question['option_d']); ?></p>
                                            </div>
                                        </div>
                                        <p class="text-success mt-2"><strong>Correct Answer: <?php echo strtoupper($question['correct_option']); ?></strong></p>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p class="text-muted">No questions found. Add your first question above.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Question Modal -->
    <div class="modal fade" id="editQuestionModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Question</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="question_id" id="edit_question_id">
                        <div class="mb-3">
                            <label for="edit_question" class="form-label">Question *</label>
                            <textarea class="form-control" id="edit_question" name="question" rows="3" required></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <label for="edit_option_a" class="form-label">Option A *</label>
                                <input type="text" class="form-control" id="edit_option_a" name="option_a" required>
                            </div>
                            <div class="col-md-6">
                                <label for="edit_option_b" class="form-label">Option B *</label>
                                <input type="text" class="form-control" id="edit_option_b" name="option_b" required>
                            </div>
                        </div>
                        <div class="row mt-3">
                            <div class="col-md-6">
                                <label for="edit_option_c" class="form-label">Option C *</label>
                                <input type="text" class="form-control" id="edit_option_c" name="option_c" required>
                            </div>
                            <div class="col-md-6">
                                <label for="edit_option_d" class="form-label">Option D *</label>
                                <input type="text" class="form-control" id="edit_option_d" name="option_d" required>
                            </div>
                        </div>
                        <div class="row mt-3">
                            <div class="col-md-6">
                                <label for="edit_correct_option" class="form-label">Correct Option *</label>
                                <select class="form-control" id="edit_correct_option" name="correct_option" required>
                                    <option value="a">A</option>
                                    <option value="b">B</option>
                                    <option value="c">C</option>
                                    <option value="d">D</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="edit_marks" class="form-label">Marks *</label>
                                <input type="number" class="form-control" id="edit_marks" name="marks" min="1" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_question" class="btn btn-primary">Update Question</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Question Modal -->
    <div class="modal fade" id="deleteQuestionModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Delete Question</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="question_id" id="delete_question_id">
                        <p>Are you sure you want to delete this question?</p>
                        <p class="text-danger">This action cannot be undone!</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="delete_question" class="btn btn-danger">Delete Question</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/validation.js"></script>
    <script>
        function editQuestion(question) {
            document.getElementById('edit_question_id').value = question.id;
            document.getElementById('edit_question').value = question.question;
            document.getElementById('edit_option_a').value = question.option_a;
            document.getElementById('edit_option_b').value = question.option_b;
            document.getElementById('edit_option_c').value = question.option_c;
            document.getElementById('edit_option_d').value = question.option_d;
            document.getElementById('edit_correct_option').value = question.correct_option;
            document.getElementById('edit_marks').value = question.marks;

            new bootstrap.Modal(document.getElementById('editQuestionModal')).show();
        }

        function deleteQuestion(id) {
            document.getElementById('delete_question_id').value = id;
            new bootstrap.Modal(document.getElementById('deleteQuestionModal')).show();
        }
    </script>
</body>
</html>