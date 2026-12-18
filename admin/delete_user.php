<?php
require_once '../config/db.php';

if (!isAdmin()) {
    header("Location: login.php");
    exit();
}

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    // First, delete all images associated with this user's products
    $stmt = $pdo->prepare("SELECT image_path FROM products WHERE user_id = ?");
    $stmt->execute([$id]);
    $products = $stmt->fetchAll();
    
    // Delete user (ON DELETE CASCADE removes their products)
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$id]);

    foreach ($products as $p) {
        deleteStoredImage($p['image_path']);
    }
}

header("Location: users.php?msg=deleted");
exit();
?>
