<?php
include "db.php";
if(session_status() == PHP_SESSION_NONE) session_start();

$product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;
if($product_id <= 0) exit;

// promedio
$avgQ = $conn->prepare("SELECT ROUND(AVG(rating),1) as avg_rating, COUNT(*) as total FROM product_reviews WHERE product_id=?");
$avgQ->bind_param("i", $product_id);
$avgQ->execute();
$avg = $avgQ->get_result()->fetch_assoc();
$avgQ->close();

// reviews
$stmt = $conn->prepare("
    SELECT pr.*, u.name 
    FROM product_reviews pr
    JOIN users u ON pr.user_id = u.id
    WHERE pr.product_id=?
    ORDER BY pr.created_at DESC
");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$res = $stmt->get_result();
?>

<div class="mb-3">
  <h5>⭐ Calificación promedio: <?php echo $avg['avg_rating'] ?: '0'; ?>/5</h5>
  <small class="text-muted"><?php echo (int)$avg['total']; ?> reseñas</small>
</div>

<?php if($res->num_rows === 0): ?>
  <div class="alert alert-light">Aún no hay reseñas.</div>
<?php endif; ?>

<?php while($r = $res->fetch_assoc()): ?>
  <div class="border rounded p-3 mb-2">
    <div class="fw-bold"><?php echo htmlspecialchars($r['name']); ?></div>
    <div class="text-warning mb-1">
      <?php for($i=1;$i<=5;$i++): ?>
        <?php echo $i <= $r['rating'] ? '★' : '☆'; ?>
      <?php endfor; ?>
    </div>
    <div><?php echo nl2br(htmlspecialchars($r['comment'])); ?></div>
    <small class="text-muted"><?php echo date("d/m/Y H:i", strtotime($r['created_at'])); ?></small>
  </div>
<?php endwhile; ?>
