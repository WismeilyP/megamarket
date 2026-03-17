<?php
include "db.php";
include "inc/header.php";

$seller_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$current_user_id = $_SESSION['user_id'] ?? 0;

if($seller_id <= 0){
    echo "<div class='container py-5 text-center'><div class='alert alert-danger'>Vendedor no encontrado.</div></div>";
    include "inc/footer.php"; exit;
}

// 1. Info del vendedor y Antigüedad
$stmt = $conn->prepare("SELECT *, DATEDIFF(NOW(), created_at) as days_registered FROM users WHERE id = ?");
$stmt->bind_param("i", $seller_id);
$stmt->execute();
$seller = $stmt->get_result()->fetch_assoc();

if(!$seller){
    echo "<div class='container py-5 text-center'><div class='alert alert-danger'>Vendedor no existe.</div></div>";
    include "inc/footer.php"; exit;
}

// Tiempo en la plataforma
$days = $seller['days_registered'];
if($days < 30) { $time_ago = "Recién unido"; } 
elseif($days < 365) { $meses = floor($days/30); $time_ago = $meses . ($meses == 1 ? " mes" : " meses"); } 
else { $years = floor($days/365); $time_ago = $years . ($years == 1 ? " año" : " años"); }

// 2. Reseñas y Paginación de Productos
$limit = 6;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $limit;

$total_p_res = $conn->query("SELECT COUNT(*) as total FROM products WHERE user_id=$seller_id")->fetch_assoc();
$total_pages = ceil($total_p_res['total'] / $limit);

$productsRes = $conn->query("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id=c.id WHERE p.user_id=$seller_id ORDER BY p.created_at DESC LIMIT $start, $limit");

$reviewStats = $conn->query("SELECT COUNT(*) as total, AVG(rating) as average FROM seller_reviews WHERE seller_id = $seller_id")->fetch_assoc();
$avg_rating = round($reviewStats['average'], 1);

// --- LÓGICA DE DETECCIÓN Y PROCESAMIENTO DE RESEÑA ---
$existingReview = null;
if ($current_user_id) {
    $checkReview = $conn->query("SELECT * FROM seller_reviews WHERE seller_id = $seller_id AND user_id = $current_user_id");
    if ($checkReview->num_rows > 0) {
        $existingReview = $checkReview->fetch_assoc();
    }
}

if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_review']) && $current_user_id && $current_user_id != $seller_id){
    $rating = (int)$_POST['rating'];
    $comment = $conn->real_escape_string($_POST['comment']);
    
    if($existingReview) {
        // Si ya existe, actualizamos (Evita el error de Duplicate Entry)
        $conn->query("UPDATE seller_reviews SET rating = $rating, comment = '$comment', created_at = NOW() WHERE seller_id = $seller_id AND user_id = $current_user_id");
        $msg = "review_updated";
    } else {
        // Si no existe, insertamos
        $conn->query("INSERT INTO seller_reviews (seller_id, user_id, rating, comment) VALUES ($seller_id, $current_user_id, $rating, '$comment')");
        $msg = "review_success";
    }
    echo "<script>window.location.href='seller_profile.php?id=$seller_id&msg=$msg';</script>";
    exit;
}

$av = (!empty($seller['profile_image'])) ? 'uploads/avatars/'.$seller['profile_image'] : 'https://ui-avatars.com/api/?name='.urlencode($seller['name']).'&background=1B6392&color=fff';
$bn = (!empty($seller['profile_banner'])) ? 'uploads/avatars/'.$seller['profile_banner'] : 'https://images.unsplash.com/photo-1557683316-973673baf926?q=80&w=1000';
?>

