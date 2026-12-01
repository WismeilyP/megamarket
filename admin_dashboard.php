<?php
// admin_dashboard.php
session_start();
include "db.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != "admin"){
    header("Location: login.php");
    exit;
}

$page = $_GET['page'] ?? 'dashboard';

// --- LÓGICA DE ELIMINACIÓN (USUARIOS Y PRODUCTOS) ---
if(isset($_GET['delete_user'])){
    $id = (int)$_GET['delete_user'];
    $conn->query("DELETE o FROM orders o INNER JOIN products p ON o.product_id = p.id WHERE p.user_id=$id");
    $conn->query("DELETE FROM products WHERE user_id=$id");
    $conn->query("DELETE FROM users WHERE id=$id");
    header("Location: admin_dashboard.php?page=" . ($_GET['from'] ?? 'users'));
    exit;
}

if(isset($_GET['delete_product'])){
    $pid = (int)$_GET['delete_product'];
    $conn->query("DELETE FROM products WHERE id=$pid");
    header("Location: admin_dashboard.php?page=products");
    exit;
}

// --- LÓGICA: ACCIONES DE MENSAJES ---
if(isset($_GET['delete_msg'])){
    $mid = (int)$_GET['delete_msg'];
    $conn->query("DELETE FROM admin_messages WHERE id=$mid");
    header("Location: admin_dashboard.php?page=messages");
    exit;
}

if(isset($_GET['read_msg'])){
    $mid = (int)$_GET['read_msg'];
    $conn->query("UPDATE admin_messages SET status='leído' WHERE id=$mid");
    header("Location: admin_dashboard.php?page=messages");
    exit;
}

// --- ACTUALIZAR TASA BCV ---
// --- ACTUALIZAR O SINCRONIZAR TASA BCV ---
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sync_bcv_now'])){
    $liveRate = fetchLiveBcvRate();
    if($liveRate !== null){
        $stmtRate = $conn->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('bcv_rate', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()");
        $rateStr = number_format($liveRate, 2, '.', '');
        $stmtRate->bind_param("s", $rateStr);
        $stmtRate->execute();
        $stmtRate->close();
        header("Location: admin_dashboard.php?page=dashboard&rate_updated=api");
        exit;
    }
    header("Location: admin_dashboard.php?page=dashboard&rate_error=1");
    exit;
}

if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_bcv_rate'])){
    $new_rate = (float)str_replace(',', '.', $_POST['bcv_rate']);
    if($new_rate > 0){
        $stmtRate = $conn->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('bcv_rate', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()");
        $rateStr = number_format($new_rate, 2, '.', '');
        $stmtRate->bind_param("s", $rateStr);
        $stmtRate->execute();
        $stmtRate->close();
    }
    header("Location: admin_dashboard.php?page=dashboard&rate_updated=1");
    exit;
}

/**
 * FUNCIÓN DE AYUDA PARA LIMPIAR RUTAS DE IMÁGENES
 * @param string $ruta_sucia Ruta desde la DB
 * @param string $tipo 'product' o 'avatar'
 */
