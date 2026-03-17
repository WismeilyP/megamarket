<?php
if (!isset($conn)) return;

$product_id = (int) $product_id;

$stmt = $conn->prepare("
    SELECT pr.rating, pr.comment, pr.created_at, u.name
    FROM product_reviews pr
    JOIN users u ON u.id = pr.user_id
    WHERE pr.product_id = ?
    ORDER BY pr.created_at DESC
");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$reviews = $stmt->get_result();
?>

<h4 class="mt-4">Opiniones de compradores</h4>

<?php if ($reviews->num_rows == 0): ?>
    <p class="text-muted">Este producto aún no tiene opiniones.</p>
<?php endif; ?>

<?php while ($r = $reviews->fetch_assoc()): ?>
    <div class="border-bottom py-2">
        <strong><?php echo htmlspecialchars($r['name']); ?></strong><br>

        <?php for ($i=1;$i<=5;$i++): ?>
            <?php echo $i <= $r['rating'] ? "⭐" : "☆"; ?>
        <?php endfor; ?>

        <p class="mb-1"><?php echo nl2br(htmlspecialchars($r['comment'])); ?></p>
        <small class="text-muted">
            <?php echo date("d/m/Y", strtotime($r['created_at'])); ?>
        </small>
    </div>
<?php endwhile; ?>
