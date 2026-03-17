<?php
include "db.php";
if (session_status() == PHP_SESSION_NONE) session_start();
include "inc/header.php";

$status = $_GET['status'] ?? 'error';
?>

<style>
    .status-container {
        min-height: 70vh;
        display: flex;
        align-items: center;
        justify-content: center;
        font-family: 'Poppins', sans-serif;
    }
    .status-card {
        max-width: 500px;
        width: 100%;
        background: #fff;
        border-radius: 20px;
        padding: 40px;
        box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        text-align: center;
    }
    .status-icon {
        font-size: 4rem;
        margin-bottom: 20px;
    }
    .icon-success { color: #2ecc71; }
    .icon-error { color: #e74c3c; }
    
    .status-title { font-weight: 700; color: #0b2545; margin-bottom: 15px; }
    .status-text { color: #64748b; line-height: 1.6; margin-bottom: 30px; }
    
    .btn-action {
        display: inline-block;
        padding: 12px 25px;
        border-radius: 10px;
        font-weight: 600;
        text-decoration: none;
        transition: 0.3s;
    }
    .btn-success-page { background: #0b2545; color: #fff; }
    .btn-success-page:hover { background: #163a63; color: #fff; }
    
    .btn-error-page { background: #f1f5fb; color: #0b2545; }
</style>

<div class="container status-container">
    <div class="status-card">
        <?php if($status === 'success'): ?>
            <div class="status-icon icon-success">✅</div>
            <h2 class="status-title">¡Pedido Recibido!</h2>
            <p class="status-text">
                Tu comprobante ha sido enviado correctamente. El vendedor revisará el pago y confirmará tu pedido pronto. Puedes ver el avance en tu panel.
            </p>
            <a href="my_orders.php" class="btn-action btn-success-page">Ver mis pedidos</a>
            
        <?php else: ?>
            <div class="status-icon icon-error">❌</div>
            <h2 class="status-title">Algo salió mal</h2>
            <p class="status-text">
                No pudimos procesar tu orden en este momento. Por favor, verifica tu conexión o intenta subir el comprobante nuevamente.
            </p>
            <a href="checkout.php" class="btn-action btn-error-page">Reintentar compra</a>
        <?php endif; ?>
        
        <div class="mt-3">
            <a href="index.php" style="color: #94a3b8; font-size: 0.9rem; text-decoration: none;">Volver a la tienda</a>
        </div>
    </div>
</div>

<?php include "inc/footer.php"; ?>