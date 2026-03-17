<?php
include "db.php";
session_start();
$q = mysqli_real_escape_string($conn, $_GET['q']);
$my_id = $_SESSION['user_id'];

// Buscamos usuarios que no seamos nosotros
$sql = "SELECT id, name, role FROM users 
        WHERE name LIKE '%$q%' AND id != $my_id 
        LIMIT 5";
$res = $conn->query($sql);
$users = [];
while($row = $res->fetch_assoc()) {
    $users[] = $row;
}
echo json_encode($users);