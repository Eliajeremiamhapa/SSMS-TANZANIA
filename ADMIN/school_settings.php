<?php
// ADMIN/school_settings.php
require_once '../config/database.php';

// Only super_admin can access
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    header('Location: ../ACCOUNTANT/login.php');
    exit();
}

$page_title = "School Settings";
include 'includes/admin_header.php';

$error = '';
$success = '';

// Get current settings
$stmt = $pdo->query("SELECT * FROM school_settings LIMIT 1");
$settings = $stmt->fetch();

if (!$settings) {
    // Insert default settings
    $pdo->query("INSERT INTO school_settings (school_name) VALUES ('SSMS Tanzania')");
    $stmt = $pdo->query("SELECT * FROM school_settings LIMIT 1");
    $settings = $stmt->fetch();
}

// Handle update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $school_name = $_POST['school_name'];
    $school_address = $_POST['school_address'];
    $school_phone = $_POST['school_phone'];
    $school_email = $_POST['school_email'];
    $school_website = $_POST['school_website'];
    $tin_number = $_POST['tin_number'];
    $registration_number = $_POST['registration_number'];
    $motto = $_POST['motto'];
    $academic_year = $_POST['academic_year'];
    $current_term = $_POST['current_term'];
    $term_start_date = $_POST['term_start_date'];
    $term_end_date = $_POST['term_end_date'];
    $currency = $_POST['currency'];
    
    $stmt = $pdo->prepare("
        UPDATE school_settings SET 
            school_name = ?, school_address = ?, school_phone = ?, 
            school_email = ?, school_website = ?, tin_number = ?,
            registration_number = ?, motto = ?, academic_year = ?,
            current_term = ?, term_start_date = ?, term_end_date = ?,
            currency = ?
        WHERE id = 1
    ");
    $stmt->execute([
        $school_name, $school_address, $school_phone, $school_email, 
        $school_website, $tin_number, $registration_number, $motto,
        $academic_year, $current_term, $term_start_date, $term_end_date, $currency
    ]);
    
    $success = "✅ School settings updated successfully!";
    
    // Refresh settings
    $stmt = $pdo->query("SELECT * FROM school_settings LIMIT 1");
    $settings = $stmt->fetch();
}
?>

<div class="container">
    <h1>🏫 School Settings</h1>
    
    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <div class="form-card">
        <form method="POST">
            <div class="two-columns">
                <div class="form-group">
                    <label>School Name</label>
                    <input type="text" name="school_name" value="<?php echo htmlspecialchars($settings['school_name']); ?>" class="form-control">
                </div>
                <div class="form-group">
                    <label>School Phone</label>
                    <input type="text" name="school_phone" value="<?php echo htmlspecialchars($settings['school_phone'] ?? ''); ?>" class="form-control">
                </div>
                <div class="form-group">
                    <label>School Email</label>
                    <input type="email" name="school_email" value="<?php echo htmlspecialchars($settings['school_email'] ?? ''); ?>" class="form-control">
                </div>
                <div class="form-group">
                    <label>School Website</label>
                    <input type="text" name="school_website" value="<?php echo htmlspecialchars($settings['school_website'] ?? ''); ?>" class="form-control">
                </div>
                <div class="form-group">
                    <label>TIN Number</label>
                    <input type="text" name="tin_number" value="<?php echo htmlspecialchars($settings['tin_number'] ?? ''); ?>" class="form-control">
                </div>
                <div class="form-group">
                    <label>Registration Number</label>
                    <input type="text" name="registration_number" value="<?php echo htmlspecialchars($settings['registration_number'] ?? ''); ?>" class="form-control">
                </div>
                <div class="form-group">
                    <label>Motto / Slogan</label>
                    <input type="text" name="motto" value="<?php echo htmlspecialchars($settings['motto'] ?? ''); ?>" class="form-control">
                </div>
                <div class="form-group">
                    <label>Academic Year</label>
                    <input type="text" name="academic_year" value="<?php echo htmlspecialchars($settings['academic_year'] ?? '2025'); ?>" class="form-control">
                </div>
                <div class="form-group">
                    <label>Current Term</label>
                    <select name="current_term" class="form-control">
                        <option value="Term 1" <?php echo ($settings['current_term'] ?? '') == 'Term 1' ? 'selected' : ''; ?>>Term 1</option>
                        <option value="Term 2" <?php echo ($settings['current_term'] ?? '') == 'Term 2' ? 'selected' : ''; ?>>Term 2</option>
                        <option value="Term 3" <?php echo ($settings['current_term'] ?? '') == 'Term 3' ? 'selected' : ''; ?>>Term 3</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Term Start Date</label>
                    <input type="date" name="term_start_date" value="<?php echo $settings['term_start_date'] ?? ''; ?>" class="form-control">
                </div>
                <div class="form-group">
                    <label>Term End Date</label>
                    <input type="date" name="term_end_date" value="<?php echo $settings['term_end_date'] ?? ''; ?>" class="form-control">
                </div>
                <div class="form-group">
                    <label>Currency</label>
                    <select name="currency" class="form-control">
                        <option value="TZS" <?php echo ($settings['currency'] ?? '') == 'TZS' ? 'selected' : ''; ?>>Tanzania Shilling (TZS)</option>
                        <option value="USD" <?php echo ($settings['currency'] ?? '') == 'USD' ? 'selected' : ''; ?>>US Dollar (USD)</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>School Address</label>
                <textarea name="school_address" class="form-control" rows="3"><?php echo htmlspecialchars($settings['school_address'] ?? ''); ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary">💾 Save Settings</button>
        </form>
    </div>
</div>

<?php include 'includes/admin_footer.php'; ?>