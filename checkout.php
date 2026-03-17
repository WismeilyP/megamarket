<?php
include "db.php";
if (session_status() == PHP_SESSION_NONE) session_start();

// Verificar usuario logueado
if(!isset($_SESSION['user_id'])){
    header("Location: login.php?return=checkout.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$cart = $_SESSION['cart'] ?? [];

if(empty($cart)){
    include "inc/header.php";
    echo "<div class='container py-5 text-center'><div class='card shadow-sm p-5'><i class='bi bi-cart-x fs-1 text-muted mb-3'></i><h3>Tu carrito está vacío</h3><p>Parece que aún no has añadido nada.</p><a href='index.php' class='btn btn-primary rounded-pill px-4'>Ir a la tienda</a></div></div>";
    include "inc/footer.php";
    exit;
}

// Preparar resumen de items
$items = [];
$total = 0;
$cart_ids = array_keys($cart);
$ids = implode(',', array_map('intval', $cart_ids));
if($ids){
    $res = $conn->query("SELECT * FROM products WHERE id IN ($ids)");
    while($p = $res->fetch_assoc()){
        $pid = (int)$p['id'];
        $qty = $cart[$pid] ?? 0;
        $sub = ((float)$p['price']) * $qty;
        $items[] = ['product'=>$p, 'qty'=>$qty, 'subtotal'=>$sub];
        $total += $sub;
    }
}

// Manejo POST: subida comprobante y registro órdenes
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    if(!isset($_FILES['proof']) || $_FILES['proof']['error'] === UPLOAD_ERR_NO_FILE){
        $_SESSION['flash_error'] = "Debes adjuntar una imagen o PDF como comprobante de pago.";
        header("Location: checkout.php");
        exit;
    }

    $uploadDir = __DIR__ . '/uploads/payments/';
    if(!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    $f = $_FILES['proof'];
    $allowed = ['image/jpeg','image/png','image/webp','application/pdf'];
    if(!in_array($f['type'], $allowed)){
        $_SESSION['flash_error'] = "Formato no permitido. Usa JPG, PNG, WEBP o PDF.";
        header("Location: checkout.php");
        exit;
    }

    $ext = pathinfo($f['name'], PATHINFO_EXTENSION);
    $fileName = time().'_'.bin2hex(random_bytes(4)).'.'.$ext;
    $target = $uploadDir . $fileName;
    if(!move_uploaded_file($f['tmp_name'], $target)){
        $_SESSION['flash_error'] = "Error al subir el comprobante.";
        header("Location: checkout.php");
        exit;
    }

    $successInsert = false;
    foreach($items as $it){
        $p = $it['product'];
        $qty = (int)$it['qty'];
        $lineTotal = number_format(((float)$p['price']) * $qty, 2, '.', '');
        $stmt = $conn->prepare("INSERT INTO orders (product_id, buyer_id, quantity, total_price, payment_proof, status, created_at) VALUES (?, ?, ?, ?, ?, 'pendiente_pago', NOW())");
        if($stmt){
            $stmt->bind_param("iiids", $p['id'], $user_id, $qty, $lineTotal, $fileName);
            if($stmt->execute()) $successInsert = true;
            $stmt->close();
        }
    }

    if($successInsert){
        unset($_SESSION['cart']);
        header("Location: order_status.php?status=success");
        exit;
    } else {
        header("Location: order_status.php?status=error");
        exit;
    }
}
include "inc/header.php";
?>

<style>
    :root {
        --dark-blue: #0b2545;
        --accent-blue: #1B6392;
    }
    .checkout-container { font-family: 'Inter', sans-serif; background: #f8fafc; padding: 40px 0; }
    .checkout-title { font-weight: 800; color: var(--dark-blue); margin-bottom: 30px; }
    
    .card-checkout { border: none; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.04); background: #fff; overflow: hidden; margin-bottom: 25px; }
    .card-header-custom { background: #fff; border-bottom: 1px solid #edf2f7; padding: 20px 30px; }
    .card-header-custom h5 { margin: 0; font-weight: 700; color: var(--dark-blue); }

    .product-thumb { width: 70px; height: 70px; object-fit: cover; border-radius: 12px; }
    .table thead th { background: #f8fafc; border: none; text-transform: uppercase; font-size: 0.75rem; letter-spacing: 1px; color: #64748b; padding: 15px; }
    .table td { vertical-align: middle; padding: 15px; border-color: #f1f5f9; }

    .total-card { background: var(--dark-blue); color: #fff; border-radius: 20px; padding: 30px; position: sticky; top: 100px; }
    .total-card h4 { font-weight: 800; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 15px; }
    
    /* File Upload Styling */
    .file-drop-area {
        position: relative;
        display: flex;
        align-items: center;
        flex-direction: column;
        padding: 40px;
        border: 2px dashed #cbd5e1;
        border-radius: 15px;
        background: #fcfdfe;
        transition: 0.3s;
        cursor: pointer;
    }
    .file-drop-area:hover { border-color: var(--accent-blue); background: #f0f7ff; }
    .file-drop-area i { font-size: 3rem; color: var(--accent-blue); margin-bottom: 15px; }
    
    #preview-container { display: none; margin-top: 20px; width: 100%; text-align: center; }
    #image-preview { max-width: 100%; max-height: 250px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
    .pdf-preview { padding: 15px; background: #fff1f1; border-radius: 10px; color: #c0392b; font-weight: 600; }

    .btn-submit { background: #1B6392; color: #fff; border: none; padding: 16px; border-radius: 12px; font-weight: 700; width: 100%; transition: 0.3s; margin-top: 20px; }
    .btn-submit:hover { background: var(--dark-blue); transform: translateY(-2px); box-shadow: 0 10px 20px rgba(11, 37, 69, 0.2); }
</style>

<div class="checkout-container">
    <div class="container">
        <h2 class="checkout-title"><i class="bi bi-shield-check me-2"></i>Finalizar Compra</h2>

        <?php if(!empty($_SESSION['flash_error'])): ?>
            <div class='alert alert-danger rounded-4 shadow-sm mb-4 border-0'><i class='bi bi-exclamation-triangle-fill me-2'></i><?php echo $_SESSION['flash_error']; unset($_SESSION['flash_error']); ?></div>
        <?php endif; ?>

        <div class="row">
            <div class="col-lg-8">
                <div class="card-checkout">
                    <div class="card-header-custom">
                        <h5>Resumen de Productos</h5>
                    </div>
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead>
                                <tr>
                                    <th>Imagen</th>
                                    <th>Producto</th>
                                    <th class="text-center">Cant.</th>
                                    <th class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($items as $it): $p=$it['product']; ?>
                                    <tr>
                                        <td>
                                            <img src="<?php echo !empty($p['image']) ? 'uploads/'.$p['image'] : 'https://via.placeholder.com/70'; ?>" class="product-thumb">
                                        </td>
                                        <td>
                                            <span class="d-block fw-bold text-dark"><?php echo htmlspecialchars($p['name']); ?></span>
                                            <small class="text-muted">$<?php echo number_format($p['price'], 2); ?> c/u</small>
                                        </td>
                                        <td class="text-center fw-bold">x<?php echo $it['qty']; ?></td>
                                        <td class="text-end fw-bold text-dark">$<?php echo number_format($it['subtotal'], 2); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card-checkout p-4">
                    <div class="card-header-custom bg-transparent px-0 pt-0 mb-4">
                        <h5>Comprobante de Pago</h5>
                    </div>
                    
                    <form method="POST" enctype="multipart/form-data" id="checkoutForm">
                        <div class="file-drop-area" id="dropArea">
                            <i class="bi bi-cloud-arrow-up"></i>
                            <span class="fw-bold">Arrastra tu comprobante o haz clic aquí</span>
                            <span class="text-muted small">Formatos aceptados: JPG, PNG, WEBP, PDF</span>
                            <input type="file" name="proof" id="proofInput" class="position-absolute opacity-0 w-100 h-100 cursor-pointer" accept="image/*,.pdf" required>
                        </div>

                        <div id="preview-container">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <small class="fw-bold text-primary">Vista previa del archivo:</small>
                                <button type="button" class="btn btn-sm text-danger" onclick="removeFile()"><i class="bi bi-trash me-1"></i>Quitar</button>
                            </div>
                            <img id="image-preview" src="#" alt="Vista previa">
                            <div id="pdf-preview" class="pdf-preview">
                                <i class="bi bi-file-earmark-pdf fs-3 d-block"></i>
                                Documento PDF Cargado
                            </div>
                        </div>

                        <button type="submit" class="btn-submit">
                            <i class="bi bi-lock-fill me-2"></i>Confirmar Pago y Finalizar
                        </button>
                    </form>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="total-card shadow-lg">
                    <h4 class="mb-4">Resumen</h4>
                    <div class="d-flex justify-content-between mb-3">
                        <span class="opacity-75">Subtotal</span>
                        <span>$<?php echo number_format($total, 2); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-3">
                        <span class="opacity-75">Envío</span>
                        <span class="badge bg-success">Gratis</span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between align-items-center mt-4">
                        <span class="fs-5">Total a pagar</span>
                        <span class="fs-2 fw-bold text-warning">$<?php echo number_format($total, 2); ?></span>
                    </div>
                    <div class="mt-4 pt-3 border-top border-secondary opacity-50 small">
                        <i class="bi bi-info-circle me-1"></i> Tu pedido será procesado una vez verificado el comprobante.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const proofInput = document.getElementById('proofInput');
const previewContainer = document.getElementById('preview-container');
const imagePreview = document.getElementById('image-preview');
const pdfPreview = document.getElementById('pdf-preview');
const dropArea = document.getElementById('dropArea');

proofInput.addEventListener('change', function() {
    const file = this.files[0];
    if (file) {
        const reader = new FileReader();
        
        // Mostrar contenedor de vista previa
        previewContainer.style.display = 'block';
        dropArea.style.display = 'none';

        if (file.type.startsWith('image/')) {
            imagePreview.style.display = 'inline-block';
            pdfPreview.style.display = 'none';
            
            reader.onload = function(e) {
                imagePreview.src = e.target.result;
            }
            reader.readAsDataURL(file);
        } else if (file.type === 'application/pdf') {
            imagePreview.style.display = 'none';
            pdfPreview.style.display = 'block';
        }
    }
});

function removeFile() {
    proofInput.value = '';
    previewContainer.style.display = 'none';
    dropArea.style.display = 'flex';
}
</script>

<?php include "inc/footer.php"; ?>