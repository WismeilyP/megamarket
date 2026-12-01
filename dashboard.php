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



/* =========================================
   ADAPTACIÓN DARK MODE PARA EL DASHBOARD
   ========================================= */

/* Fondo general del panel y contenedor principal */
[data-bs-theme="dark"] .dashboard-wrap {
    background-color: #121212 !important;
}

[data-bs-theme="dark"] .main-panel {
    background-color: #121212 !important;
    color: #f8f9fa !important;
}

/* Tarjetas principales del dashboard (Bienvenida, Estadísticas, Inventario, etc.) */
[data-bs-theme="dark"] .dashboard-wrap .card {
    background-color: #1e1e1e !important;
    border: 1px solid #333 !important;
    color: #f8f9fa !important;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.5) !important;
}

[data-bs-theme="dark"] .dashboard-wrap .card h3,
[data-bs-theme="dark"] .dashboard-wrap .card h5,
[data-bs-theme="dark"] .dashboard-wrap .card h2 {
    color: #f8f9fa !important;
}

[data-bs-theme="dark"] .dashboard-wrap .card .text-muted {
    color: #adb5bd !important;
}

/* Tablas dentro del Dashboard (Inventario, Clientes, Pedidos) */
[data-bs-theme="dark"] .dashboard-wrap .table {
    color: #f8f9fa !important;
    border-color: #333 !important;
}

[data-bs-theme="dark"] .dashboard-wrap .table thead,
[data-bs-theme="dark"] .dashboard-wrap .table .table-light {
    background-color: #2b2b2b !important;
    color: #adb5bd !important;
}

[data-bs-theme="dark"] .dashboard-wrap .table thead th {
    color: #adb5bd !important;
    border-color: #333 !important;
}

[data-bs-theme="dark"] .dashboard-wrap .table td, 
[data-bs-theme="dark"] .dashboard-wrap .table th {
    border-color: #333 !important;
    background-color: #1e1e1e !important;
}

[data-bs-theme="dark"] .dashboard-wrap .table tbody tr:hover {
    background-color: #2b2b2b !important;
}

[data-bs-theme="dark"] .dashboard-wrap .table .fw-semibold {
    color: #f8f9fa !important;
}

/* Cajas de subida de archivos (Galería, Facturas en Pedidos) */
[data-bs-theme="dark"] .dashboard-wrap .bg-light,
[data-bs-theme="dark"] .dashboard-wrap .bg-white {
    background-color: #2b2b2b !important;
    color: #f8f9fa !important;
    border-color: #444 !important;
}

[data-bs-theme="dark"] .dashboard-wrap .invoice-upload {
    background-color: #2b2b2b !important;
    border-color: #444 !important;
}

[data-bs-theme="dark"] .dashboard-wrap .invoice-upload:hover {
    background-color: #383838 !important;
    border-color: #0d6efd !important;
}

/* Formularios, Inputs y Selects dentro del Dashboard */
[data-bs-theme="dark"] .dashboard-wrap .form-control,
[data-bs-theme="dark"] .dashboard-wrap .form-select {
    background-color: #2b2b2b !important;
    border-color: #444 !important;
    color: #f8f9fa !important;
}

[data-bs-theme="dark"] .dashboard-wrap .form-control:focus,
[data-bs-theme="dark"] .dashboard-wrap .form-select:focus {
    background-color: #2b2b2b !important;
    color: #f8f9fa !important;
    border-color: #0d6efd !important;
    box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25) !important;
}

[data-bs-theme="dark"] .dashboard-wrap .form-label {
    color: #f8f9fa !important;
}

