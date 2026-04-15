<?php
// TEACHERS/marks.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$host = 'localhost'; $dbname = 'accountant'; $username = 'root'; $password = '';
try { $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password); } catch(PDOException $e) { die("Database Error: " . $e->getMessage()); }

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') { header('Location: ../ACCOUNTANT/login.php'); exit(); }

$success = '';
$error = '';

// Handle marks submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_marks'])) {
    $student_id = $_POST['student_id'];
    $subject = $_POST['subject'];
    $score = $_POST['score'];
    $exam_type = $_POST['exam_type'];
    
    try {
        $stmt = $pdo->prepare("INSERT INTO exam_results (student_id, subject, score, exam_type, exam_date) VALUES (?, ?, ?, ?, CURDATE())");
        $stmt->execute([$student_id, $subject, $score, $exam_type]);
        $success = "✅ Marks saved successfully!";
    } catch(Exception $e) {
        $error = "❌ Error: " . $e->getMessage();
    }
}

$page_title = "Enter Marks";
include 'includes/teacher_header.php';

// Get teacher's classes
$stmt = $pdo->prepare("SELECT class FROM teacher_classes WHERE teacher_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$classes = $stmt->fetchAll();
?>

<div class="container">
    <h1>✏️ Enter Exam Marks</h1>
    
    <?php if($success) echo "<div class='alert alert-success'>$success</div>"; ?>
    <?php if($error) echo "<div class='alert alert-danger'>$error</div>"; ?>
    
    <div class="form-card">
        <form method="POST">
            <div class="form-group"><label>Select Class</label>
                <select name="class" id="class_select" required>
                    <option value="">-- Select Class --</option>
                    <?php foreach ($classes as $c): ?>
                        <option value="<?php echo $c['class']; ?>"><?php echo $c['class']; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group"><label>Select Student</label>
                <select name="student_id" id="student_select" required><option value="">-- First Select Class --</option></select>
            </div>
            <div class="form-group"><label>Subject</label>
                <input type="text" name="subject" required placeholder="e.g., Mathematics, English, Science">
            </div>
            <div class="form-group"><label>Exam Type</label>
                <select name="exam_type"><option value="Term Exam">Term Exam</option><option value="Mid Term">Mid Term</option><option value="Quiz">Quiz</option><option value="Assignment">Assignment</option></select>
            </div>
            <div class="form-group"><label>Score (%)</label>
                <input type="number" name="score" step="0.01" min="0" max="100" required>
            </div>
            <button type="submit" name="save_marks" class="btn btn-primary">💾 Save Marks</button>
        </form>
    </div>
</div>

<script>
document.getElementById('class_select').addEventListener('change', function() {
    var class_name = this.value;
    if(class_name) {
        fetch('get_students.php?class=' + encodeURIComponent(class_name))
            .then(r => r.json()).then(data => {
                var select = document.getElementById('student_select');
                select.innerHTML = '<option value="">-- Select Student --</option>';
                data.forEach(s => select.innerHTML += `<option value="${s.id}">${s.full_name} (${s.student_number})</option>`);
            });
    }
});
</script>
<?php include 'includes/teacher_footer.php'; ?>