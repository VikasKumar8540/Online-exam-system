<?php
// Database setup script
// Run this once to create the database and tables

$servername = "localhost";
$username = "root";
$password = "";

// Create connection to MySQL server
$conn = new mysqli($servername, $username, $password);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create database
$sql = "CREATE DATABASE IF NOT EXISTS online_exam_system";
if ($conn->query($sql) === TRUE) {
    echo "Database created successfully<br>";
} else {
    echo "Error creating database: " . $conn->error . "<br>";
}

// Select database
$conn->select_db("online_exam_system");

// Create users table
$sql = "CREATE TABLE IF NOT EXISTS users (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'teacher', 'student') NOT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql) === TRUE) {
    echo "Users table created successfully<br>";
} else {
    echo "Error creating users table: " . $conn->error . "<br>";
}

// Create exams table
$sql = "CREATE TABLE IF NOT EXISTS exams (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    created_by INT(11) NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    exam_date DATETIME NOT NULL,
    duration INT(11) NOT NULL COMMENT 'Duration in minutes',
    total_marks INT(11) NOT NULL,
    status ENUM('draft', 'published', 'completed') DEFAULT 'draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
)";

if ($conn->query($sql) === TRUE) {
    echo "Exams table created successfully<br>";
} else {
    echo "Error creating exams table: " . $conn->error . "<br>";
}

// Create questions table
$sql = "CREATE TABLE IF NOT EXISTS questions (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    exam_id INT(11) NOT NULL,
    question TEXT NOT NULL,
    option_a VARCHAR(255) NOT NULL,
    option_b VARCHAR(255) NOT NULL,
    option_c VARCHAR(255) NOT NULL,
    option_d VARCHAR(255) NOT NULL,
    correct_option CHAR(1) NOT NULL,
    marks INT(11) DEFAULT 1,
    FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE
)";

if ($conn->query($sql) === TRUE) {
    echo "Questions table created successfully<br>";
} else {
    echo "Error creating questions table: " . $conn->error . "<br>";
}

// Create exam_students table
$sql = "CREATE TABLE IF NOT EXISTS exam_students (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    exam_id INT(11) NOT NULL,
    student_id INT(11) NOT NULL,
    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_exam_student (exam_id, student_id)
)";

if ($conn->query($sql) === TRUE) {
    echo "Exam_students table created successfully<br>";
} else {
    echo "Error creating exam_students table: " . $conn->error . "<br>";
}

// Create results table
$sql = "CREATE TABLE IF NOT EXISTS results (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    student_id INT(11) NOT NULL,
    exam_id INT(11) NOT NULL,
    score INT(11) NOT NULL,
    total_marks INT(11) NOT NULL,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('completed', 'timeout') DEFAULT 'completed',
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE,
    UNIQUE KEY unique_student_exam (student_id, exam_id)
)";

if ($conn->query($sql) === TRUE) {
    echo "Results table created successfully<br>";
} else {
    echo "Error creating results table: " . $conn->error . "<br>";
}

// Insert default admin user
$admin_password = password_hash("admin123", PASSWORD_DEFAULT);
$sql = "INSERT IGNORE INTO users (name, email, password, role) VALUES ('Administrator', 'admin@example.com', '$admin_password', 'admin')";

if ($conn->query($sql) === TRUE) {
    echo "Default admin user created successfully<br>";
} else {
    echo "Error creating admin user: " . $conn->error . "<br>";
}

$conn->close();

echo "<br>Database setup completed! You can now access the system.";
?>