/* Contenedores de tablas específicas en Pedidos */
[data-bs-theme="dark"] .table-container {
    background-color: #1e1e1e !important;
    border: 1px solid #333 !important;
}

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
    <?php 
        $rawImg = trim($p['image'] ?? '');
        // Si empieza con http es externa (Unsplash), si no, asume que es local (uploads/)
        $imgSrc = !empty($rawImg) ? (str_starts_with($rawImg, 'http') ? $rawImg : 'uploads/' . ltrim($rawImg, '/')) : '';
    ?>
    
    <?php if(!empty($imgSrc)): ?>
        <img src="<?php echo htmlspecialchars($imgSrc); ?>" class="product-img shadow-sm" style="width:50px; height:50px; object-fit:cover; border-radius:8px;" alt="Producto">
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
// ----------------- CHARTJS (Efectos Modernos) -----------------
echo "
<script src='https://cdn.jsdelivr.net/npm/chart.js'></script>
<script>
    // 1. Opciones globales para fuente y color limpio
    Chart.defaults.font.family = \"'Inter', 'Segoe UI', sans-serif\";
    Chart.defaults.color = '#64748b';
    Chart.defaults.scale.grid.color = '#f1f5f9';
    
    // 2. Función para crear el gradiente premium
    function getGradient(ctx, colorStart, colorEnd) {
        let gradient = ctx.createLinearGradient(0, 0, 0, 300);
        gradient.addColorStop(0, colorStart);
        gradient.addColorStop(1, colorEnd);
        return gradient;
    }

    const ctxOrders = document.getElementById('ordersChart').getContext('2d');
    new Chart(ctxOrders, {
        type: 'bar',
        data: {
            labels: ['Órdenes pagadas'],
            datasets: [{
                label: 'Órdenes',
                data: [".(int)$ordersData['total_orders']."],
                backgroundColor: getGradient(ctxOrders, 'rgba(56, 189, 248, 1)', 'rgba(2, 132, 199, 1)'),
                borderRadius: 15,
                barThickness: 40
            }]
        },
        options: { responsive:true, plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true, grid:{display:false}}, x:{grid:{display:false}}} }
    });

    const ctxRev = document.getElementById('revenueChart').getContext('2d');
    new Chart(ctxRev, {
        type: 'bar',
        data: {
            labels: ['Ingresos totales'],
            datasets: [{
                label: 'Ingresos ($)',
                data: [".(float)$ordersData['total_revenue']."],
                backgroundColor: getGradient(ctxRev, 'rgba(52, 211, 153, 1)', 'rgba(5, 150, 105, 1)'),
                borderRadius: 15,
                barThickness: 40
            }]
        },
        options: { responsive:true, plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true, grid:{display:false}}, x:{grid:{display:false}}} }
    });

    const ctxProd = document.getElementById('productsChart').getContext('2d');
    new Chart(ctxProd, {
        type: 'bar',
        data: {
            labels: ['Productos vendidos'],
            datasets: [{
                label: 'Cantidad',
                data: [".$productsSold."],
                backgroundColor: getGradient(ctxProd, 'rgba(251, 191, 36, 1)', 'rgba(217, 119, 6, 1)'),
                borderRadius: 15,
                barThickness: 40
            }]
        },
        options: { responsive:true, plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true, grid:{display:false}}, x:{grid:{display:false}}} }
    });

    const ctxCli = document.getElementById('clientsChart').getContext('2d');
    new Chart(ctxCli, {
        type: 'bar',
        data: {
            labels: ['Clientes únicos'],
            datasets: [{
                label: 'Cantidad',
                data: [".$uniqueClients."],
                backgroundColor: getGradient(ctxCli, 'rgba(167, 139, 250, 1)', 'rgba(109, 40, 217, 1)'),
                borderRadius: 15,
                barThickness: 40
            }]
        },
        options: { responsive:true, plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true, grid:{display:false}}, x:{grid:{display:false}}} }
    });

    // 3. Gráfico Circular (Doughnut Moderno) - Top Productos
    const ctxTop = document.getElementById('topProductsChart').getContext('2d');
    new Chart(ctxTop, {
        type: 'doughnut',
        data: {
            labels: ".json_encode($topProducts).",
            datasets: [{
                data: ".json_encode($topProductsQty).",
                backgroundColor: ['#3b82f6', '#8b5cf6', '#ec4899', '#f59e0b', '#10b981'],
                borderWidth: 0,
                borderRadius: 8,
                hoverOffset: 12
            }]
        },
        options: {
            responsive: true,
            cutout: '75%', // Hace el anillo más delgado
            plugins: {
                legend: { position: 'right', labels: { usePointStyle: true, padding: 15 } },
                title: { display: true, text: 'Top 5 Productos (Cant.)', font: {size: 14}, color: '#334155' }
            }
        }
    });

    // 4. Gráfico Efecto Montaña (Area Line) - Últimas Ventas
    const ctxSales = document.getElementById('lastSalesChart').getContext('2d');
    new Chart(ctxSales, {
        type: 'line',
        data: {
            labels: ".json_encode($lastSalesDates).",
            datasets: [{
                label: 'Ventas ($)',
                data: ".json_encode($lastSalesTotals).",
                borderColor: '#6366f1',
                backgroundColor: getGradient(ctxSales, 'rgba(99, 102, 241, 0.4)', 'rgba(99, 102, 241, 0.0)'), // Degradado hacia abajo
                fill: true, // Esto crea el efecto montaña
                tension: 0.4, // Suaviza la línea (curva en lugar de picos)
                pointBackgroundColor: '#ffffff',
                pointBorderColor: '#6366f1',
                pointBorderWidth: 2,
                pointRadius: 4,
                pointHoverRadius: 6
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false },
                title: { display: true, text: 'Monto Últimas 5 Ventas ($)', font: {size: 14}, color: '#334155' }
            },
            scales: {
                y: { beginAtZero: true, grid: { borderDash: [5, 5] } },
                x: { grid: { display: false } }
            }
        }
    });
