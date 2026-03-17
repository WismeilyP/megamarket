<?php
include "db.php";
if(session_status() == PHP_SESSION_NONE) session_start();

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

$user_id   = (int)$_SESSION['user_id'];
$product_id = (int)($_POST['product_id'] ?? 0);
$rating    = (int)($_POST['rating'] ?? 0);
$comment   = trim($_POST['comment'] ?? '');

if($product_id <= 0 || $rating < 1 || $rating > 5){
    header("Location: product_view.php?id=".$product_id);
    exit;
}

// evitar doble review
$chk = $conn->prepare("SELECT id FROM product_reviews WHERE user_id=? AND product_id=?");
$chk->bind_param("ii", $user_id, $product_id);
$chk->execute();
$chk->store_result();

if($chk->num_rows > 0){
    header("Location: product_view.php?id=".$product_id."&review=exists");
    exit;
}
$chk->close();

$stmt = $conn->prepare("
  INSERT INTO product_reviews (product_id, user_id, rating, comment, created_at)
  VALUES (?, ?, ?, ?, NOW())
");
$stmt->bind_param("iiis", $product_id, $user_id, $rating, $comment);
$stmt->execute();

header("Location: product_view.php?id=".$product_id."&review=ok");
exit;
