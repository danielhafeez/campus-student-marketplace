<?php
require_once 'config/db.php';

if (!isLoggedIn() || !isset($_GET['id'])) {
    header("Location: login.php");
    exit();
}

$id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("UPDATE products SET status = 'sold' WHERE id = ? AND user_id = ?");
$stmt->execute([$id, $user_id]);

header("Location: dashboard.php?msg=marked_sold");
exit();
?>
