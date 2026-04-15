<?php
session_start();
session_destroy();
header('Location: login_fixed.php');  // ← Badilisha kuwa login_fixed.php
exit();
?>