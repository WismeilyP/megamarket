<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$product_id = (int) $_POST['product_id'];
$rating = (int) $_POST['rating'];
$comment = trim($_POST['comment']);

if ($rating < 1 || $rating > 5 || empty($comment)) {
    header("Location: ../product.php?id=".$product_id);
    exit;
}

$stmt = $conn->prepare("
    INSERT INTO product_reviews (product_id, user_id, rating, comment)
    VALUES (?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE
        rating = VALUES(rating),
        comment = VALUES(comment)
");
$stmt->bind_param("iiis", $product_id, $user_id, $rating, $comment);
$stmt->execute();

header("Location: ../product.php?id=".$product_id);
exit;
