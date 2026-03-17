<?php
include "db.php";
session_start();
if(!isset($_SESSION['user_id']) || !isset($_GET['with_user'])) exit;

$me = $_SESSION['user_id'];
$other = (int)$_GET['with_user'];

// Marcar como leídos los mensajes que recibo de esta persona
$conn->query("UPDATE messages SET is_read = 1 WHERE sender_id = $other AND receiver_id = $me");

$sql = "SELECT sender_id, message FROM messages 
        WHERE (sender_id = $me AND receiver_id = $other) 
        OR (sender_id = $other AND receiver_id = $me) 
        ORDER BY created_at ASC";

$res = $conn->query($sql);

if($res->num_rows == 0) {
    echo '<div class="text-center text-muted"><small>No hay mensajes en esta conversación.</small></div>';
} else {
    while($row = $res->fetch_assoc()) {
        $align = ($row['sender_id'] == $me) ? 'mine' : 'other';
        echo '<div class="chat-bubble '.$align.'">'.htmlspecialchars($row['message']).'</div>';
    }
}
?>