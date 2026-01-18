<?php
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config/database.php';

$message = '';
$message_type = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_student'])) {
        // Add new student
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

        if (!empty($name) && !empty($email) && !empty($_POST['password'])) {
            $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'student')");
            $stmt->bind_param("sss", $name, $email, $password);

            if ($stmt->execute()) {
                $message = "Student added successfully!";
                $message_type = "success";
            } else {
                $message = "Error adding student: " . $conn->error;
                $message_type = "danger";
            }
            $stmt->close();
        } else {
            $message = "Please fill in all fields.";
            $message_type = "warning";
        }
    } elseif (isset($_POST['update_student'])) {
        // Update student
        $id = $_POST['student_id'];
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $status = $_POST['status'];

        if (!empty($name) && !empty($email)) {
            $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, status = ? WHERE id = ? AND role = 'student'");
            $stmt->bind_param("sssi", $name, $email, $status, $id);

            if ($stmt->execute()) {
                $message = "Student updated successfully!";
                $message_type = "success";
            } else {
                $message = "Error updating student: " . $conn->error;
                $message_type = "danger";
            }
            $stmt->close();
        }
    } elseif (isset($_POST['delete_student'])) {
        // Delete student
        $id = $_POST['student_id'];

        $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'student'");
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            $message = "Student deleted successfully!";
            $message_type = "success";
        } else {
            $message = "Error deleting student: " . $conn->error;
            $message_type = "danger";
        }
        $stmt->close();
    }
}

// Get all students
$students = $conn->query("SELECT * FROM users WHERE role = 'student' ORDER BY created_at DESC");

// Get student statistics
$active_students = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'student' AND status = 'active'")->fetch_assoc()['count'];
$inactive_students = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'student' AND status = 'inactive'")->fetch_assoc()['count'];
$total_students = $students->num_rows;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Students - Admin Dashboard</title>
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
                        <a href="dashboard.php" class="list-group-item list-group-item-action">Dashboard</a>
                        <a href="manage_teachers.php" class="list-group-item list-group-item-action">Manage Teachers</a>
                        <a href="manage_students.php" class="list-group-item list-group-item-action active">Manage Students</a>
                        <a href="manage_exams.php" class="list-group-item list-group-item-action">Manage Exams</a>
                        <a href="manage_questions.php" class="list-group-item list-group-item-action">Manage Questions</a>
                        <a href="view_results.php" class="list-group-item list-group-item-action">View Results</a>
                        <a href="profile.php" class="list-group-item list-group-item-action">Profile</a>
                    </div>
                </div>
            </div>
            <div class="col-md-9">
                <h2>Manage Students</h2>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Add Student Form -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5>Add New Student</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="" data-validate id="add-student-form">
                            <div class="row">
                                <div class="col-md-4">
                                    <label for="name" class="form-label">Full Name</label>
                                    <input type="text" class="form-control" id="name" name="name" required>
                                </div>
                                <div class="col-md-4">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="email" name="email" required>
                                </div>
                                <div class="col-md-4">
                                    <label for="password" class="form-label">Password</label>
                                    <input type="password" class="form-control" id="password" name="password" required>
                                    <div class="password-feedback mt-1"></div>
                                </div>
                            </div>
                            <div class="mt-3">
                                <button type="submit" name="add_student" class="btn btn-success">Add Student</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo $total_students; ?></h5>
                                <p class="card-text">Total Students</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo $active_students; ?></h5>
                                <p class="card-text">Active Students</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo $inactive_students; ?></h5>
                                <p class="card-text">Inactive Students</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Students List -->
                <div class="card">
                    <div class="card-header">
                        <h5>All Students (<?php echo $students->num_rows; ?>)</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($students->num_rows > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Name</th>
                                            <th>Email</th>
                                            <th>Status</th>
                                            <th>Created</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($student = $students->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo $student['id']; ?></td>
                                                <td><?php echo htmlspecialchars($student['name']); ?></td>
                                                <td><?php echo htmlspecialchars($student['email']); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php echo $student['status'] == 'active' ? 'success' : 'secondary'; ?>">
                                                        <?php echo ucfirst($student['status']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('M d, Y', strtotime($student['created_at'])); ?></td>
                                                <td>
                                                    <button class="btn btn-sm btn-primary" onclick="editStudent(<?php echo $student['id']; ?>, '<?php echo addslashes($student['name']); ?>', '<?php echo addslashes($student['email']); ?>', '<?php echo $student['status']; ?>')">Edit</button>
                                                    <button class="btn btn-sm btn-danger" onclick="deleteStudent(<?php echo $student['id']; ?>, '<?php echo addslashes($student['name']); ?>')">Delete</button>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">No students found. Add your first student above.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Student Modal -->
    <div class="modal fade" id="editStudentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Student</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="student_id" id="edit_student_id">
                        <div class="mb-3">
                            <label for="edit_name" class="form-label">Full Name</label>
                            <input type="text" class="form-control" id="edit_name" name="name" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="edit_email" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_status" class="form-label">Status</label>
                            <select class="form-control" id="edit_status" name="status">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_student" class="btn btn-primary">Update Student</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Student Modal -->
    <div class="modal fade" id="deleteStudentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Delete Student</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="student_id" id="delete_student_id">
                        <p>Are you sure you want to delete student "<span id="delete_student_name"></span>"?</p>
                        <p class="text-danger">This action cannot be undone!</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="delete_student" class="btn btn-danger">Delete Student</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/validation.js"></script>
    <script>
        function editStudent(id, name, email, status) {
            document.getElementById('edit_student_id').value = id;
            document.getElementById('edit_name').value = name;
            document.getElementById('edit_email').value = email;
            document.getElementById('edit_status').value = status;

            new bootstrap.Modal(document.getElementById('editStudentModal')).show();
        }

        function deleteStudent(id, name) {
            document.getElementById('delete_student_id').value = id;
            document.getElementById('delete_student_name').textContent = name;

            new bootstrap.Modal(document.getElementById('deleteStudentModal')).show();
        }
    </script>
</body>
</html>