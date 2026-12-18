<?php
require_once 'config/db.php';

if (!isLoggedIn() || !isset($_GET['id'])) {
    header("Location: login.php");
    exit();
}

$id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];

// Verify ownership
$stmt = $pdo->prepare("SELECT image_path FROM products WHERE id = ? AND user_id = ?");
$stmt->execute([$id, $user_id]);
$product = $stmt->fetch();

if ($product) {
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $user_id]);
    deleteStoredImage($product['image_path']);
}

header("Location: dashboard.php?msg=deleted");
exit();
?>
