<?php
include "db.php";
session_start();

// 1. Validar que el usuario esté logueado
if (!isset($_SESSION['user_id'])) {
    die("Error: Usuario no autenticado");
}

$sender_id = $_SESSION['user_id'];

// 2. Recibir datos del formulario (FormData)
$message = isset($_POST['message']) ? trim($_POST['message']) : '';
$receiver_id = isset($_POST['receiver_id']) ? (int)$_POST['receiver_id'] : 0;

/* Lógica de respaldo: 
   Solo si el receiver_id es 0 (no se seleccionó a nadie), 
   podemos enviarlo al admin (ID 1), pero el widget 
   ahora debería enviar siempre el ID correcto.
*/
if ($receiver_id === 0) {
    $receiver_id = 1; 
}

// 3. Validación de contenido
if (!empty($message) && $receiver_id > 0) {
    
    // Usar Sentencias Preparadas
    // Agregamos 'is_read' con valor 0 (no leído) por defecto
    $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message, is_read) VALUES (?, ?, ?, 0)");
    $stmt->bind_param("iis", $sender_id, $receiver_id, $message);
    
    if ($stmt->execute()) {
        echo "Mensaje enviado correctamente";
    } else {
        // En producción, es mejor no mostrar $conn->error, pero para desarrollo es útil
        echo "Error al insertar en la base de datos";
    }
    
    $stmt->close();
} else {
    echo "Error: El mensaje no puede estar vacío.";
}
?>