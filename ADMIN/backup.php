<?php
// ADMIN/backup.php
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    header('Location: ../ACCOUNTANT/login.php');
    exit();
}

$page_title = "Backup Management";
include 'includes/admin_header.php';

$error = '';
$success = '';

// Handle Backup
if (isset($_GET['backup'])) {
    $backup_dir = '../backups/';
    if (!is_dir($backup_dir)) {
        mkdir($backup_dir, 0777, true);
    }
    
    $filename = 'ssms_backup_' . date('Y-m-d_H-i-s') . '.sql';
    $filepath = $backup_dir . $filename;
    
    // Get database credentials
    $host = 'localhost';
    $dbname = 'accountant';
    $user = 'root';
    $pass = '';
    
    // Create backup using mysqldump
    $command = "mysqldump --user={$user} --host={$host} {$dbname} > \"{$filepath}\"";
    if ($pass) {
        $command = "mysqldump --user={$user} --password={$pass} --host={$host} {$dbname} > \"{$filepath}\"";
    }
    
    exec($command, $output, $return_var);
    
    if ($return_var === 0 && file_exists($filepath)) {
        $filesize = round(filesize($filepath) / 1024, 2);
        $stmt = $pdo->prepare("INSERT INTO backup_records (filename, file_size, backup_type, created_by) VALUES (?, ?, 'manual', ?)");
        $stmt->execute([$filename, $filesize . ' KB', $_SESSION['user_id']]);
        $success = "✅ Backup created successfully! File: {$filename} ({$filesize} KB)";
    } else {
        $error = "❌ Backup failed. Please check your MySQL configuration.";
    }
}

// Handle Delete Backup
if (isset($_GET['delete_backup'])) {
    $id = $_GET['delete_backup'];
    $stmt = $pdo->prepare("SELECT filename FROM backup_records WHERE id = ?");
    $stmt->execute([$id]);
    $backup = $stmt->fetch();
    
    if ($backup) {
        $filepath = '../backups/' . $backup['filename'];
        if (file_exists($filepath)) {
            unlink($filepath);
        }
        $stmt = $pdo->prepare("DELETE FROM backup_records WHERE id = ?");
        $stmt->execute([$id]);
        $success = "✅ Backup deleted successfully!";
    }
}

// Get backups
$backups = $pdo->query("SELECT b.*, u.full_name FROM backup_records b LEFT JOIN users u ON b.created_by = u.id ORDER BY b.created_at DESC")->fetchAll();
?>

<div class="container">
    <h1>💾 Backup Management</h1>
    
    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <div class="two-columns">
        <div class="form-card">
            <h3>📦 Create New Backup</h3>
            <p>Create a full database backup of your system.</p>
            <a href="?backup=1" class="btn btn-primary" onclick="return confirm('Create a new database backup?')">💾 Create Backup Now</a>
        </div>
        
        <div class="form-card">
            <h3>📋 Backup History</h3>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr><th>Date</th><th>Filename</th><th>Size</th><th>Type</th><th>Created By</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($backups as $b): ?>
                        <tr>
                            <td><?php echo date('d-m-Y H:i', strtotime($b['created_at'])); ?></small></td>
                            <td><?php echo $b['filename']; ?></small></td>
                            <td><?php echo $b['file_size']; ?></small></td>
                            <td><?php echo ucfirst($b['backup_type']); ?></small></td>
                            <td><?php echo $b['full_name'] ?? 'System'; ?></small></td>
                            <td>
                                <a href="../backups/<?php echo $b['filename']; ?>" class="btn-sm" download>📥 Download</a>
                                <a href="?delete_backup=<?php echo $b['id']; ?>" class="btn-sm" style="background:#dc3545;" onclick="return confirm('Delete this backup?')">🗑️ Delete</a>
                            </small></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/admin_footer.php'; ?>