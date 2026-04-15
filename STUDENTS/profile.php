<?php
// STUDENTS/profile.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Direct database connection
$host = 'localhost';
$dbname = 'accountant';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: ../ACCOUNTANT/login.php');
    exit();
}

// Get student details - NO JOIN with users table (user_id doesn't exist)
$student = null;

// Try by student_number (username)
$stmt = $pdo->prepare("SELECT * FROM students WHERE student_number = ?");
$stmt->execute([$_SESSION['username']]);
$student = $stmt->fetch();

// Try by full_name
if (!$student) {
    $stmt = $pdo->prepare("SELECT * FROM students WHERE full_name = ?");
    $stmt->execute([$_SESSION['full_name']]);
    $student = $stmt->fetch();
}

// If still not found, create basic record
if (!$student) {
    $stmt = $pdo->prepare("INSERT INTO students (student_number, full_name, class, parent_phone, is_active) VALUES (?, ?, ?, ?, 1)");
    $stmt->execute([$_SESSION['username'], $_SESSION['full_name'], 'Not Assigned', '']);
    
    $stmt = $pdo->prepare("SELECT * FROM students WHERE student_number = ?");
    $stmt->execute([$_SESSION['username']]);
    $student = $stmt->fetch();
}

$page_title = "My Profile";
include 'includes/student_header.php';
?>

<div class="container">
    <h1>👤 My Profile</h1>
    
    <div class="two-columns">
        <!-- Profile Information -->
        <div class="form-card">
            <div style="text-align: center;">
                <div style="width: 100px; height: 100px; background: #1e3c72; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem auto;">
                    <i class="fas fa-user-graduate" style="font-size: 3rem; color: white;"></i>
                </div>
            </div>
            
            <h3>📝 Personal Information</h3>
            <table class="data-table">
                <tr><th>Student ID</th><td><?php echo htmlspecialchars($student['student_number']); ?></small></td>
                <tr><th>Full Name</th><td><?php echo htmlspecialchars($student['full_name']); ?></small></small></td>
                <tr><th>Class</th><td><?php echo htmlspecialchars($student['class']); ?></small></small></td>
                <tr><th>Parent Phone</th><td><?php echo htmlspecialchars($student['parent_phone']); ?></small></small></td>
                <tr><th>Status</th><td><?php echo $student['is_active'] ? '<span style="color:green;">✅ Active</span>' : '<span style="color:red;">❌ Inactive</span>'; ?></small></small></td>
                <tr><th>Registered Date</th><td><?php echo date('d-m-Y', strtotime($student['created_at'])); ?></small></small></td>
            </table>
        </div>
        
        <!-- Account Information -->
        <div class="form-card">
            <h3>🔐 Account Information</h3>
            <table class="data-table">
                <tr><th>Username</th><td><?php echo htmlspecialchars($_SESSION['username']); ?></small></small></td>
                <tr><th>Role</th><td><?php echo ucfirst($_SESSION['role']); ?></small></small></td>
                <tr><th>Account Status</th><td><span class="status-badge status-active">Active</span></small></small></td>
            </table>
            
            <h3 style="margin-top: 1.5rem;">📱 Smart Card Information</h3>
            <?php
            $stmt = $pdo->prepare("SELECT * FROM smart_cards WHERE student_id = ? AND is_active = 1");
            $stmt->execute([$student['id']]);
            $card = $stmt->fetch();
            ?>
            <table class="data-table">
                <tr><th>Card UID</th><td><?php echo $card ? htmlspecialchars($card['card_uid']) : 'No card assigned'; ?></small></small></td>
                <tr><th>Payment Reference</th><td><?php echo $card ? htmlspecialchars($card['payment_reference']) : 'N/A'; ?></small></small></td>
                <tr><th>Card Balance</th><td><?php echo $card ? 'TZS ' . number_format($card['balance']) : 'N/A'; ?></small></small></td>
                <tr><th>Card Status</th><td><?php echo $card ? '<span style="color:green;">✅ Active</span>' : '<span style="color:orange;">⚠️ Not Issued</span>'; ?></small></small></td>
            </table>
        </div>
    </div>
    
    <!-- Parent Information -->
    <div class="form-card">
        <h3>👪 Parent / Guardian Information</h3>
        <table class="data-table">
            <tr><th>Parent Phone</th><td><?php echo htmlspecialchars($student['parent_phone']); ?></small></small></td>
            <tr><th>Emergency Contact</th><td><?php echo htmlspecialchars($student['parent_phone']); ?></small></small></td>
        </table>
        <p class="alert alert-info" style="margin-top: 1rem;">
            <i class="fas fa-info-circle"></i> For any changes to your profile information, please contact the school administration.
        </p>
    </div>
</div>

<?php include 'includes/student_footer.php'; ?>