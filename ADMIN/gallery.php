<?php
// ADMIN/gallery.php
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    header('Location: ../ACCOUNTANT/login.php');
    exit();
}

$page_title = "Gallery Management";
include 'includes/admin_header.php';

$error = '';
$success = '';

// Create uploads directory if not exists
$upload_dir = '../ACCOUNTANT/uploads/gallery/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Handle Upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['image'])) {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $is_public = isset($_POST['is_public']) ? 1 : 0;
    $file = $_FILES['image'];
    
    if ($file['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $filename = time() . '_' . uniqid() . '.' . $ext;
            $filepath = $upload_dir . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                $stmt = $pdo->prepare("INSERT INTO gallery (title, description, filename, original_filename, file_size, mime_type, is_public, uploaded_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$title, $description, $filename, $file['name'], $file['size'], $file['type'], $is_public, $_SESSION['user_id']]);
                $success = "✅ Image uploaded successfully!";
            } else {
                $error = "❌ Failed to upload image.";
            }
        } else {
            $error = "❌ Invalid file type. Allowed: JPG, PNG, GIF, WEBP";
        }
    } else {
        $error = "❌ File upload error.";
    }
}

// Handle Delete
if (isset($_GET['delete_id'])) {
    $id = $_GET['delete_id'];
    $stmt = $pdo->prepare("SELECT filename FROM gallery WHERE id = ?");
    $stmt->execute([$id]);
    $image = $stmt->fetch();
    
    if ($image) {
        $filepath = $upload_dir . $image['filename'];
        if (file_exists($filepath)) {
            unlink($filepath);
        }
        $stmt = $pdo->prepare("DELETE FROM gallery WHERE id = ?");
        $stmt->execute([$id]);
        $success = "✅ Image deleted successfully!";
    }
}

// Get all images
$images = $pdo->query("SELECT g.*, u.full_name FROM gallery g LEFT JOIN users u ON g.uploaded_by = u.id ORDER BY g.created_at DESC")->fetchAll();
?>

<div class="container">
    <h1>🖼️ Gallery Management</h1>
    
    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <div class="two-columns">
        <!-- Upload Form -->
        <div class="form-card">
            <h3>📤 Upload New Image</h3>
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Image Title</label>
                    <input type="text" name="title" required>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="2"></textarea>
                </div>
                <div class="form-group">
                    <label>Select Image</label>
                    <input type="file" name="image" accept="image/*" required>
                </div>
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="is_public" value="1" checked>
                        Make Public (Visible to Parents)
                    </label>
                </div>
                <button type="submit" class="btn btn-primary">📤 Upload Image</button>
            </form>
        </div>
        
        <!-- Gallery Preview -->
        <div class="form-card">
            <h3>📷 Gallery (<?php echo count($images); ?> images)</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 1rem;">
                <?php foreach ($images as $img): ?>
                <div style="border: 1px solid #ddd; border-radius: 8px; overflow: hidden;">
                    <img src="../ACCOUNTANT/uploads/gallery/<?php echo $img['filename']; ?>" style="width: 100%; height: 120px; object-fit: cover;">
                    <div style="padding: 0.5rem;">
                        <small><strong><?php echo htmlspecialchars($img['title']); ?></strong></small><br>
                        <small style="color:#666;"><?php echo date('d-m-Y', strtotime($img['created_at'])); ?></small><br>
                        <a href="?delete_id=<?php echo $img['id']; ?>" class="btn-sm" style="background:#dc3545;" onclick="return confirm('Delete this image?')">🗑️ Delete</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/admin_footer.php'; ?>