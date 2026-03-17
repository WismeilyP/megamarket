<?php
ob_start(); // 🔹 inicia buffer de salida
include "db.php";
if (session_status() == PHP_SESSION_NONE) session_start();

// Validar sesión y rol
$_SESSION['role'] = isset($_SESSION['role']) ? strtolower($_SESSION['role']) : null;
if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== "vendedor"){
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$page = $_GET['page'] ?? 'home';

// -------------------- PROCESO DE ELIMINAR PRODUCTO --------------------
if(isset($_GET['delete'])){
    $delete_id = (int)$_GET['delete'];

    // Iniciamos una transacción para asegurarnos de que se borre todo o nada
    $conn->begin_transaction();

    try {
        // 1. Primero eliminamos las órdenes asociadas a este producto
        // Esto evita el error de "foreign key constraint fails"
        $stmtOrder = $conn->prepare("DELETE FROM orders WHERE product_id = ?");
        $stmtOrder->bind_param("i", $delete_id);
        $stmtOrder->execute();
        $stmtOrder->close();

        // 2. Ahora eliminamos el producto
        $stmtProd = $conn->prepare("DELETE FROM products WHERE id = ? AND user_id = ?");
        $stmtProd->bind_param("ii", $delete_id, $user_id);
        $stmtProd->execute();
        $stmtProd->close();

        // Si todo salió bien, confirmamos los cambios
        $conn->commit();
        
    } catch (mysqli_sql_exception $exception) {
        // Si algo falla, deshacemos los cambios
        $conn->rollback();
        // Opcional: guardar el error en una sesión para mostrarlo
        $_SESSION['flash_error'] = "No se pudo eliminar el producto.";
    }

    header("Location: dashboard.php?page=inventory");
    exit;
}
// Ahora sí incluir el header y mostrar HTML
include "inc/header.php";
?>



<style>
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap');

body { font-family:'Poppins',sans-serif; background:#f4f6f9; }
.dashboard-wrap{ display:flex; min-height:calc(100vh - 80px); gap:0; }
.sidebar{ width:240px; background:#0b2545; color:#fff; padding:20px 0; flex-shrink:0; position:sticky; top:0; height:100vh; }
.sidebar h2{ text-align:center; margin-bottom:20px; font-weight:700; }
.sidebar .nav-link{ display:flex; align-items:center; padding:12px 20px; color:#fff; font-weight:500; border-left:4px solid transparent; transition:0.2s; }
.sidebar .nav-link.active, .sidebar .nav-link:hover{ background:#0d3160; border-left-color:#4fbeff; text-decoration:none; }
.sidebar .nav-link i{ margin-right:12px; font-size:16px; }
.main-panel{ flex:1; padding:24px; overflow-x:auto; }
.card{ background:#fff; border-radius:12px; padding:18px; box-shadow:0 4px 20px rgba(0,0,0,0.05); margin-bottom:20px; }
.table thead{ background:#0b2545; color:#fff; }
.table tbody tr:hover{ background:#f0f5ff; }
.btn-sm{ padding:4px 10px; font-size:0.85rem; }
.alert{ border-radius:8px; padding:10px 14px; }
@media(max-width:900px){ .dashboard-wrap{ flex-direction:column; } .sidebar{ width:100%; height:auto; position:relative; } }

</style>

<div class="dashboard-wrap">
  <!-- Sidebar -->
  <div class="sidebar">
    <h2>Mi Dashboard</h2>
    <a href="dashboard.php?page=home" class="nav-link <?php if($page=='home') echo 'active'; ?>"><i class="bi bi-house"></i>Inicio</a>
    <a href="dashboard.php?page=profile" class="nav-link <?php if($page=='profile') echo 'active'; ?>"><i class="bi bi-person"></i>Editar Perfil</a>
    <a href="dashboard.php?page=inventory" class="nav-link <?php if($page=='inventory') echo 'active'; ?>"><i class="bi bi-box-seam"></i>Gestionar productos</a>
    <a href="dashboard.php?page=add_product" class="nav-link <?php if($page=='add_product') echo 'active'; ?>"><i class="bi bi-plus-square"></i>Agregar Producto</a>
    <a href="dashboard.php?page=clients" class="nav-link <?php if($page=='clients') echo 'active'; ?>"><i class="bi bi-people"></i>Clientes</a>
    <a href="dashboard.php?page=orders" class="nav-link <?php if($page=='orders') echo 'active'; ?>"><i class="bi bi-receipt"></i>Pedidos</a>
    <a href="dashboard.php?page=stats" class="nav-link <?php if($page=='stats') echo 'active'; ?>"><i class="bi bi-bar-chart-line"></i>Estadísticas</a>
    <a href="logout.php" class="nav-link"><i class="bi bi-box-arrow-right"></i>Salir</a>
  </div>

  <!-- Panel principal -->

  <div class="main-panel">

<?php
// -------------------- HOME --------------------
if($page=='home'){
?>

<div class="card">
  <h3>Bienvenido, <?php echo htmlspecialchars($_SESSION['name']); ?>!</h3>
  <p>Usa el menú lateral para administrar tu negocio, inventario y clientes.</p>
</div>

<div class="card">
  <div class="row">
    <div class="col-md-4 text-center">
      <h5>Total Productos</h5>
      <?php
      $res = $conn->query("SELECT COUNT(*) AS total FROM products WHERE user_id=$user_id");
      $total = $res ? $res->fetch_assoc()['total'] : 0;
      echo "<h2>$total</h2>";
      ?>
    </div>
    <div class="col-md-4 text-center">
      <h5>Total Clientes</h5>
      <?php
      $res = $conn->query("SELECT COUNT(DISTINCT buyer_id) AS total FROM orders o LEFT JOIN products p ON o.product_id=p.id WHERE p.user_id=$user_id");
      $total = $res ? $res->fetch_assoc()['total'] : 0;
      echo "<h2>$total</h2>";
      ?>
    </div>
    <div class="col-md-4 text-center">
      <h5>Total Ventas</h5>
      <?php
      $res = $conn->query("SELECT SUM(total_price) AS total FROM orders o LEFT JOIN products p ON o.product_id=p.id WHERE p.user_id=$user_id AND o.status='pagado'");
      $total = $res ? (float)$res->fetch_assoc()['total'] : 0;
      echo "<h2>$".number_format($total,2)."</h2>";
      ?>
    </div>
  </div>
</div>
<?php
}

    // -------------------- EDITAR PERFIL --------------------
    // -------------------- EDITAR PERFIL --------------------
if($page == 'profile'){
    // Definimos la ruta al inicio para que esté disponible en toda la página (evita el Warning)
    $targetDir = __DIR__ . '/uploads/avatars/';
    
    // --- PROCESAMIENTO ---
    if($_SERVER['REQUEST_METHOD'] == 'POST'){
        $name = $conn->real_escape_string($_POST['name'] ?? '');
        $business = $conn->real_escape_string($_POST['business_name'] ?? '');
        $phone = $conn->real_escape_string($_POST['phone'] ?? '');
        $address = $conn->real_escape_string($_POST['address'] ?? '');
        $bio = $conn->real_escape_string($_POST['bio'] ?? '');

        $img_updates = "";
        
        // Crear carpeta si no existe
        if(!is_dir($targetDir)) mkdir($targetDir, 0755, true);

        // 1. Manejo de Avatar (Foto de perfil)
        if(!empty($_FILES['profile_image']['name'])){
            $f = $_FILES['profile_image'];
            $ext = pathinfo($f['name'], PATHINFO_EXTENSION);
            $newName = 'av_'.time().'_'.bin2hex(random_bytes(4)).'.'.$ext;
            
            if(move_uploaded_file($f['tmp_name'], $targetDir . $newName)){
                // Borrar anterior para no llenar el servidor de basura
                $old_res = $conn->query("SELECT profile_image FROM users WHERE id=$user_id");
                $old = $old_res->fetch_assoc()['profile_image'] ?? null;
                if($old && file_exists($targetDir . $old)) @unlink($targetDir . $old);
                
                $img_updates .= ", profile_image = '$newName'";
                $_SESSION['profile_image'] = $newName; // Actualizar la sesión para que el cambio sea instantáneo en el menú
            }
        }

        // 2. Manejo de Banner (Portada)
        if(!empty($_FILES['profile_banner']['name'])){
            $f = $_FILES['profile_banner'];
            $ext = pathinfo($f['name'], PATHINFO_EXTENSION);
            $newName = 'bn_'.time().'_'.bin2hex(random_bytes(4)).'.'.$ext;
            
            if(move_uploaded_file($f['tmp_name'], $targetDir . $newName)){
                $old_res = $conn->query("SELECT profile_banner FROM users WHERE id=$user_id");
                $old = $old_res->fetch_assoc()['profile_banner'] ?? null;
                if($old && file_exists($targetDir . $old)) @unlink($targetDir . $old);
                
                $img_updates .= ", profile_banner = '$newName'";
            }
        }

        // UPDATE
        $sql = "UPDATE users SET 
                name = '$name', 
                business_name = '$business', 
                phone = '$phone', 
                address = '$address', 
                bio = '$bio' 
                $img_updates 
                WHERE id = $user_id";

        if($conn->query($sql)){
            echo "<div class='alert alert-success shadow-sm border-0'>¡Perfil actualizado con éxito!</div>";
            $_SESSION['name'] = $name;
        } else {
            echo "<div class='alert alert-danger'>Error al actualizar: " . htmlspecialchars($conn->error) . "</div>";
        }
    }

    // --- RENDERIZADO ---
    // Volvemos a consultar para tener los datos frescos tras el post
    $uRow = $conn->query("SELECT * FROM users WHERE id = $user_id");
    $u = $uRow->fetch_assoc();
    
    // Fallbacks inteligentes de imágenes
    $av = (!empty($u['profile_image']) && file_exists($targetDir.$u['profile_image'])) 
          ? 'uploads/avatars/'.$u['profile_image'] 
          : 'https://ui-avatars.com/api/?name='.urlencode($u['name'] ?? 'U').'&background=1B6392&color=fff';

    $bn = (!empty($u['profile_banner']) && file_exists($targetDir.$u['profile_banner'])) 
          ? 'uploads/avatars/'.$u['profile_banner'] 
          : 'https://images.unsplash.com/photo-1557683316-973673baf926?q=80&w=1000';
    ?>

    <div class="card border-0 shadow-sm overflow-hidden" style="border-radius:20px;">
        <div style="height: 180px; background: url('<?php echo $bn; ?>') center/cover no-repeat; position: relative;">
            <label class="btn btn-sm btn-dark position-absolute top-0 end-0 m-3 opacity-75 shadow-sm">
                <i class="bi bi-camera me-1"></i> Cambiar Portada
                <input type="file" name="profile_banner" form="profileForm" accept="image/*" style="display:none;">
            </label>
        </div>

        <form id="profileForm" method="POST" enctype="multipart/form-data" class="p-4 pt-0">
            <div class="row">
                <div class="col-md-3 text-center" style="margin-top: -60px;">
                    <div class="position-relative d-inline-block">
                        <img src="<?php echo $av; ?>" class="rounded-circle border border-4 border-white shadow" style="width:140px; height:140px; object-fit:cover; background:#fff;">
                        <label class="btn btn-primary btn-sm position-absolute bottom-0 end-0 rounded-circle shadow-sm" style="width:35px; height:35px; padding: 5px; cursor: pointer;">
                            <i class="bi bi-pencil"></i>
                            <input type="file" name="profile_image" accept="image/*" style="display:none;">
                        </label>
                    </div>
                    <h5 class="mt-3 fw-bold mb-0"><?php echo htmlspecialchars($u['name'] ?? 'Sin Nombre'); ?></h5>
                    <p class="text-muted small">ID Usuario: #<?php echo $user_id; ?></p>
                </div>

                <div class="col-md-9 pt-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Nombre Completo</label>
                            <input type="text" name="name" class="form-control shadow-sm" value="<?php echo htmlspecialchars($u['name'] ?? ''); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Nombre del Negocio / Tienda</label>
                            <input type="text" name="business_name" class="form-control shadow-sm" value="<?php echo htmlspecialchars($u['business_name'] ?? ''); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Teléfono de Contacto</label>
                            <input type="text" name="phone" class="form-control shadow-sm" value="<?php echo htmlspecialchars($u['phone'] ?? ''); ?>" placeholder="+58 412...">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Ubicación / Dirección</label>
                            <input type="text" name="address" class="form-control shadow-sm" value="<?php echo htmlspecialchars($u['address'] ?? ''); ?>" placeholder="Ej: La Victoria, Aragua">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">Biografía o Descripción de la Tienda</label>
                            <textarea name="bio" class="form-control shadow-sm" rows="3" placeholder="Describe brevemente lo que vendes o quién eres..."><?php echo htmlspecialchars($u['bio'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <hr class="my-4">
                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary px-5 py-2 fw-bold shadow-sm" style="border-radius:10px; background-color: #1B6392; border:none;">
                            <i class="bi bi-save me-2"></i>Guardar Cambios
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
    <?php
}


   // -------------------- INVENTARIO --------------------
    if($page=='inventory'){
    $stmt = $conn->prepare("SELECT * FROM products WHERE user_id = ? ORDER BY created_at DESC");
    if($stmt){ $stmt->bind_param("i",$user_id); $stmt->execute(); $products=$stmt->get_result(); }
    else{ $products=$conn->query("SELECT * FROM products WHERE user_id=$user_id ORDER BY DESC"); }
    ?>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        .table-vcenter td, .table-vcenter th { vertical-align: middle; }
        .btn-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 8px;
            padding: 0;
            transition: all 0.2s;
        }
        .btn-action:hover { transform: scale(1.1); }
        .product-img {
            border-radius: 8px;
            object-fit: cover;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
    </style>

    <div class="card border-0 shadow-sm p-4" style="border-radius: 20px;">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold" style="color: #0b2545; margin:0;">Inventario de Productos</h3>
            <a href="dashboard.php?page=add_product" class="btn btn-primary btn-sm px-3 fw-bold" style="background:#0b2545; border:none; border-radius:10px;">
                <i class="bi bi-plus-lg me-1"></i> Añadir
            </a>
        </div>

        <div class="table-responsive">
            <table class="table table-hover table-vcenter">
                <thead class="table-light">
                    <tr>
                        <th class="border-0">Imagen</th>
                        <th class="border-0">Nombre</th>
                        <th class="border-0">Precio</th>
                        <th class="border-0">Stock</th>
                        <th class="border-0 text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                <?php if($products) while($p=$products->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <?php if(!empty($p['image']) && file_exists('uploads/'.$p['image'])): ?>
                                <img src="uploads/<?php echo htmlspecialchars($p['image']); ?>" class="product-img" width="50" height="50">
                            <?php else: ?>
                                <div class="bg-light d-flex align-items-center justify-content-center" style="width:50px; height:50px; border-radius:8px;">
                                    <i class="bi bi-box text-muted"></i>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="fw-semibold" style="color: #1e293b;"><?php echo htmlspecialchars($p['name']); ?></td>
                        <td class="text-success fw-bold">$<?php echo number_format($p['price'],2); ?></td>
                        <td>
                            <span class="badge <?php echo ($p['stock'] > 0) ? 'bg-light text-dark' : 'bg-danger-subtle text-danger'; ?>" style="border-radius:6px;">
                                <?php echo (int)$p['stock']; ?> uds
                            </span>
                        </td>
                        <td class="text-center">
                            <div class="d-flex justify-content-center gap-2">
                                <a class="btn btn-primary btn-action" 
                                   href="dashboard.php?page=edit_product&id=<?php echo (int)$p['id']; ?>" 
                                   title="Editar" style="background: #0b2545; border: none;">
                                    <i class="bi bi-pencil-fill" style="font-size: 0.9rem;"></i>
                                </a>
                                
                                <a class="btn btn-danger btn-action" 
                                   href="dashboard.php?page=inventory&delete=<?php echo (int)$p['id']; ?>" 
                                   onclick="return confirm('¿Eliminar este producto?')" 
                                   title="Eliminar" style="background: #ef4444; border: none;">
                                    <i class="bi bi-trash3-fill" style="font-size: 0.9rem;"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php } 



    // -------------------- AGREGAR PRODUCTO --------------------
if($page == 'add_product'){
    // Obtener categorías para el select
    $catRes = $conn->query("SELECT id, name FROM categories ORDER BY name");

    if($_SERVER['REQUEST_METHOD'] == 'POST'){
        $name = $conn->real_escape_string($_POST['name'] ?? '');
        $desc = $conn->real_escape_string($_POST['description'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $stock = (int)($_POST['stock'] ?? 0);
        $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : "NULL";

        // 1. Manejo de Imagen Principal
        $img_name = null;
        if(isset($_FILES['image']) && !empty($_FILES['image']['name'])){
            $uploadDir = 'uploads/';
            if(!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            $img_name = time().'_'.basename($_FILES['image']['name']);
            if(!move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $img_name)){
                $img_name = null;
            }
        }

        // 2. Inserción del Producto
        $img_sql = $img_name ? "'".$conn->real_escape_string($img_name)."'" : "NULL";
        $sql = "INSERT INTO products (user_id, name, description, price, image, stock, category_id, created_at) 
                VALUES ($user_id, '$name', '$desc', $price, $img_sql, $stock, $category_id, NOW())";

        if($conn->query($sql)){
            $new_product_id = $conn->insert_id; // Obtenemos el ID generado

            // 3. Manejo de la Galería (Múltiples Imágenes)
            if(!empty($_FILES['gallery']['name'][0])){
                foreach($_FILES['gallery']['tmp_name'] as $key => $tmp_name){
                    if($_FILES['gallery']['error'][$key] == 0){
                        $g_name = time().'_gal_'.$key.'_'.basename($_FILES['gallery']['name'][$key]);
                        if(move_uploaded_file($tmp_name, 'uploads/'.$g_name)){
                            $conn->query("INSERT INTO product_images (product_id, image_path) VALUES ($new_product_id, '$g_name')");
                        }
                    }
                }
            }
            echo "<div class='alert alert-success shadow-sm'>¡Producto y galería agregados con éxito!</div>";
        } else {
            echo "<div class='alert alert-danger'>Error: ".htmlspecialchars($conn->error)."</div>";
        }
    }
    ?>

    <div class="card border-0 shadow-sm p-4" style="border-radius:15px;">
        <h3 class="fw-bold mb-4" style="color:#1B6392;">Nuevo Producto</h3>
        
        <form method="POST" enctype="multipart/form-data">
            <div class="row">
                <div class="col-md-8">
                    <label class="form-label fw-bold">Nombre del Producto</label>
                    <input class="form-control mb-3" type="text" name="name" placeholder="Ej: Laptop Gamer Pro" required>

                    <label class="form-label fw-bold">Descripción</label>
                    <textarea class="form-control mb-3" name="description" rows="4" placeholder="Detalla las características..."></textarea>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Precio ($)</label>
                            <input class="form-control mb-3" type="number" step="0.01" name="price" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Stock Inicial</label>
                            <input class="form-control mb-3" type="number" name="stock" min="0" value="0" required>
                        </div>
                    </div>

                    <label class="form-label fw-bold">Categoría</label>
                    <select class="form-control mb-3" name="category_id">
                        <option value="">Sin categoría</option>
                        <?php if($catRes) while($cat = $catRes->fetch_assoc()): ?>
                            <option value="<?php echo (int)$cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <div class="p-3 border rounded-3 bg-light mb-3">
                        <label class="form-label fw-bold">Imagen Principal</label>
                        <input class="form-control" type="file" name="image" accept="image/*" required>
                        <small class="text-muted">Esta es la imagen que aparecerá en el catálogo.</small>
                    </div>

                    <div class="p-3 border rounded-3 bg-white" style="border-style: dashed !important; border-width: 2px !important; border-color: #1B6392 !important;">
                        <label class="form-label fw-bold text-primary">Galería de Fotos</label>
                        <input class="form-control" type="file" name="gallery[]" multiple accept="image/*">
                        <small class="text-muted">Puedes seleccionar varias fotos a la vez para mostrar detalles.</small>
                    </div>
                </div>
            </div>

            <hr class="my-4">
            <button class="btn btn-lg w-100" style="background-color:#1B6392; color:white; border-radius:10px;">
                <i class="bi bi-plus-circle me-2"></i>Publicar Producto
            </button>
        </form>
    </div>
    <?php
}

    // -------------------- CLIENTES (lista + detalle) --------------------
    if($page === 'clients'){
        $view = $_GET['view'] ?? null;

        if($view !== null){
            // detalle por buyer id
            if(str_starts_with($view, 'id:')){
                $buyer_id = (int)substr($view,3);

                $stmt = $conn->prepare("
                    SELECT o.*, p.name AS product_name, p.price AS product_price, p.user_id AS seller_id
                    FROM orders o
                    LEFT JOIN products p ON o.product_id = p.id
                    WHERE o.buyer_id = ? AND p.user_id = ?
                    ORDER BY o.created_at DESC
                ");
                if($stmt){
                    $stmt->bind_param("ii", $buyer_id, $user_id);
                    $stmt->execute();
                    $resOrders = $stmt->get_result();
                } else {
                    $resOrders = false;
                }

                // buyer info (if user exists)
                $buyer = null;
                $bstmt = $conn->prepare("SELECT id, name, email FROM users WHERE id = ?");
                if($bstmt){
                    $bstmt->bind_param("i", $buyer_id);
                    $bstmt->execute();
                    $bres = $bstmt->get_result();
                    $buyer = $bres->fetch_assoc();
                    $bstmt->close();
                }
            } else {
                // no support for buyer_name fallback if your table doesn't have it
                $buyer = ['name' => urldecode(substr($view,5)), 'email' => '-'];
                $resOrders = false;
            }

            ?>
            <h3>Cliente — detalle</h3>
            <p>
                <strong>Nombre:</strong> <?php echo htmlspecialchars($buyer['name'] ?? '-'); ?><br>
                <strong>Email:</strong> <?php echo htmlspecialchars($buyer['email'] ?? '-'); ?><br>
            </p>

            <h5>Compras realizadas a tu negocio</h5>
            <?php if(!$resOrders || $resOrders->num_rows === 0): ?>
                <div class="alert alert-info">No hay compras de este cliente a tu negocio.</div>
                <a href="dashboard.php?page=clients" class="btn btn-secondary mt-2">Volver a clientes</a>
            <?php else: ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Cantidad</th>
                            <th>Total</th>
                            <th>Fecha</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php while($o = $resOrders->fetch_assoc()): 
                        $qty = isset($o['quantity']) ? (int)$o['quantity'] : 1;
                        if(isset($o['total_price']) && $o['total_price'] !== null){
                            $lineTotal = (float)$o['total_price'];
                        } else {
                            $lineTotal = (isset($o['product_price']) ? (float)$o['product_price'] : 0.0) * $qty;
                        }
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars($o['product_name'] ?? 'Producto eliminado'); ?></td>
                            <td><?php echo $qty; ?></td>
                            <td>$<?php echo number_format($lineTotal,2); ?></td>
                            <td><?php echo !empty($o['created_at']) ? date("d/m/Y H:i", strtotime($o['created_at'])) : '-'; ?></td>
                            <td><?php echo htmlspecialchars($o['status'] ?? 'pendiente'); ?></td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
                <a href="dashboard.php?page=clients" class="btn btn-secondary">Volver a clientes</a>
            <?php endif; ?>

            <?php
        } else {
            // listado de clientes por buyer_id (solo usuarios registrados)
            $sql = "
                SELECT 
                    o.buyer_id,
                    u.name AS buyer_user_name,
                    u.email AS buyer_email,
                    COUNT(*) AS purchases_count,
                    SUM(COALESCE(o.total_price, p.price * COALESCE(o.quantity,1), p.price)) AS total_spent,
                    MAX(o.created_at) AS last_purchase
                FROM orders o
                LEFT JOIN products p ON o.product_id = p.id
                LEFT JOIN users u ON o.buyer_id = u.id
                WHERE p.user_id = ?
                GROUP BY o.buyer_id, u.name, u.email
                ORDER BY last_purchase DESC
            ";
            $stmt = $conn->prepare($sql);
            if(!$stmt){
                echo "<div class='alert alert-danger'>Error en la consulta de clientes: " . htmlspecialchars($conn->error) . "</div>";
                $resClients = false;
            } else {
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $resClients = $stmt->get_result();
            }
            ?>
            <h3>Clientes</h3>
            <?php if(!$resClients || $resClients->num_rows === 0): ?>
                <div class="alert alert-info">Aún no tienes clientes que hayan comprado a tu negocio.</div>
            <?php else: ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Cliente</th>
                            <th>Email</th>
                            <th>Compras</th>
                            <th>Total gastado</th>
                            <th>Última compra</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php while($c = $resClients->fetch_assoc()):
                        $bid = (int)$c['buyer_id'];
                        if($bid > 0){
                            $viewParam = 'id:'.$bid;
                            $displayName = $c['buyer_user_name'] ?: 'Cliente #'.$bid;
                            $displayEmail = $c['buyer_email'] ?: '-';
                        } else {
                            $viewParam = '';
                            $displayName = 'Cliente anónimo';
                            $displayEmail = '-';
                        }
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars($displayName); ?></td>
                            <td><?php echo htmlspecialchars($displayEmail); ?></td>
                            <td><?php echo (int)$c['purchases_count']; ?></td>
                            <td>$<?php echo number_format((float)$c['total_spent'],2); ?></td>
                            <td><?php echo !empty($c['last_purchase']) ? date("d/m/Y H:i", strtotime($c['last_purchase'])) : '-'; ?></td>
                            <td>
                                <?php if($bid > 0): ?>
                                    <a href="dashboard.php?page=clients&view=id:<?php echo $bid; ?>" class="btn btn-sm btn-primary">Ver compras</a>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            <?php endif; ?>
            <?php
        }
    }


   // -------------------- EDITAR PRODUCTO --------------------
if($page == 'edit_product'){
    if(!isset($_GET['id']) || empty($_GET['id'])){
        echo "<div class='alert alert-warning shadow-sm'>No se especificó el ID del producto.</div>";
    } else {
        $pid = (int)$_GET['id'];

        // Obtener el producto (incluimos user_id por seguridad)
        $stmt = $conn->prepare("SELECT * FROM products WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $pid, $user_id);
        $stmt->execute();
        $res = $stmt->get_result();
        
        if($res->num_rows === 0){
            echo "<div class='alert alert-danger shadow-sm'>Producto no encontrado o no tienes permiso.</div>";
        } else {
            $prod = $res->fetch_assoc();

            // --- PROCESAMIENTO POST ---
            if($_SERVER['REQUEST_METHOD'] === 'POST'){
                $name = $conn->real_escape_string($_POST['name'] ?? '');
                $desc = $conn->real_escape_string($_POST['description'] ?? '');
                $price = (float)($_POST['price'] ?? 0);
                $stock = (int)($_POST['stock'] ?? 0);
                $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : "NULL";

                // 1. Imagen Principal
                $img_sql_part = "";
                if(isset($_FILES['image']) && !empty($_FILES['image']['name'])){
                    $img_name = time().'_main_'.basename($_FILES['image']['name']);
                    if(move_uploaded_file($_FILES['image']['tmp_name'], 'uploads/'.$img_name)){
                        $img_sql_part = ", image = '$img_name'";
                    }
                }

                // 2. Galería (Múltiples Imágenes)
                if(!empty($_FILES['gallery']['name'][0])){
                    foreach($_FILES['gallery']['tmp_name'] as $key => $tmp_name){
                        if($_FILES['gallery']['error'][$key] == 0){
                            $g_name = time().'_gal_'.$key.'_'.basename($_FILES['gallery']['name'][$key]);
                            if(move_uploaded_file($tmp_name, 'uploads/'.$g_name)){
                                $conn->query("INSERT INTO product_images (product_id, image_path) VALUES ($pid, '$g_name')");
                            }
                        }
                    }
                }

                // 3. Ejecutar Update
                $sql = "UPDATE products SET 
                        name = '$name', 
                        description = '$desc', 
                        price = $price, 
                        stock = $stock, 
                        category_id = $category_id 
                        $img_sql_part 
                        WHERE id = $pid AND user_id = $user_id";

                if($conn->query($sql)){
                    echo "<div class='alert alert-success shadow-sm'>¡Producto actualizado correctamente!</div>";
                    // Refrescamos los datos de $prod para que el formulario se actualice
                    $prod = $conn->query("SELECT * FROM products WHERE id=$pid")->fetch_assoc();
                } else {
                    echo "<div class='alert alert-danger'>Error: " . $conn->error . "</div>";
                }
            }

            // Consultas para la vista
            $cats = $conn->query("SELECT id, name FROM categories ORDER BY name");
            $gallery_res = $conn->query("SELECT * FROM product_images WHERE product_id = $pid");
            ?>

            <div class="card border-0 shadow-sm p-4" style="border-radius:15px;">
                <h3 class="fw-bold mb-4" style="color:#1B6392;">Editar Producto</h3>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="row g-4">
                        <div class="col-md-7">
                            <label class="form-label fw-bold">Nombre del Producto</label>
                            <input class="form-control mb-3" type="text" name="name" value="<?php echo htmlspecialchars($prod['name']); ?>" required>
                            
                            <label class="form-label fw-bold">Descripción</label>
                            <textarea class="form-control mb-3" name="description" rows="5"><?php echo htmlspecialchars($prod['description']); ?></textarea>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Precio ($)</label>
                                    <input class="form-control mb-3" type="number" step="0.01" name="price" value="<?php echo $prod['price']; ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Stock</label>
                                    <input class="form-control mb-3" type="number" name="stock" value="<?php echo $prod['stock']; ?>" required>
                                </div>
                            </div>

                            <label class="form-label fw-bold">Categoría</label>
                            <select class="form-select mb-3" name="category_id">
                                <option value="">Sin categoría</option>
                                <?php while($c = $cats->fetch_assoc()): ?>
                                    <option value="<?php echo $c['id']; ?>" <?php echo ($prod['category_id'] == $c['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($c['name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="col-md-5">
                            <div class="p-3 border rounded-3 mb-4 bg-light">
                                <label class="form-label fw-bold">Imagen Principal</label>
                                <?php if(!empty($prod['image'])): ?>
                                    <div class="mb-2 text-center">
                                        <img src="uploads/<?php echo $prod['image']; ?>" class="rounded border shadow-sm" style="max-height:150px;">
                                    </div>
                                <?php endif; ?>
                                <input class="form-control" type="file" name="image" accept="image/*">
                            </div>

                            <div class="p-3 border rounded-3 mb-4" style="border-style: dashed !important; border-width: 2px !important;">
                                <label class="form-label fw-bold text-primary">Subir a la Galería (Varios archivos)</label>
                                <input class="form-control" type="file" name="gallery[]" multiple accept="image/*">
                                <small class="text-muted">Puedes seleccionar varias fotos a la vez.</small>
                            </div>

                            <div class="gallery-preview d-flex flex-wrap gap-2">
                                <?php if($gallery_res->num_rows > 0): ?>
                                    <?php while($g = $gallery_res->fetch_assoc()): ?>
                                        <img src="uploads/<?php echo $g['image_path']; ?>" class="rounded shadow-sm" width="70" height="70" style="object-fit:cover;">
                                    <?php endwhile; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <hr class="my-4">
                    <button type="submit" class="btn btn-lg w-100" style="background-color:#1B6392; color:white; border-radius:10px;">
                        Actualizar Producto Completamente
                    </button>
                </form>
            </div>
            <?php
        }
        $stmt->close();
    }
}

    




if($page=='stats'){
echo "<h3>Estadísticas de tu tienda</h3>";

// ----------------- DATOS -----------------
$resOrders = $conn->query("SELECT COUNT(*) AS total_orders, SUM(COALESCE(total_price, price * COALESCE(quantity,1))) AS total_revenue 
                           FROM orders o 
                           LEFT JOIN products p ON o.product_id = p.id 
                           WHERE p.user_id = $user_id AND o.status='pagado'");
$ordersData = $resOrders ? $resOrders->fetch_assoc() : ['total_orders'=>0,'total_revenue'=>0];

$resProducts = $conn->query("SELECT SUM(COALESCE(quantity,1)) AS total_sold FROM orders o 
                             LEFT JOIN products p ON o.product_id = p.id 
                             WHERE p.user_id = $user_id AND o.status='pagado'");
$productsSold = $resProducts ? (int)$resProducts->fetch_assoc()['total_sold'] : 0;

$resClients = $conn->query("SELECT COUNT(DISTINCT buyer_id) AS unique_clients FROM orders o 
                            LEFT JOIN products p ON o.product_id = p.id 
                            WHERE p.user_id = $user_id AND o.status='pagado'");
$uniqueClients = $resClients ? (int)$resClients->fetch_assoc()['unique_clients'] : 0;

// Top productos
$resTopProducts = $conn->query("SELECT p.name, SUM(COALESCE(o.quantity,1)) AS sold_qty
                                FROM orders o
                                LEFT JOIN products p ON o.product_id = p.id
                                WHERE p.user_id = $user_id AND o.status='pagado'
                                GROUP BY p.id
                                ORDER BY sold_qty DESC
                                LIMIT 5");
$topProducts = [];
$topProductsQty = [];
if($resTopProducts){
    while($tp = $resTopProducts->fetch_assoc()){
        $topProducts[] = $tp['name'];
        $topProductsQty[] = (int)$tp['sold_qty'];
    }
}

// Últimas ventas (5)
$resLastSales = $conn->query("SELECT o.id, o.quantity, COALESCE(o.total_price, p.price * COALESCE(o.quantity,1)) AS total, o.created_at
                              FROM orders o
                              LEFT JOIN products p ON o.product_id = p.id
                              WHERE p.user_id = $user_id AND o.status='pagado'
                              ORDER BY o.created_at DESC
                              LIMIT 5");
$lastSalesDates = [];
$lastSalesTotals = [];
if($resLastSales){
    while($sale = $resLastSales->fetch_assoc()){
        $lastSalesDates[] = date("d/m", strtotime($sale['created_at']));
        $lastSalesTotals[] = (float)$sale['total'];
    }
}

// ----------------- CANVAS -----------------
echo "
<div class='row'>
    <div class='col-md-6 mb-4'>
        <canvas id='ordersChart'></canvas>
    </div>
    <div class='col-md-6 mb-4'>
        <canvas id='revenueChart'></canvas>
    </div>
    <div class='col-md-6 mb-4'>
        <canvas id='productsChart'></canvas>
    </div>
    <div class='col-md-6 mb-4'>
        <canvas id='clientsChart'></canvas>
    </div>
    <div class='col-md-6 mb-4'>
        <canvas id='topProductsChart'></canvas>
    </div>
    <div class='col-md-6 mb-4'>
        <canvas id='lastSalesChart'></canvas>
    </div>
</div>
";

// ----------------- CHARTJS -----------------
echo "
<script src='https://cdn.jsdelivr.net/npm/chart.js'></script>
<script>
    const ordersChart = new Chart(document.getElementById('ordersChart').getContext('2d'), {
        type: 'bar',
        data: {
            labels: ['Órdenes pagadas'],
            datasets: [{
                label: 'Órdenes',
                data: [".(int)$ordersData['total_orders']."],
                backgroundColor: 'rgba(54, 162, 235, 0.6)'
            }]
        },
        options: { responsive:true, plugins:{legend:{display:false}} }
    });

    const revenueChart = new Chart(document.getElementById('revenueChart').getContext('2d'), {
        type: 'bar',
        data: {
            labels: ['Ingresos totales'],
            datasets: [{
                label: 'Ingresos ($)',
                data: [".(float)$ordersData['total_revenue']."],
                backgroundColor: 'rgba(75, 192, 192, 0.6)'
            }]
        },
        options: { responsive:true, plugins:{legend:{display:false}} }
    });

    const productsChart = new Chart(document.getElementById('productsChart').getContext('2d'), {
        type: 'bar',
        data: {
            labels: ['Productos vendidos'],
            datasets: [{
                label: 'Cantidad',
                data: [".$productsSold."],
                backgroundColor: 'rgba(255, 206, 86, 0.6)'
            }]
        },
        options: { responsive:true, plugins:{legend:{display:false}} }
    });

    const clientsChart = new Chart(document.getElementById('clientsChart').getContext('2d'), {
        type: 'bar',
        data: {
            labels: ['Clientes únicos'],
            datasets: [{
                label: 'Cantidad',
                data: [".$uniqueClients."],
                backgroundColor: 'rgba(153, 102, 255, 0.6)'
            }]
        },
        options: { responsive:true, plugins:{legend:{display:false}} }
    });

    const topProductsChart = new Chart(document.getElementById('topProductsChart').getContext('2d'), {
        type: 'bar',
        data: {
            labels: ".json_encode($topProducts).",
            datasets: [{
                label: 'Productos vendidos',
                data: ".json_encode($topProductsQty).",
                backgroundColor: 'rgba(255, 99, 132, 0.6)'
            }]
        },
        options: { responsive:true }
    });

    const lastSalesChart = new Chart(document.getElementById('lastSalesChart').getContext('2d'), {
        type: 'line',
        data: {
            labels: ".json_encode($lastSalesDates).",
            datasets: [{
                label: 'Monto ventas ($)',
                data: ".json_encode($lastSalesTotals).",
                borderColor: 'rgba(54, 162, 235, 1)',
                backgroundColor: 'rgba(54, 162, 235, 0.2)',
                fill:true,
                tension:0.3
            }]
        },
        options: { responsive:true }
    });
</script>
";


}





 
if($page === 'orders'){

        if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['order_id'])){
            $action = $_POST['action'];
            $order_id = (int)$_POST['order_id'];

            $stmt = $conn->prepare("SELECT o.*, p.user_id AS seller_id, p.stock AS product_stock, u.id AS buyer_id 
                                    FROM orders o
                                    LEFT JOIN products p ON o.product_id = p.id
                                    LEFT JOIN users u ON o.buyer_id = u.id
                                    WHERE o.id = ?");
            $stmt->bind_param("i", $order_id);
            $stmt->execute();
            $order = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if(!$order || (int)$order['seller_id'] !== $user_id){
                $_SESSION['flash_error'] = "No tienes permiso para gestionar esta orden.";
            } else {
                $buyer_id = (int)$order['buyer_id'];
                
                if($action === 'approve'){
                    // --- VALIDACIÓN CRÍTICA DE FACTURA ---
                    if (empty($_FILES['invoice']['name'])) {
                        $_SESSION['flash_error'] = "⚠️ Error: Debes adjuntar la factura para poder aprobar el pedido.";
                    } else {
                        $qty = (int)$order['quantity'];
                        $product_id = (int)$order['product_id'];
                        
                        if($order['product_stock'] < $qty){
                            $_SESSION['flash_error'] = "Stock insuficiente.";
                        } else {
                            // Procesar archivo
                            $targetDir = __DIR__ . '/uploads/invoices/';
                            if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);
                            $ext = pathinfo($_FILES['invoice']['name'], PATHINFO_EXTENSION);
                            $invoice_name = 'inv_' . $order_id . '_' . time() . '.' . $ext;
                            
                            if (move_uploaded_file($_FILES['invoice']['tmp_name'], $targetDir . $invoice_name)) {
                                $conn->begin_transaction();
                                $upd1 = $conn->query("UPDATE products SET stock = stock - $qty WHERE id = $product_id");
                                $upd2 = $conn->query("UPDATE orders SET status='pagado', invoice_pdf = '$invoice_name' WHERE id = $order_id");

                                if($upd1 && $upd2){
                                    $conn->commit();
                                    $_SESSION['flash_success'] = "¡Pedido aprobado y factura enviada!";
                                    $conn->query("INSERT INTO notifications (user_id, message, created_at, read_status) VALUES ($buyer_id, 'Tu pago ha sido aprobado. Ya puedes descargar tu factura.', NOW(), 0)");
                                } else {
                                    $conn->rollback();
                                    $_SESSION['flash_error'] = "Error en la base de datos.";
                                }
                            } else {
                                $_SESSION['flash_error'] = "Error al subir el archivo al servidor.";
                            }
                        }
                    }
                } elseif($action === 'reject'){
                    $stmt2 = $conn->prepare("UPDATE orders SET status='rechazado' WHERE id = ?");
                    $stmt2->bind_param("i", $order_id);
                    if($stmt2->execute()){
                        $_SESSION['flash_success'] = "Pedido rechazado.";
                        $conn->query("INSERT INTO notifications (user_id, message, created_at, read_status) VALUES ($buyer_id, 'Tu pago fue rechazado por el vendedor.', NOW(), 0)");
                    }
                    $stmt2->close();
                }
            }
            header("Location: dashboard.php?page=orders");
            exit;
        }

        // --- CONSULTA (Mantenemos igual) ---
        $stmt = $conn->prepare("SELECT o.*, p.name AS product_name, u.name AS buyer_name FROM orders o 
                                LEFT JOIN products p ON o.product_id = p.id 
                                LEFT JOIN users u ON o.buyer_id = u.id 
                                WHERE p.user_id = ? ORDER BY o.created_at DESC");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $ordersRes = $stmt->get_result();
    ?>

    <style>
        .table-container { background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.08); }
        .invoice-upload { position: relative; overflow: hidden; cursor: pointer; border: 2px dashed #dee2e6; transition: 0.3s; }
        .invoice-upload:hover { border-color: #0d6efd; background: #f8f9fa; }
        .invoice-upload input[type=file] { position: absolute; left: 0; top: 0; opacity: 0; cursor: pointer; width: 100%; height: 100%; }
        .badge-status { padding: 6px 12px; border-radius: 30px; font-weight: 500; font-size: 0.85rem; }
    </style>

    <div class="mb-4">
        <h3 class="fw-bold m-0 text-dark"><i class="bi bi- receipt me-2 text-primary"></i>Panel de Ventas</h3>
        <p class="text-muted small">Aprueba pedidos adjuntando la factura correspondiente.</p>
    </div>

    <?php
    if(!empty($_SESSION['flash_error'])){ echo "<div class='alert alert-danger shadow-sm border-0'><i class='bi bi-exclamation-circle me-2'></i>".$_SESSION['flash_error']."</div>"; unset($_SESSION['flash_error']); }
    if(!empty($_SESSION['flash_success'])){ echo "<div class='alert alert-success shadow-sm border-0'><i class='bi bi-check-circle me-2'></i>".$_SESSION['flash_success']."</div>"; unset($_SESSION['flash_success']); }
    ?>

    <div class="table-container">
        <table class="table table-hover mb-0 align-middle">
            <thead class="bg-light">
                <tr class="text-secondary small text-uppercase">
                    <th class="ps-4">ID</th>
                    <th>Producto</th>
                    <th>Cliente</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if($ordersRes->num_rows === 0): ?>
                    <tr><td colspan="5" class="text-center py-5 text-muted">No hay pedidos registrados.</td></tr>
                <?php else: while($order = $ordersRes->fetch_assoc()): ?>
                    <tr>
                        <td class="ps-4 fw-bold">#<?= $order['id'] ?></td>
                        <td><?= htmlspecialchars($order['product_name']) ?></td>
                        <td><span class="text-muted"><?= htmlspecialchars($order['buyer_name']) ?></span></td>
                        <td>
                            <?php 
                                $statusClass = $order['status'] === 'pagado' ? 'bg-success text-white' : ($order['status'] === 'rechazado' ? 'bg-danger text-white' : 'bg-warning text-dark');
                                echo "<span class='badge badge-status $statusClass'>".ucfirst($order['status'])."</span>";
                            ?>
                        </td>
                        <td style="width: 320px;" class="pe-4 py-3">
                            <?php if($order['status'] !== 'pagado' && $order['status'] !== 'rechazado'): ?>
                                <form method="POST" enctype="multipart/form-data" class="bg-white p-3 rounded-3 border shadow-sm">
                                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                    
                                    <div class="invoice-upload text-center mb-3 rounded p-2">
                                        <div id="icon-<?= $order['id'] ?>"><i class="bi bi-file-earmark-pdf fs-4 text-primary"></i></div>
                                        <small class="d-block text-primary fw-bold" id="label-<?= $order['id'] ?>">Subir Factura Obligatoria</small>
                                        <input type="file" name="invoice" required onchange="updateFileLabel(this, <?= $order['id'] ?>)">
                                    </div>

                                    <div class="d-flex gap-2">
                                        <button type="submit" name="action" value="approve" class="btn btn-primary btn-sm flex-grow-1 shadow-sm">
                                            Aprobar Pedido
                                        </button>
                                        <button type="submit" name="action" value="reject" class="btn btn-outline-secondary btn-sm" onclick="return confirm('¿Rechazar pedido?')">
                                            Rechazar
                                        </button>
                                    </div>
                                </form>
                            <?php else: ?>
                                <div class="text-center">
                                    <?php if(!empty($order['invoice_pdf'])): ?>
                                        <a href="uploads/invoices/<?= $order['invoice_pdf'] ?>" target="_blank" class="btn btn-sm btn-light border w-100">
                                            <i class="bi bi-eye me-1"></i> Ver Factura
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted small">Sin acciones pendientes</span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; endif; ?>
            </tbody>
        </table>
    </div>

    <script>
    function updateFileLabel(input, id) {
        const label = document.getElementById('label-' + id);
        const icon = document.getElementById('icon-' + id);
        if (input.files && input.files[0]) {
            label.innerText = "Archivo listo";
            label.classList.replace('text-primary', 'text-success');
            icon.innerHTML = '<i class="bi bi-check-circle-fill fs-4 text-success"></i>';
        }
    }
    </script>
    <?php
    }?>


    
<script>
// Vista previa para el Avatar
document.querySelector('input[name="profile_image"]').onchange = function(evt) {
    const [file] = this.files;
    if (file) {
        document.querySelector('.rounded-circle.shadow').src = URL.createObjectURL(file);
    }
};

// Vista previa para el Banner
document.querySelector('input[name="profile_banner"]').onchange = function(evt) {
    const [file] = this.files;
    if (file) {
        const bannerDiv = document.querySelector('div[style*="background: url"]');
        bannerDiv.style.backgroundImage = `url(${URL.createObjectURL(file)})`;
    }
};
</script>




  </div>
</div>


<?php include "inc/welcome_modal.php"; ?>

<?php
include "inc/footer.php";
ob_end_flush(); // 🔹 envía todo el contenido al navegador
?>

