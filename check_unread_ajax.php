<?php
include "db.php";
session_start();
$my_id = $_SESSION['user_id'];

$res = $conn->query("SELECT COUNT(*) as total FROM messages WHERE receiver_id = $my_id AND is_read = 0");
$data = $res->fetch_assoc();

echo json_encode(['unread_count' => $data['total']]);