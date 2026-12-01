<?php
// inc/header.php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
// Variables de búsqueda
$search_raw = $_GET['search'] ?? '';
$category_raw = $_GET['category'] ?? '';
$category_id = is_numeric($category_raw) ? (int)$category_raw : null;

// Obtener categorías
if(isset($conn)) {
    $catsRes = $conn->query("SELECT id, name FROM categories ORDER BY name");
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Marketplace</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&family=Manrope:wght@200..800&family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap" rel="stylesheet">
  
  <style>
    /* Navbar Base */
    nav#mainNavbar {
        position: relative;
        width: 100%;
        z-index: 999;
        background-color: #1B6392;
        transition: all 0.28s ease;
        padding: 5px 0;
    }

    .nav-link
    {
        color: #fff !important;
    }

    nav#mainNavbar.sticky {
        position: fixed; top: 0; left: 0; right: 0;
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
        z-index: 9999;
        background: rgba(11,37,69,0.95);
        backdrop-filter: blur(6px);
    }

    nav#mainNavbar.sticky a.nav-link, 
    nav#mainNavbar.sticky .navbar-brand img {
        color: #fff !important;
    }

    /* BUSCADOR: Forzamos el diseño para que ignore el display:block de tu style.css */
    .search-container-custom {
        display: flex !important;
        background: #f1f3f5;
        border-radius: 50px;
        padding: 2px 5px 2px 15px;
        margin: 0 15px;
        flex-grow: 1;
        max-width: 450px;
        align-items: center;
        border: 1px solid #e9ecef;
    }

    .search-container-custom input {
        border: none !important;
        background: transparent !important;
        box-shadow: none !important;
        flex-grow: 1 !important;
        font-size: 14px !important;
        padding: 8px !important;
        display: inline-block !important;
        width: auto !important;
        margin: 0 !important;
    }

    .search-container-custom select {
        border: none !important;
        border-left: 1px solid #ccc !important;
        background: transparent !important;
        font-size: 13px !important;
        padding: 0 10px !important;
        cursor: pointer;
        display: inline-block !important;
        width: auto !important;
        height: 30px !important;
        margin: 0 !important;
    }

    .search-btn-custom {
        background: #0d6efd !important;
        color: white !important;
        border-radius: 50% !important;
        width: 34px !important;
        height: 34px !important;
        border: none !important;
        display: flex !important;
        align-items: center;
        justify-content: center;
        padding: 0 !important;
        margin: 0 !important;
    }

    /* Avatares y otros */
    .nav-avatar { width:34px; height:34px; border-radius:50%; object-fit:cover; margin-right:8px; }
    .notification-badge { background:#ef4444; color:#fff; font-size:0.7rem; padding:2px 5px; border-radius:50%; position:absolute; top:5px; right:15px;text-align: center;
    width: 20px;
    height: 20px; }
    #navbar-placeholder { display: none; height: 0; }
    #navbar-placeholder.active { display: block; }

    @media(max-width: 991px) {
        .search-container-custom { order: 3; margin: 10px 0; max-width: 100%; width: 100%; }
    }
  </style>
</head>
<body>
<?php
// Lógica de Avatar y Notificaciones
$avatarUrl = 'img/avatar.jpg'; // Imagen por defecto

if(isset($_SESSION['user_id']) && isset($conn)){
    $user_id = (int)$_SESSION['user_id'];

    // Consultamos los datos actualizados del usuario
    $stmtUser = $conn->prepare("SELECT profile_image, name FROM users WHERE id = ?");
    $stmtUser->bind_param("i", $user_id);
    $stmtUser->execute();
    $userData = $stmtUser->get_result()->fetch_assoc();

    if($userData) {
        $_SESSION['name'] = $userData['name']; 
        
        if(!empty($userData['profile_image'])){
            // Extraemos solo el nombre del archivo
            $nombre_archivo = basename($userData['profile_image']);
            
            // CONSTRUCCIÓN CORREGIDA: Agregamos la barra / después de avatars
            $ruta_posible = 'uploads/avatars/' . $nombre_archivo;

            // Verificamos la ruta física subiendo un nivel (../) desde inc/
            if(file_exists(__DIR__ . '/../' . $ruta_posible)) {
                $avatarUrl = $ruta_posible;
            } 
            // Segunda verificación por si la ruta en BD ya es completa y correcta
            else if (file_exists(__DIR__ . '/../' . $userData['profile_image'])) {
                $avatarUrl = $userData['profile_image'];
            }
        }
    }
    $stmtUser->close();

    // Notificaciones (Mantenemos tu lógica original)
    $cntRes = $conn->query("SELECT COUNT(*) as c FROM notifications WHERE user_id=$user_id AND read_status=0");
    $newCount = ($cntRes) ? (int)$cntRes->fetch_assoc()['c'] : 0;
    $notifRes = $conn->query("SELECT * FROM notifications WHERE user_id=$user_id ORDER BY created_at DESC LIMIT 5");
}
?>

