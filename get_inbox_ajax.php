<?php
include "db.php";
session_start();
$my_id = $_SESSION['user_id'];

// Selecciona los usuarios que han enviado mensajes al usuario actual
$sql = "SELECT u.id, u.name, MAX(m.created_at) as ultima_vez,
        (SELECT COUNT(*) FROM messages WHERE sender_id = u.id AND receiver_id = $my_id AND is_read = 0) as sin_leer
        FROM messages m 
        JOIN users u ON m.sender_id = u.id 
        WHERE m.receiver_id = $my_id 
        GROUP BY u.id 
        ORDER BY ultima_vez DESC";

$res = $conn->query($sql);

if($res->num_rows == 0) {
    echo '<div class="p-3 text-center text-muted" style="font-size:11px;">No hay mensajes recibidos aún.</div>';
} else {
    while($row = $res->fetch_assoc()) {
        $badge = ($row['sin_leer'] > 0) ? '<span class="badge-msg">'.$row['sin_leer'].'</span>' : '';
        echo '<div class="inbox-item" onclick="selectUser('.$row['id'].', \''.addslashes($row['name']).'\')">
                <span><strong>'.htmlspecialchars($row['name']).'</strong></span>
                '.$badge.'
              </div>';
    }
}
?>