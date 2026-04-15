<?php
// PARENTS/gallery.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$host = 'localhost'; $dbname = 'accountant'; $username = 'root'; $password = '';
try { $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password); } catch(PDOException $e) { die("Database Error: " . $e->getMessage()); }

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'parent') { header('Location: ../ACCOUNTANT/login.php'); exit(); }

$stmt = $pdo->query("SELECT * FROM gallery WHERE is_public = 1 ORDER BY created_at DESC");
$images = $stmt->fetchAll();

$page_title = "School Gallery";
include 'includes/parent_header.php';
?>

<div class="container">
    <h1>🖼️ School Gallery</h1>
    
    <?php if (empty($images)): ?>
        <div class="form-card" style="text-align:center;"><i class="fas fa-images" style="font-size:4rem;color:#ccc;"></i><p>No gallery images available yet.</p></div>
    <?php else: ?>
        <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(250px,1fr)); gap:1.5rem;">
            <?php foreach ($images as $img): ?>
            <div class="form-card" style="padding:0; overflow:hidden;">
                <img src="../uploads/gallery/<?php echo $img['filename']; ?>" style="width:100%; height:200px; object-fit:cover;">
                <div style="padding:1rem;">
                    <h4><?php echo htmlspecialchars($img['title']); ?></h4>
                    <p><?php echo htmlspecialchars($img['description']); ?></p>
                    <small><?php echo date('d-m-Y', strtotime($img['created_at'])); ?></small><br>
                    <a href="../uploads/gallery/<?php echo $img['filename']; ?>" class="btn-sm" download>📥 Download</a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?php include 'includes/parent_footer.php'; ?>