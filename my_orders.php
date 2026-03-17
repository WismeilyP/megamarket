<?php
include "db.php";
if (session_status() == PHP_SESSION_NONE) session_start();

// -------------------- Procesar POST/acciones antes de HTML --------------------
if(isset($_POST['mark_paid']) && isset($_POST['order_id'])){
    $order_id = (int)$_POST['order_id'];
    $stmt = $conn->prepare("UPDATE orders SET status='pagado' WHERE id=?");
    if($stmt){
        $stmt->bind_param("i",$order_id);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: my_orders.php");
    exit;
}

// -------------------- Validar sesión --------------------
if(!isset($_SESSION['user_id'])){
    header("Location: login.php?return=my_orders.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$username = $_SESSION['name'] ?? '';
$user_role = isset($_SESSION['role']) ? strtolower($_SESSION['role']) : 'comprador';

include "inc/header.php";

// -------------------- Obtener pedidos --------------------
$has_buyer_id = false;
$has_quantity = false;
$has_total_price = false;
$colsRes = $conn->query("SHOW COLUMNS FROM orders");
if ($colsRes) {
    while($c = $colsRes->fetch_assoc()){
        if($c['Field'] === 'buyer_id') $has_buyer_id = true;
        if($c['Field'] === 'quantity') $has_quantity = true;
        if($c['Field'] === 'total_price') $has_total_price = true;
    }
}

$res = false;
$sql_select = "SELECT o.*, p.name AS product_name, p.price AS product_price, u.business_name AS seller_business ";
$sql_from = "FROM orders o 
             LEFT JOIN products p ON o.product_id = p.id 
             LEFT JOIN users u ON p.user_id = u.id ";

if($has_buyer_id){
    $stmt = $conn->prepare($sql_select . $sql_from . " WHERE o.buyer_id = ? ORDER BY o.created_at DESC");
    if($stmt){
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $res = $stmt->get_result();
    }
} else {
    $buyer_name = $conn->real_escape_string($username);
    $res = $conn->query($sql_select . $sql_from . " WHERE o.buyer_name = '$buyer_name' ORDER BY o.created_at DESC");
}
?>

<style>
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap');

body { background: #f8f9fc; }

.my-orders-container {
    font-family: 'Poppins', sans-serif;
    padding: 40px 15px;
}
.page-title {
    text-align: left;
    font-size: 2rem;
    font-weight: 700;
    color: #0b2545;
    margin-bottom: 30px;
    border-left: 5px solid #0b2545;
    padding-left: 15px;
}
.order-card {
    background: #fff;
    border: none;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.05);
    margin-bottom: 20px;
    transition: transform 0.2s;
}
.order-card:hover { transform: translateY(-3px); }

.card-header-custom {
    padding: 15px 25px;
    background: #fff;
    border-bottom: 1px solid #edf2f7;
    border-radius: 12px 12px 0 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.card-header-custom h5 { margin: 0; font-size: 1.1rem; color: #0b2545; }

.status-badge {
    padding: 5px 15px;
    border-radius: 20px;
    font-weight: 600;
    font-size: 0.8rem;
    text-transform: uppercase;
}
.status-pendiente_pago { background: #fff3cd; color: #856404; }
.status-pagado { background: #d4edda; color: #155724; }
.status-rechazado { background: #f8d7da; color: #721c24; }

.invoice-section {
    background: #f8f9fc;
    padding: 15px 25px;
    border-top: 1px solid #edf2f7;
    border-radius: 0 0 12px 12px;
}

.btn-invoice {
    background: #0b2545;
    color: #fff;
    border: none;
    padding: 8px 18px;
    border-radius: 8px;
    font-size: 0.9rem;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
    transition: 0.3s;
}
.btn-invoice:hover { background: #1a4a83; color: #fff; box-shadow: 0 4px 8px rgba(11,37,69,0.2); }

.rejection-box {
    background: #fff5f5;
    border: 1px solid #fed7d7;
    padding: 10px 15px;
    border-radius: 8px;
    margin-top: 10px;
}
</style>

<div class="container my-orders-container">
    <h2 class="page-title">Mis Compras</h2>

    <?php if (!$res || $res->num_rows === 0): ?>
        <div class="text-center py-5">
            <i class="bi bi-bag-x text-muted" style="font-size: 4rem;"></i>
            <p class="mt-3 text-muted">Aún no has realizado ninguna compra.</p>
            <a href="index.php" class="btn btn-primary mt-2">Explorar Productos</a>
        </div>
    <?php else: ?>
        <?php while($o = $res->fetch_assoc()): ?>
            <div class="order-card shadow-sm">
                <div class="card-header-custom">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-hash text-muted"></i>
                        <h5 class="fw-bold"><?php echo htmlspecialchars($o['product_name'] ?? 'Producto eliminado'); ?></h5>
                    </div>
                    <span class="status-badge status-<?php echo strtolower($o['status']); ?>">
                        <i class="bi bi-dot"></i> <?= ucfirst($o['status']) ?>
                    </span>
                </div>

                <div class="p-4">
                    <div class="row align-items-center">
                        <div class="col-md-3 mb-3 mb-md-0 text-center text-md-start">
                            <small class="text-muted d-block">Monto Total</small>
                            <span class="fs-4 fw-bold text-dark">
                                <?php
                                if(!empty($o['total_price'])) echo '$'.number_format($o['total_price'],2);
                                else if(!empty($o['product_price'])) echo '$'.number_format($o['product_price'],2);
                                else echo '-';
                                ?>
                            </span>
                        </div>
                        <div class="col-md-3 col-6 border-start ps-4">
                            <small class="text-muted d-block">Vendedor</small>
                            <strong><?php echo htmlspecialchars($o['seller_business'] ?? '-'); ?></strong>
                        </div>
                        <div class="col-md-3 col-6 border-start ps-4">
                            <small class="text-muted d-block">Fecha de Compra</small>
                            <strong><?php echo date("d/m/Y", strtotime($o['created_at'])); ?></strong>
                        </div>
                        <div class="col-md-3 text-md-end mt-3 mt-md-0">
                            <?php if(!empty($o['payment_proof'])): ?>
                                <a target="_blank" href="uploads/payments/<?= htmlspecialchars($o['payment_proof']); ?>" class="text-decoration-none small fw-bold">
                                    <i class="bi bi-image me-1"></i> Ver Comprobante Enviado
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if(strtolower($o['status']) == 'rechazado'): ?>
                        <div class="rejection-box d-flex justify-content-between align-items-center mt-3">
                            <span class="text-danger small"><i class="bi bi-exclamation-triangle-fill me-2"></i>Pago rechazado por el vendedor.</span>
                            <a href="chat.php?order_id=<?php echo $o['id']; ?>" class="btn btn-sm btn-danger rounded-pill px-3">Hablar con Vendedor</a>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if(strtolower($o['status']) == 'pagado'): ?>
                    <div class="invoice-section d-flex justify-content-between align-items-center">
                        <span class="text-muted small">
                            <i class="bi bi-check-circle-fill text-success me-1"></i> Tu pedido ha sido procesado correctamente.
                        </span>
                        <?php if(!empty($o['invoice_pdf'])): ?>
                            <a href="uploads/invoices/<?php echo $o['invoice_pdf']; ?>" target="_blank" class="btn-invoice">
                                <i class="bi bi-file-earmark-pdf"></i> Descargar Factura
                            </a>
                        <?php else: ?>
                            <span class="badge bg-light text-muted border px-3 py-2">Factura pendiente</span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endwhile; ?>
    <?php endif; ?>
</div>

<?php include "inc/footer.php"; ?>