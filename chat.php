<?php
include "db.php";
if (session_status() == PHP_SESSION_NONE) session_start();

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

$current_user_id = (int)$_SESSION['user_id'];
$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

if($order_id <= 0){
    die("Pedido no especificado.");
}

// Obtener información del pedido y los participantes
$stmt = $conn->prepare("
    SELECT o.id, p.name as product_name, o.buyer_id, prod.user_id as seller_id
    FROM orders o
    JOIN products p ON o.product_id = p.id
    JOIN products prod ON o.product_id = prod.id
    WHERE o.id = ?
");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order_info = $stmt->get_result()->fetch_assoc();

if(!$order_info) die("Pedido no encontrado.");

// Determinar quién es el receptor
// Si el que escribe es el comprador, el receptor es el vendedor, y viceversa.
$receiver_id = ($current_user_id == $order_info['buyer_id']) ? $order_info['seller_id'] : $order_info['buyer_id'];

// Procesar envío de mensaje
if(isset($_POST['send_message']) && !empty(trim($_POST['message']))){
    $msg_text = trim($_POST['message']);
    $ins = $conn->prepare("INSERT INTO messages (order_id, sender_id, receiver_id, message) VALUES (?, ?, ?, ?)");
    $ins->bind_param("iiis", $order_id, $current_user_id, $receiver_id, $msg_text);
    $ins->execute();
    header("Location: chat.php?order_id=".$order_id);
    exit;
}

// Marcar mensajes como leídos
$upd = $conn->prepare("UPDATE messages SET is_read = 1 WHERE order_id = ? AND receiver_id = ?");
$upd->bind_param("ii", $order_id, $current_user_id);
$upd->execute();

// Obtener historial de mensajes
$msg_query = $conn->prepare("
    SELECT m.*, u.name as sender_name 
    FROM messages m 
    JOIN users u ON m.sender_id = u.id 
    WHERE m.order_id = ? 
    ORDER BY m.created_at ASC
");
$msg_query->bind_param("i", $order_id);
$msg_query->execute();
$messages = $msg_query->get_result();

include "inc/header.php";
?>

<style>
    .chat-box { max-width: 600px; margin: 20px auto; background: white; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); overflow: hidden; }
    .chat-header { background: #0b2545; color: white; padding: 15px; text-align: center; }
    .chat-messages { height: 400px; overflow-y: auto; padding: 20px; display: flex; flex-direction: column; gap: 10px; background: #f9f9f9; }
    .message { max-width: 80%; padding: 10px 15px; border-radius: 15px; font-size: 0.9rem; }
    .message.sent { align-self: flex-end; background: #0b2545; color: white; border-bottom-right-radius: 2px; }
    .message.received { align-self: flex-start; background: #e2e8f0; color: #333; border-bottom-left-radius: 2px; }
    .chat-input { padding: 15px; border-top: 1px solid #eee; display: flex; gap: 10px; }
    .chat-input input { flex: 1; border: 1px solid #ddd; padding: 8px; border-radius: 5px; }



    /* =========================================
   ADAPTACIÓN DARK MODE PARA CHAT.PHP
   ========================================= */

/* Contenedor principal del chat */
[data-bs-theme="dark"] .chat-box {
    background-color: #1e1e1e !important;
    border: 1px solid #333 !important;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5) !important;
}

/* Fondo de la ventana de mensajes */
[data-bs-theme="dark"] .chat-messages {
    background-color: #121212 !important;
}

/* Mensajes recibidos (los de la otra persona) */
[data-bs-theme="dark"] .message.received {
    background-color: #2b2b2b !important;
    color: #f8f9fa !important;
}

[data-bs-theme="dark"] .message.received strong {
    color: #6ea8fe !important; /* Nombre del usuario resaltado en azul claro */
}

/* Mensajes enviados (los tuyos) - Se mantienen con un azul elegante */
[data-bs-theme="dark"] .message.sent {
    background-color: #0d6efd !important;
    color: #ffffff !important;
}

[data-bs-theme="dark"] .message.sent strong {
    color: #ffffff !important;
}

/* Barra inferior para escribir mensajes */
[data-bs-theme="dark"] .chat-input {
    background-color: #1e1e1e !important;
    border-top: 1px solid #333 !important;
}

[data-bs-theme="dark"] .chat-input input {
    background-color: #2b2b2b !important;
    border-color: #444 !important;
    color: #f8f9fa !important;
}

[data-bs-theme="dark"] .chat-input input::placeholder {
    color: #6c757d !important;
}

</style>

<div class="container mt-4">
    <div class="chat-box">
        <div class="chat-header">
            <h5 class="mb-0">Chat: <?php echo htmlspecialchars($order_info['product_name']); ?></h5>
            <small>Pedido #<?php echo $order_id; ?></small>
        </div>
        
        <div class="chat-messages" id="chatWindow">
            <?php while($m = $messages->fetch_assoc()): ?>
                <div class="message <?php echo ($m['sender_id'] == $current_user_id) ? 'sent' : 'received'; ?>">
                    <strong><?php echo htmlspecialchars($m['sender_name']); ?>:</strong><br>
                    <?php echo htmlspecialchars($m['message']); ?>
                    <div style="font-size: 0.7rem; opacity: 0.8; text-align: right;">
                        <?php echo date('H:i', strtotime($m['created_at'])); ?>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>

        <form method="POST" class="chat-input">
            <input type="text" name="message" placeholder="Escribe un mensaje..." required autocomplete="off">
            <button type="submit" name="send_message" class="btn btn-primary">Enviar</button>
        </form>
    </div>
</div>

<script>
    // Hacer que el scroll siempre baje al último mensaje
    var objDiv = document.getElementById("chatWindow");
    objDiv.scrollTop = objDiv.scrollHeight;
</script>

<?php include "inc/footer.php"; ?>