</script>
";


}





 
if($page === 'orders'){

        // Procesamiento POST de aprobación o rechazo
        if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['order_id'])){
            $action = $_POST['action'];
            $order_id = (int)$_POST['order_id'];
            $reason = trim($_POST['rejection_reason'] ?? 'Pago rechazado por el comercio.');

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
                    // --- VALIDACIÓN DE FACTURA SOLO AL APROBAR ---
                    if (empty($_FILES['invoice']['name'])) {
                        $_SESSION['flash_error'] = "⚠️ Debes adjuntar la factura obligatoriamente para aprobar el pedido.";
                    } else {
                        $qty = (int)$order['quantity'];
                        $product_id = (int)$order['product_id'];
                        
                        if($order['product_stock'] < $qty){
                            $_SESSION['flash_error'] = "Stock insuficiente para aprobar este producto.";
                        } else {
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
                                    $_SESSION['flash_success'] = "¡Pedido aprobado y factura enviada con éxito!";
                                    $conn->query("INSERT INTO notifications (user_id, message, created_at, read_status) VALUES ($buyer_id, 'Tu pago ha sido aprobado. Ya puedes descargar tu factura.', NOW(), 0)");
                                } else {
                                    $conn->rollback();
                                    $_SESSION['flash_error'] = "Error interno en la base de datos.";
                                }
                            } else {
                                $_SESSION['flash_error'] = "Error al subir el archivo de factura.";
                            }
                        }
                    }
                } elseif($action === 'reject'){
    // --- PROCESO DE RECHAZO CON MOTIVO OPCIONAL ---
    
    $stmt2 = $conn->prepare("UPDATE orders SET status='rechazado' WHERE id = ?");
    $stmt2->bind_param("i", $order_id);
    if($stmt2->execute()){
        $_SESSION['flash_success'] = "El pedido ha sido rechazado correctamente.";
        $notifMsg = "Tu pago fue rechazado. Motivo: " . $reason;
        
        // Obtenemos el ID de la tienda (vendedor actual) para armar el enlace directo a su perfil
        $seller_id = (int)$_SESSION['user_id'];
        $store_link = "seller_profile.php?id=" . $seller_id;
        
        // Insertamos el mensaje y el enlace directamente en la tabla de notificaciones
        $conn->query("INSERT INTO notifications (user_id, message, link, created_at, read_status) 
                      VALUES ($buyer_id, '".$conn->real_escape_string($notifMsg)."', '$store_link', NOW(), 0)");
    }
    $stmt2->close();
                }
            }
            header("Location: dashboard.php?page=orders");
            exit;
        }

        // --- CONSULTA AMPLIADA ---
        $stmt = $conn->prepare("SELECT o.*, p.name AS product_name, p.price AS product_price, 
                                u.name AS buyer_name, u.email AS buyer_email, u.phone AS buyer_phone, u.cedula AS buyer_cedula, u.address AS buyer_address 
                                FROM orders o 
                                LEFT JOIN products p ON o.product_id = p.id 
                                LEFT JOIN users u ON o.buyer_id = u.id 
                                WHERE p.user_id = ? ORDER BY o.created_at DESC");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $ordersRes = $stmt->get_result();
    ?>

    <style>
        .orders-table-container { background: #fff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.05); }
        .proof-thumb { width: 55px; height: 55px; object-fit: cover; border-radius: 8px; cursor: pointer; transition: 0.2s; border: 1px solid #dee2e6; }
        .proof-thumb:hover { transform: scale(1.08); border-color: #0d6efd; }
        .invoice-upload-box { position: relative; overflow: hidden; cursor: pointer; border: 2px dashed #cbd5e1; border-radius: 10px; background: #f8fafc; padding: 10px; text-align: center; transition: 0.3s; }
        .invoice-upload-box:hover { border-color: #0d6efd; background: #f0f7ff; }
        .invoice-upload-box input[type=file] { position: absolute; inset: 0; opacity: 0; cursor: pointer; width: 100%; height: 100%; }
        .client-info-box { font-size: 0.85rem; background: #f8fafc; padding: 10px; border-radius: 10px; border: 1px solid #f1f5f9; }
        
        [data-bs-theme="dark"] .orders-table-container { background: #1e1e1e !important; border: 1px solid #333; }
        [data-bs-theme="dark"] .client-info-box { background: #2b2b2b !important; border-color: #444 !important; color: #cbd5e1 !important; }
        [data-bs-theme="dark"] .invoice-upload-box { background: #2b2b2b !important; border-color: #444 !important; }
    </style>

    <div class="mb-4 d-flex justify-content-between align-items-center">
        <div>
            <h3 class="fw-bold m-0 text-dark"><i class="bi bi-receipt me-2 text-primary"></i>Panel de Ventas y Pedidos</h3>
            <p class="text-muted small m-0">Gestiona las aprobaciones con sus facturas o rechaza pagos dejando notas a tus clientes.</p>
        </div>
    </div>

    <?php
    if(!empty($_SESSION['flash_error'])){ echo "<div class='alert alert-danger shadow-sm border-0 mb-4'><i class='bi bi-exclamation-triangle-fill me-2'></i>".$_SESSION['flash_error']."</div>"; unset($_SESSION['flash_error']); }
    if(!empty($_SESSION['flash_success'])){ echo "<div class='alert alert-success shadow-sm border-0 mb-4'><i class='bi bi-check-circle-fill me-2'></i>".$_SESSION['flash_success']."</div>"; unset($_SESSION['flash_success']); }
    ?>

    <div class="orders-table-container">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr class="text-secondary small text-uppercase">
                        <th class="ps-4">ID / Fecha</th>
                        <th>Producto / Cant.</th>
                        <th>Información del Cliente</th>
                        <th>Comprobante</th>
                        <th>Estado</th>
                        <th class="text-center pe-4">Acciones de Gestión</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($ordersRes->num_rows === 0): ?>
                        <tr><td colspan="6" class="text-center py-5 text-muted">No hay pedidos registrados en tu tienda.</td></tr>
                    <?php else: while($order = $ordersRes->fetch_assoc()): 
                        $totalLine = !empty($order['total_price']) ? (float)$order['total_price'] : ((float)$order['product_price'] * (int)$order['quantity']);
                    ?>
                        <tr>
                            <!-- ID y Fecha -->
                            <td class="ps-4">
                                <span class="fw-bold text-primary">#<?= $order['id'] ?></span>
                                <div class="text-muted" style="font-size: 0.75rem;"><?= date("d/m/Y H:i", strtotime($order['created_at'])) ?></div>
                            </td>

                            <!-- Producto -->
                            <td>
                                <span class="fw-semibold d-block text-dark"><?= htmlspecialchars($order['product_name']) ?></span>
                                <span class="badge bg-secondary-subtle text-secondary small">Cant: x<?= (int)$order['quantity'] ?></span>
                                <span class="text-success fw-bold small d-block">$<?= number_format($totalLine, 2) ?></span>
                            </td>

                            <!-- Información del Cliente -->
                            <td style="min-width: 220px;">
                                <div class="client-info-box">
                                    <div class="fw-bold text-dark mb-1"><i class="bi bi-person-fill me-1 text-primary"></i><?= htmlspecialchars($order['buyer_name'] ?? 'Cliente Anónimo') ?></div>
                                    <div class="text-muted small"><i class="bi bi-envelope me-1"></i><?= htmlspecialchars($order['buyer_email'] ?? 'S/C') ?></div>
                                    <div class="text-muted small"><i class="bi bi-phone me-1"></i><?= htmlspecialchars($order['buyer_phone'] ?? 'No registrado') ?></div>
                                    <div class="text-muted small"><i class="bi bi-card-heading me-1"></i>Cédula: <?= htmlspecialchars($order['buyer_cedula'] ?? 'No registrada') ?></div>
                                </div>
                            </td>

                            <!-- Comprobante -->
                            <td>
                                <?php if(!empty($order['payment_proof'])): ?>
                                    <img src="uploads/payments/<?= htmlspecialchars($order['payment_proof']) ?>" 
                                         class="proof-thumb shadow-sm" 
                                         alt="Comprobante" 
                                         data-bs-toggle="modal" 
                                         data-bs-target="#proofModal<?= $order['id'] ?>"
                                         title="Haz clic para ver en grande">
                                    
                                    <div class="modal fade" id="proofModal<?= $order['id'] ?>" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered modal-lg">
                                            <div class="modal-content border-0 shadow-lg" style="border-radius: 15px;">
                                                <div class="modal-header border-0 pb-0">
                                                    <h5 class="modal-title fw-bold">Comprobante de Pago - Pedido #<?= $order['id'] ?></h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body text-center p-4">
                                                    <?php if(pathinfo($order['payment_proof'], PATHINFO_EXTENSION) === 'pdf'): ?>
                                                        <a href="uploads/payments/<?= $order['payment_proof'] ?>" target="_blank" class="btn btn-primary">Abrir PDF en pestaña nueva</a>
                                                    <?php else: ?>
                                                        <img src="uploads/payments/<?= htmlspecialchars($order['payment_proof']) ?>" class="img-fluid rounded shadow" style="max-height: 70vh;">
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <span class="badge bg-warning-subtle text-warning small">Sin comprobante</span>
                                <?php endif; ?>
                            </td>

                            <!-- Estado -->
                            <td>
                                <?php 
                                    $st = $order['status'];
                                    echo "<span class='badge px-3 py-2 rounded-pill fw-bold text-uppercase ".match($st){'pagado'=>'bg-success text-white','rechazado'=>'bg-danger text-white',default=>'bg-warning text-dark'}."' style='font-size: 0.7rem;'>".str_replace('_', ' ', $st)."</span>";
                                ?>
                            </td>

                            <!-- Acciones separadas (Aprobar con factura vs Rechazar con nota) -->
                            <td style="width: 290px;" class="pe-4 py-3">
                                <?php if($st !== 'pagado' && $st !== 'rechazado'): ?>
                                    
                                    <!-- 1. Formulario exclusivo para APROBAR (pide factura obligatoria) -->
                                    <form method="POST" enctype="multipart/form-data" class="bg-light p-2 rounded-3 border shadow-sm mb-2">
                                        <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                        <input type="hidden" name="action" value="approve">
                                        
                                        <div class="invoice-upload-box mb-2" id="uploadBox-<?= $order['id'] ?>">
                                            <div id="icon-<?= $order['id'] ?>"><i class="bi bi-file-earmark-pdf fs-5 text-primary"></i></div>
                                            <span class="d-block text-primary fw-bold small" id="label-<?= $order['id'] ?>">Subir Factura para Aprobar</span>
                                            <input type="file" name="invoice" required accept="image/*,.pdf" onchange="updateFileLabel(this, <?= $order['id'] ?>)">
                                        </div>

                                        <button type="submit" class="btn btn-success btn-sm w-100 fw-bold shadow-sm">
                                            <i class="bi bi-check-lg me-1"></i> Aprobar Pedido
                                        </button>
                                    </form>

                                    <!-- 2. Formulario exclusivo para RECHAZAR (con motivo opcional, sin factura) -->
                                    <button type="button" class="btn btn-outline-danger btn-sm w-100" data-bs-toggle="modal" data-bs-target="#rejectModal<?= $order['id'] ?>">
                                        <i class="bi bi-x-lg me-1"></i> Rechazar Pedido
                                    </button>

                                    <!-- Modal de Rechazo con Nota Personalizada -->
                                    <div class="modal fade" id="rejectModal<?= $order['id'] ?>" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content border-0 shadow-lg" style="border-radius: 15px;">
                                                <form method="POST">
                                                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                                    <input type="hidden" name="action" value="reject">
                                                    
                                                    <div class="modal-header border-0 pb-0">
                                                        <h5 class="modal-title fw-bold text-danger"><i class="bi bi-exclamation-octagon me-2"></i>Rechazar Pedido #<?= $order['id'] ?></h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                    </div>
                                                    <div class="modal-body text-start">
                                                        <p class="text-muted small">Indícale al cliente el motivo por el cual estás rechazando este pago. Esta nota le llegará en su notificación.</p>
                                                        <div class="mb-3">
                                                            <label class="form-label fw-bold small">Motivo del rechazo:</label>
                                                            <textarea name="rejection_reason" class="form-control" rows="3" placeholder="Ej: El monto transferido no coincide con el total de la compra o el comprobante está ilegible..." required>El pago no pudo ser verificado en nuestra cuenta bancaria.</textarea>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer border-0 pt-0">
                                                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                                                        <button type="submit" class="btn btn-danger btn-sm fw-bold px-3">Confirmar Rechazo</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>

                                <?php else: ?>
                                    <div class="text-center">
                                        <?php if(!empty($order['invoice_pdf'])): ?>
                                            <a href="uploads/invoices/<?= $order['invoice_pdf'] ?>" target="_blank" class="btn btn-sm btn-outline-primary w-100 fw-semibold mb-1">
                                                <i class="bi bi-file-earmark-text me-1"></i> Ver Factura Emitida
                                            </a>
                                        <?php endif; ?>
                                        <small class="text-muted d-block font-monospace" style="font-size: 0.75rem;">Proceso finalizado</small>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
    function updateFileLabel(input, id) {
        const label = document.getElementById('label-' + id);
        const icon = document.getElementById('icon-' + id);
        const box = document.getElementById('uploadBox-' + id);
        if (input.files && input.files[0]) {
            label.innerText = "¡Factura lista!";
            label.className = "d-block text-success fw-bold small";
            icon.innerHTML = '<i class="bi bi-check-circle-fill fs-5 text-success"></i>';
            box.style.borderColor = '#198754';
            box.style.background = '#fcfdef';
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

