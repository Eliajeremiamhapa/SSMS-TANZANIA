<?php
// ADMIN/add_student.php
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    header('Location: ../ACCOUNTANT/login.php');
    exit();
}

$page_title = "Add New Student";
include 'includes/admin_header.php';

$error = '';
$success = '';

// Generate a random password
function generatePassword($length = 8) {
    return substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, $length);
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $student_number = trim($_POST['student_number']);
    $full_name = trim($_POST['full_name']);
    $class = trim($_POST['class']);
    $parent_phone = trim($_POST['parent_phone']);
    $email = trim($_POST['email']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    // If username not provided, generate from student number
    if (empty($username)) {
        $username = strtolower(str_replace(' ', '_', $full_name));
    }
    
    // If password not provided, generate random
    if (empty($password)) {
        $password = generatePassword();
    }
    
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    try {
        $pdo->beginTransaction();
        
        // Check if username already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            throw new Exception("Username '{$username}' already exists. Please use a different username.");
        }
        
        // Check if student number already exists
        $stmt = $pdo->prepare("SELECT id FROM students WHERE student_number = ?");
        $stmt->execute([$student_number]);
        if ($stmt->fetch()) {
            throw new Exception("Student number '{$student_number}' already exists.");
        }
        
        // Create user account
        $stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, email, role, is_active) VALUES (?, ?, ?, ?, 'student', 1)");
        $stmt->execute([$username, $hashed_password, $full_name, $email]);
        $user_id = $pdo->lastInsertId();
        
        // Create student profile
        $stmt = $pdo->prepare("INSERT INTO students (user_id, student_number, full_name, class, parent_phone, email, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");
        $stmt->execute([$user_id, $student_number, $full_name, $class, $parent_phone, $email]);
        
        // Log activity
        $stmt = $pdo->prepare("INSERT INTO system_logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], 'Created Student', "Created student account: {$full_name} ({$student_number})", $_SERVER['REMOTE_ADDR']]);
        
        $pdo->commit();
        
        $success = "
            <strong>✅ Student account created successfully!</strong><br><br>
            <strong>Student Details:</strong><br>
            Name: {$full_name}<br>
            Student Number: {$student_number}<br>
            Class: {$class}<br>
            Parent Phone: {$parent_phone}<br>
            <br>
            <strong>Login Credentials:</strong><br>
            Username: <strong>{$username}</strong><br>
            Password: <strong>{$password}</strong><br>
            <br>
            <a href='../STUDENT/index.php' target='_blank'>Click here to test login →</a>
        ";
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "❌ " . $e->getMessage();
    }
}

// Get classes for dropdown
$classes = ['Form 1A', 'Form 1B', 'Form 2A', 'Form 2B', 'Form 3A', 'Form 3B', 'Form 4A', 'Form 4B', 'Standard 5', 'Standard 6', 'Standard 7'];
?>

<div class="container">
    <h1>➕ Add New Student</h1>
    <p>Create a new student account. The student will receive these credentials to login.</p>
    
    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php else: ?>
    
    <div class="form-card">
        <form method="POST">
            <div class="two-columns">
                <div class="form-group">
                    <label>Student Number *</label>
                    <input type="text" name="student_number" required placeholder="e.g., SSMS001, 2025001">
                    <small>Unique identification number for the student</small>
                </div>
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="full_name" required placeholder="e.g., Juma Hassan">
                </div>
                <div class="form-group">
                    <label>Class *</label>
                    <select name="class" required>
                        <option value="">-- Select Class --</option>
                        <?php foreach ($classes as $c): ?>
                            <option value="<?php echo $c; ?>"><?php echo $c; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Parent Phone *</label>
                    <input type="tel" name="parent_phone" required placeholder="e.g., 0712345678">
                    <small>For SMS notifications and emergency contact</small>
                </div>
                <div class="form-group">
                    <label>Email (Optional)</label>
                    <input type="email" name="email" placeholder="student@example.com">
                </div>
                <div class="form-group">
                    <label>Username (Optional)</label>
                    <input type="text" name="username" placeholder="Leave empty to auto-generate">
                    <small>If left empty, username will be generated from name</small>
                </div>
                <div class="form-group">
                    <label>Password (Optional)</label>
                    <input type="text" name="password" placeholder="Leave empty to auto-generate">
                    <small>If left empty, a random password will be generated</small>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">➕ Create Student Account</button>
            <a href="users.php?role=student" class="btn btn-secondary">View All Students</a>
        </form>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/admin_footer.php'; ?>