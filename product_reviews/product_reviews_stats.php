<?php
if (!isset($conn)) return;

$stmt = $conn->prepare("
    SELECT AVG(rating) as avg_rating, COUNT(*) as total
    FROM product_reviews
    WHERE product_id = ?
");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

$avg = round($data['avg_rating'] ?? 0, 1);
$total = $data['total'] ?? 0;
?>

<div class="mb-2">
    <?php for ($i=1;$i<=5;$i++): ?>
        <?php echo $i <= round($avg) ? "⭐" : "☆"; ?>
    <?php endfor; ?>
    <strong><?php echo $avg; ?></strong>
    <small>(<?php echo $total; ?> opiniones)</small>
</div>
