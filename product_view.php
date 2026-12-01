<?php
include "db.php";
include "inc/header.php";

if(session_status() == PHP_SESSION_NONE) session_start();

// id seguro
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if($id <= 0){
    echo "<div class='container py-5'><div class='alert alert-danger shadow-sm'>Producto no encontrado.</div></div>";
    include "inc/footer.php";
    exit;
}

// Obtener producto + vendedor + categoría
$stmt = $conn->prepare("
    SELECT p.*, u.id AS seller_id, u.name AS seller_name, u.business_name, u.email AS seller_email,
            c.id AS category_id, c.name AS category_name
    FROM products p
    JOIN users u ON p.user_id = u.id
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();
if($res->num_rows === 0){
    echo "<div class='container py-5'><div class='alert alert-danger shadow-sm'>Producto no encontrado.</div></div>";
    include "inc/footer.php";
    exit;
}
$product = $res->fetch_assoc();
$stmt->close();

// --- NUEVA LÓGICA: VERIFICAR COMPRA Y RESEÑA EXISTENTE ---
$has_purchased = false;
$already_reviewed = false;

if(isset($_SESSION['user_id'])) {
    $user_id = (int)$_SESSION['user_id'];
    
    // Verificar si compró
    $check_purchase = $conn->prepare("SELECT id FROM orders WHERE buyer_id = ? AND product_id = ? LIMIT 1");
    $check_purchase->bind_param("ii", $user_id, $id);
    $check_purchase->execute();
    if($check_purchase->get_result()->num_rows > 0) {
        $has_purchased = true;
    }
    $check_purchase->close();

    // Verificar si ya dejó una reseña (asumiendo que tu tabla se llama 'product_reviews')
    $check_review = $conn->prepare("SELECT id FROM product_reviews WHERE user_id = ? AND product_id = ? LIMIT 1");
    $check_review->bind_param("ii", $user_id, $id);
    $check_review->execute();
    if($check_review->get_result()->num_rows > 0) {
        $already_reviewed = true;
    }
    $check_review->close();
}
// ---------------------------------------------------------------
// ---------------------------------------------------------------

// Obtener imágenes adicionales de la galería
$gallery_imgs = [];
$g_stmt = $conn->prepare("SELECT image_path FROM product_images WHERE product_id = ?");
$g_stmt->bind_param("i", $id);
$g_stmt->execute();
$g_res = $g_stmt->get_result();
while($row = $g_res->fetch_assoc()){
    $gallery_imgs[] = $row['image_path'];
}
$g_stmt->close();

// Imagen principal
$imgPath = (!empty($product['image']) && file_exists(__DIR__.'/uploads/'.$product['image'])) ? 'uploads/'.$product['image'] : 'https://via.placeholder.com/1000x600?text=Sin+imagen';

// Placeholder para avatar del vendedor
$sellerAvatar = 'https://ui-avatars.com/api/?name='.urlencode($product['business_name'] ?: $product['seller_name']).'&background=1B6392&color=fff';

$available = isset($product['stock']) ? (int)$product['stock'] : 0;
$is_owner = isset($_SESSION['user_id']) && (int)$_SESSION['user_id'] === (int)$product['user_id'];
$agotado = $available <= 0;
$precio = number_format((float)$product['price'], 2);
?>

<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap');

body {
    background: #f8fafc !important;
    font-family: 'Inter', sans-serif;
}

.product-view { padding: 40px 0; }

/* Tarjeta Principal */
.product-card { 
    background: #fff; 
    border-radius: 20px; 
    border: 1px solid rgba(0,0,0,0.05);
    box-shadow: 0 15px 35px rgba(0,0,0,0.03); 
    overflow: hidden; 
}

/* Galería */
.gallery { display: flex; gap: 20px; }
.main-image-container { 
    background: #fff;
    border-radius: 15px; 
    overflow: hidden; 
    border: 1px solid #edf2f7;
    transition: transform 0.3s ease;
}
.main-image-container:hover { transform: scale(1.01); }

.thumb-list { display: flex; flex-direction: column; gap: 12px; min-width: 80px; }
.thumb-list img { 
    width: 80px; height: 80px; 
    object-fit: cover; 
    border-radius: 12px; 
    cursor: pointer; 
    border: 2px solid #edf2f7;
    transition: all 0.2s ease;
}
.thumb-list img:hover { border-color: #1B6392; }
.thumb-list img.active { border-color: #1B6392; box-shadow: 0 0 0 3px rgba(27, 99, 146, 0.1); }

/* Información */
.info-panel { padding: 10px; }
.category-label { 
    color: #1B6392; 
    text-transform: uppercase; 
    font-weight: 700; 
    font-size: 0.75rem; 
    letter-spacing: 1px; 
    display: block;
    margin-bottom: 8px;
}
.product-title { 
    font-size: 2.2rem; 
    font-weight: 700; 
    color: #1e293b; 
    line-height: 1.2;
    margin-bottom: 15px; 
}
.product-price { 
    font-size: 2.5rem; 
    color: #f68f34; 
    font-weight: 700; 
    margin-bottom: 5px;
}

/* Vendedor Box */
.seller-card {
    background: #f1f5f9;
    border-radius: 15px;
    padding: 20px;
    border: none;
    margin-top: 25px;
}
.seller-avatar { 
    width: 55px; height: 55px; 
    border-radius: 12px; 
    object-fit: cover; 
}

/* Botones */
.btn-cart { 
    background-color: #1B6392; 
    border: none;
    color: white;
    padding: 16px; 
    border-radius: 12px; 
    font-weight: 600; 
    transition: all 0.3s ease;
}
.btn-cart:hover { background-color: #154d72; transform: translateY(-2px); color: white; }

.btn-buy-now { 
    background-color: #f68f34; 
    border: none;
    color: white;
    padding: 16px; 
    border-radius: 12px; 
    font-weight: 600;
    transition: all 0.3s ease;
}
.btn-buy-now:hover { background-color: #e57d22; transform: translateY(-2px); color: white; }

/* Tabs */
.nav-tabs { border-bottom: 2px solid #edf2f7; gap: 20px; }
.nav-tabs .nav-link { 
    border: none; 
    color: #64748b; 
    font-weight: 600; 
    padding: 12px 5px;
    position: relative;
}
.nav-tabs .nav-link.active { 
    color: #1B6392; 
    background: transparent; 
}
.nav-tabs .nav-link.active::after {
    content: '';
    position: absolute;
    bottom: 0; left: 0;
    width: 100%; height: 3px;
    background: #1B6392;
    border-radius: 10px;
}

.tab-content { padding: 25px 0; color: #475569; line-height: 1.7; }

@media(max-width:991px){
    .gallery { flex-direction: column-reverse; }
    .thumb-list { flex-direction: row; justify-content: center; }
    .product-title { font-size: 1.8rem; }
}
.nav-tabs .nav-link {
    color: #000000 !important;
}

/* =========================================
   ADAPTACIÓN DARK MODE PARA PRODUCT_VIEW.PHP
   ========================================= */

/* Fondo general del cuerpo y la tarjeta principal */
[data-bs-theme="dark"] .product-view {
    background-color: #121212 !important;
}

[data-bs-theme="dark"] .product-card {
    background-color: #1e1e1e !important;
    border-color: #333 !important;
    box-shadow: 0 15px 35px rgba(0, 0, 0, 0.5) !important;
}

/* Galería de imágenes y contenedor principal de la foto */
[data-bs-theme="dark"] .main-image-container {
    background-color: #2b2b2b !important;
    border-color: #444 !important;
}

[data-bs-theme="dark"] .thumb-list img {
    border-color: #444 !important;
    background-color: #2b2b2b;
}

/* Textos principales y títulos del producto */
[data-bs-theme="dark"] .product-title {
    color: #f8f9fa !important;
}

[data-bs-theme="dark"] .category-label {
    color: #6ea8fe !important; /* Azul más brillante para que resalte */
}

/* Pestañas (Tabs: Descripción, Especificaciones, Reseñas) */
[data-bs-theme="dark"] .nav-tabs {
    border-bottom-color: #333 !important;
}

[data-bs-theme="dark"] .nav-tabs .nav-link {
    color: #adb5bd !important;
}

[data-bs-theme="dark"] .nav-tabs .nav-link.active {
    color: #f8f9fa !important;
}

[data-bs-theme="dark"] .tab-content {
    color: #adb5bd !important;
}

/* Tarjetas de especificaciones (Categoría, SKU, Stock dentro de las pestañas) */
[data-bs-theme="dark"] .tab-pane .border.rounded-3 {
    background-color: #2b2b2b !important;
    border-color: #444 !important;
    color: #f8f9fa !important;
}

[data-bs-theme="dark"] .tab-pane .border.rounded-3 .text-muted {
    color: #adb5bd !important;
}

[data-bs-theme="dark"] .tab-pane .border.rounded-3 .fw-bold {
    color: #f8f9fa !important;
}

/* Caja de compra (Derecha) */
[data-bs-theme="dark"] .purchase-box {
    background-color: #2b2b2b !important;
    border-color: #444 !important;
}

[data-bs-theme="dark"] .purchase-box input[type="number"] {
    background-color: #1e1e1e !important;
    border-color: #444 !important;
    color: #f8f9fa !important;
}

/* Tarjeta del Vendedor */
[data-bs-theme="dark"] .seller-card {
    background-color: #2b2b2b !important;
    color: #f8f9fa !important;
}

[data-bs-theme="dark"] .seller-card h6 {
    color: #f8f9fa !important;
}

[data-bs-theme="dark"] .seller-card p {
    color: #adb5bd !important;
}

/* Cuadro inferior de Compra Protegida */
[data-bs-theme="dark"] .info-panel > .bg-white {
    background-color: #2b2b2b !important;
    border-color: #444 !important;
    color: #f8f9fa !important;
}

[data-bs-theme="dark"] .info-panel > .bg-white span.text-muted {
    color: #adb5bd !important;
}

/* Formularios de reseñas (Si el usuario puede comentar) */
[data-bs-theme="dark"] .tab-pane .card.bg-light {
    background-color: #2b2b2b !important;
    color: #f8f9fa !important;
}

[data-bs-theme="dark"] .tab-pane .form-select,
[data-bs-theme="dark"] .tab-pane textarea.form-control {
    background-color: #1e1e1e !important;
    border-color: #444 !important;
    color: #f8f9fa !important;
}

[data-bs-theme="dark"] body {
    background: #111111 !important;
    font-family: 'Inter', sans-serif;
}
</style>

<div class="container product-view">
    <div class="product-card p-4 p-md-5">
        <div class="row g-5">
            <div class="col-lg-7">
                <?php
// Solución segura a 24h: evaluamos directo la BD del producto
$dbImg = trim($product['image'] ?? '');
if (empty($dbImg)) {
    $imgPath = 'https://images.unsplash.com/photo-1610945415295-d9bbf067e59c?q=80&w=600';
} else {
    $imgPath = str_starts_with($dbImg, 'http') ? $dbImg : 'uploads/' . ltrim($dbImg, '/');
}
?>

<div class="gallery" style="display: flex; gap: 20px; align-items: flex-start; background: #fff; padding: 15px; border-radius: 8px;">
    <!-- Lista de miniaturas -->
    <div class="thumb-list" style="display: flex; flex-direction: column; gap: 10px;">
        <img src="<?php echo htmlspecialchars($imgPath); ?>" 
             class="active thumb-item" 
             data-src="<?php echo htmlspecialchars($imgPath); ?>" 
             alt="Principal"
             style="width: 70px; height: 70px; object-fit: cover; border-radius: 6px; cursor: pointer; border: 2px solid #0d6efd; display: block;">

        <?php 
        if(!empty($gallery_imgs) && is_array($gallery_imgs)):
            foreach($gallery_imgs as $g_path): 
                $cleanGPath = trim($g_path);
                if(empty($cleanGPath)) continue;
                $fullGPath = str_starts_with($cleanGPath, 'http') ? $cleanGPath : 'uploads/' . ltrim($cleanGPath, '/');
        ?>
            <img src="<?php echo htmlspecialchars($fullGPath); ?>" 
                 class="thumb-item"
                 data-src="<?php echo htmlspecialchars($fullGPath); ?>" 
                 alt="Galería"
                 style="width: 70px; height: 70px; object-fit: cover; border-radius: 6px; cursor: pointer; border: 2px solid transparent; opacity: 0.7; display: block;">
        <?php 
            endforeach; 
        endif; 
        ?>
    </div>

    <!-- Imagen principal -->
    <div class="flex-fill main-image-container" style="flex: 1; text-align: center;">
        <img id="mainProductImg" 
             src="<?php echo htmlspecialchars($imgPath); ?>" 
             alt="<?php echo htmlspecialchars($product['name'] ?? 'Producto'); ?>" 
             style="max-width: 100%; height: 450px; object-fit: contain; background: #f8f9fa; border-radius: 8px; display: block; margin: 0 auto;">
    </div>
</div>

                <div class="product-tabs mt-5">
                    <ul class="nav nav-tabs" id="prodTab" role="tablist">
                        <li class="nav-item">
                            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#desc">Descripción</button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#details">Especificaciones</button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#reviews">Reseñas</button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="desc">
                            <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                        </div>
                        <div class="tab-pane fade" id="details">
                            <div class="row g-3">
                                <div class="col-6">
                                    <div class="p-3 border rounded-3 bg-light">
                                        <small class="text-muted d-block">Categoría</small>
                                        <span class="fw-bold"><?php echo htmlspecialchars($product['category_name'] ?? 'General'); ?></span>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="p-3 border rounded-3 bg-light">
                                        <small class="text-muted d-block">SKU / ID</small>
                                        <span class="fw-bold">PROD-<?php echo (int)$product['id']; ?></span>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="p-3 border rounded-3 bg-light">
                                        <small class="text-muted d-block">Estado de Stock</small>
                                        <span class="fw-bold <?php echo $agotado ? 'text-danger' : 'text-success'; ?>">
                                            <?php echo $agotado ? 'No disponible actualmente' : 'Disponible para envío inmediato'; ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="reviews">
    <div id="reviewsContainer" class="mb-4"></div>
    
    <?php if(isset($_SESSION['user_id']) && !$is_owner): ?>
        <?php if($already_reviewed): ?>
            <div class="alert alert-success border-0 rounded-4">
                <i class="bi bi-check-circle-fill me-2"></i> Gracias por compartir tu opinión sobre este producto.
            </div>
        <?php elseif($has_purchased): ?>
            <div class="card border-0 bg-light p-4 rounded-4">
                <h6 class="mb-3 fw-bold">Deja tu opinión</h6>
                <form method="POST" action="submit_product_review.php">
                    <input type="hidden" name="product_id" value="<?php echo (int)$product['id']; ?>">
                    <div class="mb-3">
                        <select name="rating" class="form-select border-0 shadow-sm" required>
                            <option value="5">★★★★★ (Excelente)</option>
                            <option value="4">★★★★ (Muy bueno)</option>
                            <option value="3">★★★ (Promedio)</option>
                            <option value="2">★★ (Malo)</option>
                            <option value="1">★ (Muy malo)</option>
                        </select>
                    </div>
                    <textarea name="comment" class="form-control border-0 shadow-sm mb-3" rows="3" placeholder="¿Qué te pareció este producto?" required></textarea>
                    <button class="btn btn-cart px-4">Publicar reseña</button>
                </form>
            </div>
        <?php else: ?>
            <div class="alert alert-info border-0 rounded-4">
                <i class="bi bi-info-circle me-2"></i> Solo los usuarios que han comprado este producto pueden dejar una reseña.
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="info-panel">
                    <span class="category-label"><?php echo htmlspecialchars($product['category_name'] ?? 'Marketplace'); ?></span>
                    <h1 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h1>
                    
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <div>
                            <div class="product-price" style="line-height: 1.1;"><?php echo formatBs($product['price']); ?></div>
                            <div class="text-muted fw-semibold" style="font-size: 0.95rem;"><?php echo formatUsdRef($product['price']); ?></div>
                        </div>
                        <?php if(!$agotado): ?>
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill">
                                <i class="bi bi-check2-circle me-1"></i> En Stock
                            </span>
                        <?php else: ?>
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-2 rounded-pill">
                                Agotado
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="purchase-box border rounded-4 p-4 mb-4">
                        <?php if($is_owner): ?>
                            <div class="alert alert-warning border-0 small mb-3">
                                <i class="bi bi-info-circle me-2"></i>Eres el dueño de este producto.
                            </div>
                            <a href="dashboard.php?page=edit_product&id=<?php echo (int)$product['id']; ?>" class="btn btn-cart w-100">
                                <i class="bi bi-pencil-square me-2"></i>Editar mi publicación
                            </a>
                        <?php elseif($agotado): ?>
                            <div class="alert alert-secondary border-0 small mb-0">
                                Lo sentimos, este artículo no tiene existencias por ahora.
                            </div>
                        <?php else: ?>
                            <form method="POST" action="add_to_cart.php">
                                <input type="hidden" name="product_id" value="<?php echo (int)$product['id']; ?>">
                                <div class="mb-4">
                                    <label class="form-label small fw-bold text-muted">CANTIDAD</label>
                                    <div class="d-flex align-items-center gap-3">
                                        <input type="number" name="qty" value="1" min="1" max="<?php echo $available; ?>" class="form-control form-control-lg text-center" style="width:100px; border-radius:10px;">
                                        <span class="text-muted small"><?php echo $available; ?> unidades disponibles</span>
                                    </div>
                                </div>
                                <div class="d-grid gap-3">
                                    <button class="btn btn-cart btn-lg" type="submit">
                                        <i class="bi bi-cart-plus me-2"></i>Añadir al carrito
                                    </button>
                                    <button class="btn btn-buy-now btn-lg" type="submit" name="redirect" value="checkout" formmethod="post" formaction="add_to_cart.php">
                                        Comprar ahora
                                    </button>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>

                    <div class="seller-card">
                        <div class="d-flex align-items-center gap-3">
                            <img src="<?php echo $sellerAvatar; ?>" alt="Avatar" class="seller-avatar">
                            <div>
                                <h6 class="mb-0 fw-bold"><?php echo htmlspecialchars($product['business_name'] ?: $product['seller_name']); ?></h6>
                                <p class="text-muted small mb-0"><?php echo htmlspecialchars($product['seller_email']); ?></p>
                                <a href="seller_profile.php?id=<?php echo (int)$product['seller_id']; ?>" class="text-decoration-none small fw-bold" style="color:#1B6392;">
                                    Ver tienda oficial <i class="bi bi-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-4 p-3 bg-white border rounded-4 d-flex align-items-center gap-3">
                        <i class="bi bi-shield-check fs-3 text-success"></i>
                        <div>
                            <span class="d-block fw-bold small">Compra Protegida</span>
                            <span class="text-muted small">Recibe el producto que esperabas o te devolvemos tu dinero.</span>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Cargar reseñas dinámicamente
function loadReviews(){
    fetch("load_product_reviews.php?product_id=<?php echo (int)$product['id']; ?>")
    .then(r => r.text())
    .then(html => {
        document.getElementById("reviewsContainer").innerHTML = html;
    });
}
document.addEventListener("DOMContentLoaded", loadReviews);

// Galería Interactiva
document.querySelectorAll('.thumb-list img').forEach(function(t){
    t.addEventListener('click', function(){
        document.querySelectorAll('.thumb-list img').forEach(i=>i.classList.remove('active'));
        t.classList.add('active');
        var src = t.getAttribute('data-src');
        document.getElementById('mainProductImg').src = src;
    });
});
</script>

<?php include "inc/footer.php"; ?>