<style>
    .seller-profile { background-color: #f8fafc; min-height: 100vh; }
    .banner-header { height: 280px; background: url('<?php echo $bn; ?>') center/cover no-repeat; border-radius: 0 0 40px 40px; position: relative; }
    .banner-overlay { position: absolute; top:0; left:0; width:100%; height:100%; background: linear-gradient(to bottom, transparent, rgba(0,0,0,0.4)); border-radius: 0 0 40px 40px; }
    .profile-info-overlap { margin-top: -50px; position: relative; z-index: 10; }
    .avatar-lg { width: 150px; height: 150px; object-fit: cover; border: 6px solid #fff; box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
    .card-custom { border: none; border-radius: 20px; box-shadow: 0 5px 15px rgba(0,0,0,0.03); transition: transform 0.3s ease; }
    .card-custom:hover { transform: translateY(-5px); }
    .product-img { height: 200px; object-fit: cover; border-radius: 15px 15px 0 0; }
    .star-active { color: #facc15; }
    .pagination .page-link { border: none; border-radius: 100px; margin: 0 3px; color: #1B6392; font-weight: 600; }
    .pagination .page-item.active .page-link { background-color: #1B6392; color: white; border-radius: 100px; }
    .btn-black { background: black; color: white; }
</style>

<div class="seller-profile pb-5">
    <div class="banner-header"><div class="banner-overlay"></div></div>
    
    <div class="container profile-info-overlap">
        <?php if(isset($_GET['msg'])): ?>
            <div class="alert alert-success alert-dismissible fade show rounded-4 shadow-sm" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>
                <?php echo ($_GET['msg'] == 'review_updated') ? "¡Tu reseña ha sido actualizada!" : "¡Reseña publicada con éxito!"; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card card-custom p-4 text-center mb-4 bg-white">
                    <img src="<?php echo $av; ?>" class="rounded-circle avatar-lg mx-auto mb-3">
                    <h3 class="fw-bold mb-1"><?php echo htmlspecialchars($seller['business_name'] ?: $seller['name']); ?></h3>
                    
                    <div class="mb-3 d-flex align-items-center justify-content-center gap-2">
                        <span class="star-active fs-5">
                            <?php for($i=1; $i<=5; $i++) echo ($i <= $avg_rating) ? "★" : "☆"; ?>
                        </span>
                        <span class="text-muted small">(<?php echo $reviewStats['total']; ?> reviews)</span>
                    </div>

                    <div class="d-flex justify-content-center gap-3 mb-4">
                        <div class="text-center">
                            <small class="text-muted d-block">Miembro</small>
                            <span class="fw-bold text-dark"><?php echo $time_ago; ?></span>
                        </div>
                        <div class="vr"></div>
                        <div class="text-center">
                            <small class="text-muted d-block">Ventas</small>
                            <span class="fw-bold text-dark"><?php echo $conn->query("SELECT COUNT(*) FROM orders o JOIN products p ON o.product_id=p.id WHERE p.user_id=$seller_id")->fetch_row()[0]; ?></span>
                        </div>
                    </div>

                    <p class="text-muted small text-start border-top pt-3">
                        <?php echo nl2br(htmlspecialchars($seller['bio'] ?: 'Vendedor verificado del marketplace.')); ?>
                    </p>
                </div>

                <?php if($current_user_id && $current_user_id != $seller_id): ?>
                <div class="card card-custom p-4 shadow-sm bg-white border-0">
                    <h6 class="fw-bold mb-3"><i class="bi bi-star-fill text-warning me-2"></i>Calificar vendedor</h6>
                    
                    <?php if($existingReview): ?>
                        <div class="text-center py-2">
                            <p class="text-muted small mb-3">Ya has calificado a este vendedor.</p>
                            <button type="button" class="btn btn-outline-primary w-100 rounded-pill fw-bold btn-sm" data-bs-toggle="modal" data-bs-target="#modalReview">
                                <i class="bi bi-pencil-square me-2"></i>Editar mi reseña
                            </button>
                        </div>
                    <?php else: ?>
                        <form method="POST">
                            <select name="rating" class="form-select bg-light border-0 mb-3 rounded-3 shadow-none">
                                <option value="5">Excelente ★★★★★</option>
                                <option value="4">Muy bueno ★★★★☆</option>
                                <option value="3">Normal ★★★☆☆</option>
                                <option value="2">Malo ★★☆☆☆</option>
                                <option value="1">Pésimo ★☆☆☆☆</option>
                            </select>
                            <textarea name="comment" class="form-control bg-light border-0 mb-3 rounded-3 shadow-none" rows="3" placeholder="Tu opinión..." required></textarea>
                            <button name="add_review" class="btn btn-primary w-100 rounded-pill fw-bold" style="background-color:#1B6392;">Publicar</button>
                        </form>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>

            <div class="col-lg-8 mt-5 pt-5">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4 class="fw-bold mb-0">Catálogo de Productos</h4>
                    <span class="badge bg-light text-dark border rounded-pill px-3 py-2"><?php echo $total_p_res['total']; ?> Total</span>
                </div>

                <div class="row g-3">
                    <?php if($productsRes->num_rows > 0): ?>
                        <?php while($p = $productsRes->fetch_assoc()): 
                            $p_img = (!empty($p['image'])) ? 'uploads/'.$p['image'] : 'https://via.placeholder.com/400x300';
                        ?>
                        <div class="col-md-6 col-xl-4">
                            <div class="card card-custom h-100 overflow-hidden bg-white border-0">
                                <img src="<?php echo $p_img; ?>" class="product-img">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between mb-1">
                                        <small class="text-primary fw-bold text-uppercase"><?php echo htmlspecialchars($p['category_name'] ?: 'General'); ?></small>
                                        <span class="fw-bold">$<?php echo number_format($p['price'], 2); ?></span>
                                    </div>
                                    <h6 class="fw-bold text-dark text-truncate mb-3"><?php echo htmlspecialchars($p['name']); ?></h6>
                                    <a href="product_view.php?id=<?php echo $p['id']; ?>" class="btn btn-black btn-sm w-100 ">Ver detalles</a>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="col-12 p-5 bg-white text-center rounded-4 shadow-sm">
                            <p class="text-muted mb-0">No hay productos disponibles actualmente.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if($total_pages > 1): ?>
                <nav class="mt-5">
                    <ul class="pagination justify-content-center">
                        <?php for($i=1; $i<=$total_pages; $i++): ?>
                            <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                                <a class="page-link shadow-sm" href="seller_profile.php?id=<?php echo $seller_id; ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
                <?php endif; ?>

                <div class="mt-5 pt-4">
                    <h4 class="fw-bold mb-4">Opiniones recientes</h4>
                    <?php
                    $reviews = $conn->query("SELECT r.*, u.name FROM seller_reviews r JOIN users u ON r.user_id = u.id WHERE r.seller_id = $seller_id ORDER BY r.created_at DESC LIMIT 4");
                    if($reviews->num_rows > 0):
                        while($rev = $reviews->fetch_assoc()): ?>
                        <div class="card card-custom p-4 mb-3 bg-white">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="bg-light text-primary rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width:45px; height:45px;">
                                        <?php echo strtoupper(substr($rev['name'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold mb-0"><?php echo htmlspecialchars($rev['name']); ?></h6>
                                        <small class="text-muted"><?php echo date("d M, Y", strtotime($rev['created_at'])); ?></small>
                                    </div>
                                </div>
                                <div class="star-active small">
                                    <?php echo str_repeat("★", $rev['rating']).str_repeat("☆", 5-$rev['rating']); ?>
                                </div>
                            </div>
                            <p class="text-secondary mb-0 small"><?php echo htmlspecialchars($rev['comment']); ?></p>
                        </div>
                    <?php endwhile; else: ?>
                        <p class="text-muted small">Sin reseñas disponibles.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if($existingReview): ?>
<div class="modal fade" id="modalReview" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
            <div class="modal-header border-0 pb-0">
                <h5 class="fw-bold">Actualizar tu reseña</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-primary">CALIFICACIÓN</label>
                        <select name="rating" class="form-select bg-light border-0 rounded-3 shadow-none">
                            <option value="5" <?= ($existingReview['rating'] == 5) ? 'selected' : '' ?>>Excelente ★★★★★</option>
                            <option value="4" <?= ($existingReview['rating'] == 4) ? 'selected' : '' ?>>Muy bueno ★★★★☆</option>
                            <option value="3" <?= ($existingReview['rating'] == 3) ? 'selected' : '' ?>>Normal ★★★☆☆</option>
                            <option value="2" <?= ($existingReview['rating'] == 2) ? 'selected' : '' ?>>Malo ★★☆☆☆</option>
                            <option value="1" <?= ($existingReview['rating'] == 1) ? 'selected' : '' ?>>Pésimo ★☆☆☆☆</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-primary">TU COMENTARIO</label>
                        <textarea name="comment" class="form-control bg-light border-0 rounded-3 shadow-none" rows="4" required><?= htmlspecialchars($existingReview['comment']) ?></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancelar</button>
                    <button name="add_review" type="submit" class="btn btn-primary rounded-pill px-4" style="background-color:#1B6392;">Guardar cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include "inc/footer.php"; ?>