<nav class="navbar navbar-expand-lg" id="mainNavbar">
  <div class="container">
    <a class="navbar-brand" href="index.php">
      <img src="img/logo1.png" alt="Logo" style="height:70px;">
    </a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavContent">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="mainNavContent">
      
      <form class="search-container-custom" method="GET" action="index.php">
          <input type="text" name="search" placeholder="Buscar productos..." value="<?= htmlspecialchars($search_raw) ?>">
          <select name="category">
              <option value="">Categorías</option>
              <?php if(isset($catsRes)): while($cat = $catsRes->fetch_assoc()): ?>
                  <option value="<?= $cat['id'] ?>" <?= ($category_id == $cat['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat['name']) ?>
                  </option>
              <?php endwhile; endif; ?>
          </select>
          <button type="submit" class="search-btn-custom">
              <i class="fa-solid fa-magnifying-glass"></i>
          </button>
      </form>

      <ul class="navbar-nav ms-auto align-items-center">

      <!-- Indicador Tasa BCV -->
<?php if(isset($BCV_RATE)): ?>
<li class="nav-item me-2 d-flex align-items-center">
    <span class="badge rounded-pill bg-warning text-dark fw-semibold px-3 py-2" style="font-size: 0.78rem;" title="Tasa de cambio oficial aplicada">
        <i class="fa-solid fa-arrows-rotate me-1"></i> BCV: Bs. <?= number_format($BCV_RATE, 2, ',', '.') ?>
    </span>
</li>
<?php endif; ?>

        <li class="nav-item"><a class="nav-link" href="index.php">Inicio</a></li>
        
        <?php $cartCount = (isset($_SESSION['cart'])) ? array_sum($_SESSION['cart']) : 0; ?>
        <li class="nav-item me-2">
            <a class="nav-link" href="cart.php">
                <i class="fa-solid fa-cart-shopping"></i> (<?= $cartCount ?>)
            </a>
        </li>

        <?php if(isset($_SESSION['user_id'])): ?>
            <li class="nav-item dropdown me-2">
              <a class="nav-link dropdown-toggle" href="#" id="notifDrop" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="fa-regular fa-bell"></i>
                <?php if($newCount > 0): ?><span class="notification-badge"><?= $newCount ?></span><?php endif; ?>
              </a>
              <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0" aria-labelledby="notifDrop" style="max-height: 350px; overflow-y: auto;">
    <?php if(isset($notifRes) && $notifRes->num_rows > 0): while($n = $notifRes->fetch_assoc()): 
        // Verificamos si la notificación tiene un link guardado, si no, se queda en '#'
        $enlaceNotif = !empty($n['link']) ? $n['link'] : '#';
    ?>
        <li>
            <a class="dropdown-item small border-bottom py-2 text-wrap" href="<?= htmlspecialchars($enlaceNotif) ?>" style="width: 280px; white-space: normal;">
                <div class="d-flex align-items-start">
                    <i class="fa-solid fa-circle-exclamation text-danger mt-1 me-2" style="font-size: 0.7rem;"></i>
                    <div>
                        <?= htmlspecialchars($n['message']) ?>
                        <div class="text-muted" style="font-size: 0.7rem;"><?= date("d/m/Y H:i", strtotime($n['created_at'])) ?></div>
                    </div>
                </div>
            </a>
        </li>
    <?php endwhile; else: ?>
        <li class="dropdown-item text-muted text-center py-3">No hay notificaciones</li>
    <?php endif; ?>
</ul>
            </li>

            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="userDrop" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                <img src="<?= htmlspecialchars($avatarUrl) ?>" class="nav-avatar">
                <span><?= htmlspecialchars($_SESSION['name']) ?></span>
              </a>
              <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDrop">
                <?php if($_SESSION['role'] === 'admin'): ?>
                    <li><a class="dropdown-item" href="admin_dashboard.php">Mi Panel</a></li>
                    <li><a class="dropdown-item" href="my_orders.php">Mis Ordenes</a></li>
                <?php elseif($_SESSION['role'] === 'vendedor'): ?>
                    <li><a class="dropdown-item" href="dashboard.php">Mi Panel</a></li>
                    <li><a class="dropdown-item" href="my_orders.php">Mis Ordenes</a></li>
                <?php else: ?>
                    <li><a class="dropdown-item" href="profile.php">Mi Perfil</a></li>
                    <li><a class="dropdown-item" href="my_orders.php">Mis Ordenes</a></li>
                <?php endif; ?>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-danger" href="logout.php">Cerrar Sesión</a></li>
              </ul>
            </li>
        <?php else: ?>
            <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
            <li class="nav-item"><a class="btn btn-primary btn-sm ms-2" href="register.php" style="width:auto !important; color:white !important;">Registro</a></li>
        <?php endif; ?>
      </ul>

      <!-- Botón Modo Oscuro -->
        <li class="nav-item me-3 d-flex align-items-center">
            <button id="theme-toggle" class="btn btn-sm btn-outline-light" style="border-radius: 20px;" title="Cambiar tema">
                <i class="fa-solid fa-moon" id="theme-icon"></i>
            </button>
        </li>

    </div>
  </div>
</nav>

<div id="navbar-placeholder"></div>

<script>
  // Script para el Sticky Navbar
  const navbar = document.getElementById('mainNavbar');
  const placeholder = document.getElementById('navbar-placeholder');
  window.addEventListener('scroll', () => {
      if(window.scrollY > 60){
          navbar.classList.add('sticky');
          placeholder.style.height = navbar.offsetHeight + 'px';
          placeholder.classList.add('active');
      } else {
          navbar.classList.remove('sticky');
          placeholder.classList.remove('active');
          placeholder.style.height = '0';
      }
  });

  document.addEventListener('DOMContentLoaded', function() {
      var dropdownElementList = [].slice.call(document.querySelectorAll('.dropdown-toggle'))
      var dropdownList = dropdownElementList.map(function (dropdownToggleEl) {
        return new bootstrap.Dropdown(dropdownToggleEl)
      });
  });

  // Script para Modo Oscuro (Mantiene la preferencia guardada)
  const themeToggleBtn = document.getElementById('theme-toggle');
  const themeIcon = document.getElementById('theme-icon');
  const htmlElement = document.documentElement;

  // Cargar tema guardado en localStorage o por defecto 'light'
  const savedTheme = localStorage.getItem('theme') || 'light';
  htmlElement.setAttribute('data-bs-theme', savedTheme);
  updateIcon(savedTheme);

  themeToggleBtn.addEventListener('click', () => {
      const currentTheme = htmlElement.getAttribute('data-bs-theme');
      const newTheme = currentTheme === 'light' ? 'dark' : 'light';
      htmlElement.setAttribute('data-bs-theme', newTheme);
      localStorage.setItem('theme', newTheme); // Guarda para no perderlo al navegar
      updateIcon(newTheme);
  });

  function updateIcon(theme) {
      if(theme === 'dark') {
          themeIcon.classList.remove('fa-moon');
          themeIcon.classList.add('fa-sun');
          themeToggleBtn.classList.replace('btn-outline-light', 'btn-outline-warning');
      } else {
          themeIcon.classList.remove('fa-sun');
          themeIcon.classList.add('fa-moon');
          themeToggleBtn.classList.replace('btn-outline-warning', 'btn-outline-light');
      }
  }
</script>