function limpiarRutaImagen($ruta_sucia, $tipo = 'product') {
    $default = ($tipo === 'avatar') ? 'img/avatar.jpg' : 'uploads/default_product.png';
    
    if (empty($ruta_sucia)) return $default;
    
    // Extraer solo el nombre del archivo (evita problemas de rutas de Windows)
    $nombre_archivo = basename($ruta_sucia);
    
    // Definir carpetas posibles
    $carpeta = ($tipo === 'avatar') ? 'uploads/avatars/' : 'uploads/';
    $ruta_final = $carpeta . $nombre_archivo;

    // Verificar si el archivo existe físicamente
    if (file_exists(__DIR__ . '/' . $ruta_final)) {
        return $ruta_final;
    } 
    // Si no existe con la ruta construida, probar la ruta original (limpiando barras)
    $ruta_original_limpia = str_replace(['\\', 'C:/xampp/htdocs/marketplace/'], ['/', ''], $ruta_sucia);
    if (file_exists(__DIR__ . '/' . $ruta_original_limpia)) {
        return $ruta_original_limpia;
    }

    return $default;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Marketplace | Panel de Control</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root { --sidebar-width: 250px; }
        body { background-color: #f8f9fa; }
        .sidebar { width: var(--sidebar-width); background: #212529; min-height: 100vh; position: fixed; transition: all 0.3s; z-index: 1000; }
        .sidebar-link { color: #adb5bd; transition: 0.2s; border-radius: 5px; margin-bottom: 5px; border: none !important; }
        .sidebar-link:hover, .sidebar-link.active { background: #343a40 !important; color: #fff !important; }
        .card { border: none; border-radius: 12px; box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075); }
        .stat-icon { font-size: 2rem; opacity: 0.3; }
        .img-preview-sm { width: 45px; height: 45px; object-fit: cover; border-radius: 5px; border: 1px solid #dee2e6; }
        .main-content { margin-left: var(--sidebar-width); flex: 1; width: calc(100% - var(--sidebar-width)); }
        .badge-msg { font-size: 0.7rem; vertical-align: middle; }
    </style>
</head>
<body>
<div class="d-flex">
    <div class="sidebar p-3 shadow text-white">
        <h4 class="text-center mb-4 border-bottom pb-3">Admin Panel</h4>
        <div class="nav flex-column nav-pills">
            <a href="?page=dashboard" class="nav-link sidebar-link <?php if($page=='dashboard') echo 'active'; ?>">
                <i class="bi bi-speedometer2 me-2"></i> Inicio
            </a>
            <a href="?page=users" class="nav-link sidebar-link <?php if($page=='users') echo 'active'; ?>">
                <i class="bi bi-people me-2"></i> Usuarios
            </a>
            <a href="?page=sellers" class="nav-link sidebar-link <?php if($page=='sellers') echo 'active'; ?>">
                <i class="bi bi-shop me-2"></i> Vendedores
            </a>
            <a href="?page=products" class="nav-link sidebar-link <?php if($page=='products') echo 'active'; ?>">
                <i class="bi bi-box-seam me-2"></i> Productos
            </a>
            <a href="?page=messages" class="nav-link sidebar-link <?php if($page=='messages') echo 'active'; ?>">
                <i class="bi bi-envelope me-2"></i> Mensajes
                <?php 
                $unread_res = $conn->query("SELECT COUNT(*) FROM admin_messages WHERE status='no leído'");
                $unread = $unread_res ? $unread_res->fetch_row()[0] : 0;
                if($unread > 0): ?>
                    <span class="badge bg-danger rounded-pill badge-msg ms-1"><?php echo $unread; ?></span>
                <?php endif; ?>
            </a>
            <a href="?page=stats" class="nav-link sidebar-link <?php if($page=='stats') echo 'active'; ?>">
                <i class="bi bi-bar-chart me-2"></i> Estadísticas
            </a>
            <hr>
            <a href="index.php" class="nav-link sidebar-link text-info">
                <i class="bi bi-house-door me-2"></i> Ver Marketplace
            </a>
            <a href="logout.php" class="nav-link sidebar-link text-danger">
                <i class="bi bi-box-arrow-right me-2"></i> Cerrar sesión
            </a>
        </div>
    </div>

    <div class="main-content p-4">
        <?php
        // ---------------- DASHBOARD ----------------
        if($page=='dashboard'){
            $stats = [
                ['Clientes', "SELECT COUNT(*) FROM users WHERE role='cliente'", 'bi-people', 'text-primary'],
                ['Vendedores', "SELECT COUNT(*) FROM users WHERE role='vendedor'", 'bi-shop', 'text-success'],
                ['Productos', "SELECT COUNT(*) FROM products", 'bi-box-seam', 'text-warning'],
                ['Mensajes Nuevos', "SELECT COUNT(*) FROM admin_messages WHERE status='no leído'", 'bi-envelope-exclamation', 'text-danger']
            ];
            ?>
            <h3 class="mb-4">Resumen General</h3>
            <div class="row g-4">
                <?php foreach($stats as $s): 
                    $res = $conn->query($s[1]);
                    $count = $res ? $res->fetch_row()[0] : 0; ?>
                    <div class="col-md-3">
                        <div class="card p-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted mb-1"><?php echo $s[0]; ?></h6>
                                    <h2 class="mb-0"><?php echo $count; ?></h2>
                                </div>
                                <i class="bi <?php echo $s[2] . ' ' . $s[3]; ?> stat-icon"></i>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="card p-4 mt-4 shadow-sm" style="max-width: 450px;">
                <h5 class="fw-bold mb-2"><i class="bi bi-currency-exchange text-primary me-2"></i>Tasa de Cambio (BCV)</h5>
                <p class="text-muted small mb-3">Actualiza el valor del dólar en Bolívares para recalcular todos los precios de la tienda automáticamente.</p>
                <?php if(isset($_GET['rate_updated'])): ?>
                    <div class="alert alert-success py-2 small">Tasa BCV actualizada correctamente.</div>
                <?php endif; ?>
                <form method="POST" class="d-flex gap-2">
                    <div class="input-group">
                        <span class="input-group-text fw-bold">Bs.</span>
                        <input type="number" step="0.01" min="1" name="bcv_rate" class="form-control" value="<?php echo htmlspecialchars($BCV_RATE); ?>" required>
                    </div>
                    <button type="submit" name="update_bcv_rate" class="btn btn-primary fw-bold px-4">Guardar</button>
                </form>
                <form method="POST" class="mt-2">
                    <button type="submit" name="sync_bcv_now" class="btn btn-outline-success btn-sm w-100 fw-semibold">
                        <i class="bi bi-arrow-repeat me-1"></i> Sincronizar tasa oficial BCV en vivo
                    </button>
                </form>
                
            </div>
        <?php }

        // ---------------- USUARIOS ----------------
        if($page=='users'){
            $users = $conn->query("SELECT id, name, email, created_at FROM users WHERE role='cliente' ORDER BY created_at DESC");
            ?>
            <h3 class="mb-4">Gestión de Usuarios</h3>
            <div class="card shadow-sm">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>ID</th><th>Nombre</th><th>Email</th><th>Registro</th><th>Acciones</th></tr>
                        </thead>
                        <tbody>
                            <?php while($u = $users->fetch_assoc()): ?>
                            <tr>
                                <td>#<?php echo $u['id']; ?></td>
                                <td><?php echo htmlspecialchars($u['name']); ?></td>
                                <td><?php echo htmlspecialchars($u['email']); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($u['created_at'])); ?></td>
                                <td>
                                    <a href="?delete_user=<?php echo $u['id']; ?>&from=users" class="btn btn-sm btn-outline-danger" onclick="return confirm('¿Eliminar usuario?')">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php }

        // ---------------- VENDEDORES ----------------
        if($page=='sellers'){
            if(isset($_POST['add_seller'])){
                $name = $conn->real_escape_string($_POST['name']);
                $email = $conn->real_escape_string($_POST['email']);
                $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $b_name = $conn->real_escape_string($_POST['business_name']);
                
                $image_path = "uploads/avatars/default_shop.png";
                if(!empty($_FILES['image']['name'])){
                    $target_dir = "uploads/avatars/";
                    if(!is_dir($target_dir)) mkdir($target_dir, 0777, true);
                    $file_ext = pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION);
                    $file_name = "shop_" . time() . "." . $file_ext;
                    $image_path = $target_dir . $file_name;
                    move_uploaded_file($_FILES["image"]["tmp_name"], $image_path);
                }

                $checkEmail = $conn->query("SELECT id FROM users WHERE email='$email'");
                if($checkEmail->num_rows > 0){
                    echo "<div class='alert alert-danger'>El email ya está registrado.</div>";
                } else {
                    $sql = "INSERT INTO users (name, email, password, role, business_name, profile_image) 
                            VALUES ('$name', '$email', '$pass', 'vendedor', '$b_name', '$image_path')";
                    if($conn->query($sql)) echo "<div class='alert alert-success'>Vendedor creado con éxito.</div>";
                }
            }
            $sellers = $conn->query("SELECT * FROM users WHERE role='vendedor' ORDER BY created_at DESC");
            ?>
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3>Gestión de Vendedores</h3>
                <button class="btn btn-dark" data-bs-toggle="modal" data-bs-target="#modalAddSeller">
                    <i class="bi bi-plus-circle me-2"></i>Nuevo Vendedor
                </button>
            </div>
            <div class="card shadow-sm">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Logo</th><th>Negocio</th><th>Responsable</th><th>Email</th><th>Acciones</th></tr>
                        </thead>
                        <tbody>
                            <?php while($s = $sellers->fetch_assoc()): 
                                // Cambio aquí: usamos 'avatar' como segundo parámetro
                                $foto_seller = limpiarRutaImagen($s['profile_image'], 'avatar');
                            ?>
                            <tr>
                                <td><img src="<?php echo $foto_seller; ?>" class="img-preview-sm" onerror="this.src='img/avatar.jpg'"></td>
                                <td><strong><?php echo htmlspecialchars($s['business_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($s['name']); ?></td>
                                <td><?php echo htmlspecialchars($s['email']); ?></td>
                                <td>
                                    <a href="?page=sellers&view=<?php echo $s['id']; ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                                    <a href="?delete_user=<?php echo $s['id']; ?>&from=sellers" class="btn btn-sm btn-outline-danger" onclick="return confirm('¿Eliminar vendedor?')"><i class="bi bi-trash"></i></a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="modal fade" id="modalAddSeller" tabindex="-1">
                <div class="modal-dialog">
                    <form action="?page=sellers" method="POST" enctype="multipart/form-data" class="modal-content">
                        <div class="modal-header"><h5 class="modal-title">Registrar Vendedor</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                        <div class="modal-body">
                            <div class="mb-3"><label class="form-label">Logo</label><input type="file" name="image" class="form-control" accept="image/*"></div>
                            <div class="mb-3"><label class="form-label">Negocio</label><input type="text" name="business_name" class="form-control" required></div>
                            <div class="mb-3"><label class="form-label">Responsable</label><input type="text" name="name" class="form-control" required></div>
                            <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required></div>
                            <div class="mb-3"><label class="form-label">Contraseña</label><input type="password" name="password" class="form-control" required></div>
                        </div>
                        <div class="modal-footer"><button type="submit" name="add_seller" class="btn btn-dark w-100">Guardar</button></div>
                    </form>
                </div>
            </div>

            <?php if(isset($_GET['view'])): 
                $vid = (int)$_GET['view'];
                $prods = $conn->query("SELECT * FROM products WHERE user_id=$vid");
            ?>
                <div class="mt-4 p-4 bg-white rounded shadow-sm border">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5>Productos del Vendedor (ID: <?php echo $vid; ?>)</h5>
                        <a href="?page=sellers" class="btn btn-sm btn-secondary">Cerrar</a>
                    </div>
                    <table class="table table-sm">
                        <thead><tr><th>Imagen</th><th>Producto</th><th>Precio</th><th>Stock</th></tr></thead>
                        <tbody>
                            <?php while($p=$prods->fetch_assoc()): 
                                $foto_p = limpiarRutaImagen($p['image'], 'product'); 
                            ?>
                            <tr>
                                <td><img src="<?php echo $foto_p; ?>?v=<?php echo time(); ?>" class="img-preview-sm" onerror="this.src='uploads/default_product.png'"></td>
                                <td><?php echo htmlspecialchars($p['name']); ?></td>
                                <td>$<?php echo number_format($p['price'], 2); ?></td>
                                <td><?php echo $p['stock']; ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; 
        }

        // ---------------- PRODUCTOS ----------------
        if($page=='products'){
            $products = $conn->query("SELECT p.*, u.business_name FROM products p LEFT JOIN users u ON p.user_id = u.id ORDER BY p.created_at DESC");
            ?>
            <h3 class="mb-4">Gestión de Inventario</h3>
            <div class="card shadow-sm">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Imagen</th><th>Producto</th><th>Vendedor</th><th>Precio</th><th>Stock</th><th>Acciones</th></tr>
                        </thead>
                        <tbody>
                            <?php while($p = $products->fetch_assoc()): 
                                $foto_final = limpiarRutaImagen($p['image'], 'product');
                            ?>
                            <tr>
                               
  <td>
    <?php 
        // 1. Extraemos el nombre usando la variable correcta del bucle ($p)
        $rawImg = trim($p['image'] ?? ''); 
        
        // 2. Filtro inteligente: ¿Es URL externa o archivo local?
        $imgSrc = !empty($rawImg) 
            ? (str_starts_with($rawImg, 'http') ? $rawImg : 'uploads/' . ltrim($rawImg, '/')) 
            : 'https://via.placeholder.com/50?text=Sin+Foto';
    ?>
    <img src="<?php echo htmlspecialchars($imgSrc); ?>" 
         class="img-preview-sm shadow-sm" 
         style="width: 50px; height: 50px; object-fit: cover; border-radius: 8px;"
         onerror="this.src='https://via.placeholder.com/50?text=Error'">
</td>
                                <td><?php echo htmlspecialchars($p['name']); ?></td>
                                <td><span class="badge bg-secondary"><?php echo htmlspecialchars($p['business_name'] ?? 'S/V'); ?></span></td>
                                <td>$<?php echo number_format($p['price'], 2); ?></td>
                                <td><?php echo $p['stock']; ?></td>
                                <td>
                                    <a href="?delete_product=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('¿Eliminar?')">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php }

        // ---------------- MENSAJES ----------------
        if($page=='messages'){
            $messages = $conn->query("SELECT * FROM admin_messages ORDER BY created_at DESC");
            ?>
            <h3 class="mb-4">Mensajes de Contacto</h3>
            <div class="card shadow-sm">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Estado</th><th>Remitente</th><th>Asunto</th><th>Fecha</th><th>Acciones</th></tr>
                        </thead>
                        <tbody>
                            <?php while($m = $messages->fetch_assoc()): ?>
                            <tr class="<?php echo ($m['status'] == 'no leído') ? 'fw-bold border-start border-danger border-4' : 'text-muted'; ?>">
                                <td>
                                    <?php if($m['status'] == 'no leído'): ?>
                                        <span class="badge bg-danger">Nuevo</span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-dark border">Leído</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($m['name']); ?><br>
                                    <small class="text-muted"><i class="bi bi-envelope"></i> <?php echo htmlspecialchars($m['email']); ?></small><br>
                                    <small class="text-primary"><i class="bi bi-telephone"></i> <?php echo htmlspecialchars($m['phone'] ?? 'No provisto'); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($m['subject']); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($m['created_at'])); ?></td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalMsg<?php echo $m['id']; ?>">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    <a href="?delete_msg=<?php echo $m['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('¿Eliminar mensaje?')">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            
                            <div class="modal fade" id="modalMsg<?php echo $m['id']; ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content text-dark fw-normal"> <div class="modal-header">
                                            <h5 class="modal-title">Mensaje de <?php echo htmlspecialchars($m['name']); ?></h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <p><strong>Asunto:</strong> <?php echo htmlspecialchars($m['subject']); ?></p>
                                            <p><strong>Email:</strong> <?php echo htmlspecialchars($m['email']); ?></p>
                                            <p><strong>Teléfono:</strong> <?php echo htmlspecialchars($m['phone'] ?? 'No provisto'); ?></p>
                                            <hr>
                                            <p><strong>Mensaje:</strong></p>
                                            <p style="white-space: pre-wrap;"><?php echo htmlspecialchars($m['message']); ?></p>
                                        </div>
                                        <div class="modal-footer">
                                            <?php if($m['status'] == 'no leído'): ?>
                                                <a href="?read_msg=<?php echo $m['id']; ?>" class="btn btn-success">Marcar como leído</a>
                                            <?php endif; ?>
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php } 

        // ---------------- ESTADÍSTICAS ----------------
        if($page=='stats'){
            $months = []; $ordersData = [];
            for($i = 5; $i >= 0; $i--){
                $m_date = new DateTime("first day of -$i months");
                $ym = $m_date->format('Y-m');
                $months[] = $m_date->format('M Y');
                $start = $ym . "-01 00:00:00";
                $end = (new DateTime($ym . "-01"))->modify('+1 month')->format('Y-m-01 00:00:00');
                $res_orders = $conn->query("SELECT COUNT(*) FROM orders WHERE created_at >= '$start' AND created_at < '$end'");
                $ordersData[] = (int)($res_orders ? $res_orders->fetch_row()[0] : 0);
            }
            ?>
            <h3 class="mb-4">Análisis de Datos</h3>
            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="card p-4">
                        <h5>Órdenes Mensuales</h5>
                        <canvas id="ordersChart" height="250"></canvas>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="card p-4">
                        <h5>Tipos de Usuario</h5>
                        <canvas id="usersChart"></canvas>
                    </div>
                </div>
            </div>
            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
            <script>
            document.addEventListener('DOMContentLoaded', function(){
                new Chart(document.getElementById('ordersChart'), {
                    type: 'line',
                    data: {
                        labels: <?php echo json_encode($months); ?>,
                        datasets: [{ label: 'Órdenes', data: <?php echo json_encode($ordersData); ?>, borderColor: '#0d6efd', tension: 0.3, fill: true, backgroundColor: 'rgba(13, 110, 253, 0.1)' }]
                    }
                });
                new Chart(document.getElementById('usersChart'), {
                    type: 'doughnut',
                    data: {
                        labels: ['Clientes', 'Vendedores'],
                        datasets: [{
                            data: [
                                <?php echo $conn->query("SELECT COUNT(*) FROM users WHERE role='cliente'")->fetch_row()[0]; ?>,
                                <?php echo $conn->query("SELECT COUNT(*) FROM users WHERE role='vendedor'")->fetch_row()[0]; ?>
                            ],
                            backgroundColor: ['#0d6efd', '#198754']
                        }]
                    }
                });
            });
            </script>
        <?php } ?>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<?php 
if(file_exists("inc/welcome_modal.php")) include "inc/welcome_modal.php"; 
?>
</body>
</html>