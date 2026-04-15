<?php
// TEACHERS/attendance.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$host = 'localhost'; $dbname = 'accountant'; $username = 'root'; $password = '';
try { $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password); } catch(PDOException $e) { die("Database Error: " . $e->getMessage()); }

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') { header('Location: ../ACCOUNTANT/login.php'); exit(); }

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_attendance'])) {
    $student_id = $_POST['student_id'];
    $status = $_POST['status'];
    $remarks = $_POST['remarks'] ?? '';
    
    try {
        $stmt = $pdo->prepare("INSERT INTO attendance (student_id, attendance_date, status, remarks) VALUES (?, CURDATE(), ?, ?) ON DUPLICATE KEY UPDATE status = ?, remarks = ?");
        $stmt->execute([$student_id, $status, $remarks, $status, $remarks]);
        $success = "✅ Attendance recorded!";
    } catch(Exception $e) { $error = "❌ Error: " . $e->getMessage(); }
}

$page_title = "Mark Attendance";
include 'includes/teacher_header.php';

$stmt = $pdo->prepare("SELECT class FROM teacher_classes WHERE teacher_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$classes = $stmt->fetchAll();
?>

<div class="container">
    <h1>📅 Mark Student Attendance</h1>
    <?php if($success) echo "<div class='alert alert-success'>$success</div>"; ?>
    <?php if($error) echo "<div class='alert alert-danger'>$error</div>"; ?>
    
    <div class="form-card">
        <form method="POST">
            <div class="form-group"><label>Select Class</label>
                <select name="class" id="class_select" required><option value="">-- Select Class --</option>
                    <?php foreach ($classes as $c): ?><option value="<?php echo $c['class']; ?>"><?php echo $c['class']; ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-group"><label>Select Student</label>
                <select name="student_id" id="student_select" required><option value="">-- First Select Class --</option></select>
            </div>
            <div class="form-group"><label>Status</label>
                <select name="status" required><option value="present">✅ Present</option><option value="absent">❌ Absent</option><option value="late">⏰ Late</option></select>
            </div>
            <div class="form-group"><label>Remarks (Optional)</label><input type="text" name="remarks" placeholder="e.g., Sick, Late arrival"></div>
            <button type="submit" name="save_attendance" class="btn btn-primary">💾 Save Attendance</button>
        </form>
    </div>
</div>

<script>
document.getElementById('class_select').addEventListener('change', function() {
    fetch('get_students.php?class=' + encodeURIComponent(this.value))
        .then(r => r.json()).then(data => {
            var select = document.getElementById('student_select');
            select.innerHTML = '<option value="">-- Select Student --</option>';
            data.forEach(s => select.innerHTML += `<option value="${s.id}">${s.full_name} (${s.student_number})</option>`);
        });
});
</script>
<?php include 'includes/teacher_footer.php'; ?>