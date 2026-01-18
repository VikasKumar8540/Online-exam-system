# Online Examination System

A comprehensive web-based examination platform built with PHP, MySQL, HTML, CSS, and JavaScript.

## Features

- **Role-based Access Control**: Admin, Teacher, and Student roles with specific permissions
- **Exam Management**: Create, schedule, and manage exams
- **Question Bank**: Multiple choice questions with automatic grading
- **Real-time Timer**: JavaScript-powered exam timer with auto-submit
- **Result Management**: Automatic evaluation and result tracking
- **User Management**: Add, edit, and manage users across roles

## Installation

1. **Prerequisites**:
   - XAMPP/WAMP server
   - PHP 7.4 or higher
   - MySQL 5.7 or higher

2. **Setup**:
   - Clone or download the project to `C:\xampp\htdocs\online_exam_system`
   - Start XAMPP and ensure Apache and MySQL are running
   - Open browser and go to `http://localhost/online_exam_system/setup_database.php`
   - This will create the database and tables automatically

3. **Default Login**:
   - **Admin**: admin@example.com / admin123

## Project Structure

```
online_exam_system/
├── admin/           # Admin-specific pages
├── teacher/         # Teacher-specific pages
├── student/         # Student-specific pages
├── auth/            # Authentication pages
├── config/          # Database configuration
├── assets/          # CSS, JS, images
├── includes/        # Reusable components
├── index.php        # Main entry point
├── logout.php       # Logout handler
└── setup_database.php # Database setup script
```

## Technologies Used

- **Backend**: PHP (Core PHP)
- **Database**: MySQL
- **Frontend**: HTML5, CSS3, Bootstrap 5
- **JavaScript**: Vanilla JS for client-side functionality
- **Server**: XAMPP (Apache, MySQL, PHP)

## Database Schema

- `users`: User accounts with roles
- `exams`: Exam definitions and settings
- `questions`: Multiple choice questions
- `exam_students`: Student-exam assignments
- `results`: Exam results and scores

## Usage

1. Access the system at `http://localhost/online_exam_system`
2. Login with appropriate credentials
3. Navigate through the role-specific dashboard
4. Perform actions based on your role permissions

## Development

This project follows a modular structure for easy maintenance and extension. Each role has its own directory with specific functionality.

## License

This project is for educational purposes.