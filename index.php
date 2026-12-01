<?php
include "db.php";
include "inc/header.php";

$search_raw = $_GET['search'] ?? '';
$search = $conn->real_escape_string(trim($search_raw));
$category_raw = $_GET['category'] ?? '';
$category_id = is_numeric($category_raw) && (int)$category_raw > 0 ? (int)$category_raw : null;

$catsRes = $conn->query("SELECT id, name FROM categories ORDER BY name");

$where = "1=1";
if($search !== ''){
    $like = "%".$search."%";
    $where .= " AND (p.name LIKE '".$conn->real_escape_string($like)."' OR p.description LIKE '".$conn->real_escape_string($like)."')";
}
if($category_id !== null){
    $where .= " AND p.category_id = ".(int)$category_id;
}

$sql = "SELECT p.*, u.business_name, c.name AS category_name
        FROM products p
        JOIN users u ON p.user_id = u.id
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE $where
        ORDER BY p.created_at DESC";

$products = $conn->query($sql);
?>

<style>
    /* =========================================
       ESTILOS PROFESIONALES INDEX & SECCIÓN OFERTAS
       ========================================= */
    .hero-container { padding: 30px 0; }
    .main-carousel { border-radius: 12px; overflow: hidden; height: 428px; box-shadow: 0 8px 25px rgba(0,0,0,0.06); }
    .carousel-item { background-size: cover; background-position: center; position: relative; height: 430px; }
    .carousel-caption-custom { 
        position: absolute; top: 50%; left: 8%; transform: translateY(-50%); 
        text-align: left; color: #ffffff;
        display: flex !important;
        flex-direction: row !important;
        align-items: center;
        height: 100% !important;
    }
    .carousel-caption-custom h5 { font-size: 14px; color: #2DA5F3; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; }
    .carousel-caption-custom h2 { font-size: 42px; font-weight: 700; margin: 10px 0; line-height: 1.2; }
    .carousel-caption-custom p { font-size: 16px; color: #ffffffc8; margin-bottom: 20px; }
    
    .promo-card { 
        border-radius: 12px; overflow: hidden; height: 205px; 
        position: relative; transition: transform 0.3s ease, box-shadow 0.3s ease; margin-bottom: 18px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.04);
    }
    .promo-card:hover { transform: translateY(-5px); box-shadow: 0 8px 25px rgba(0,0,0,0.1); }
    .promo-card img { width: 100%; height: 100%; object-fit: cover; }
    .promo-content { position: absolute; top: 25px; left: 25px; z-index: 2; }
    .promo-badge { background: #EFD33D; color: #000; padding: 4px 12px; font-weight: 700; border-radius: 4px; font-size: 12px; }
    
    .btn-orange { background-color: #FA8232; color: white; padding: 10px 22px; font-weight: 600; border: none; border-radius: 6px; transition: 0.2s; }
    .btn-orange:hover { background-color: #e0712a; color: white; }
    
    .img-banner-hero { height: 380px !important; object-fit: contain; }
    .div-derecha-hero { position: absolute; bottom: 0px; top: auto; right: 20px; left: auto; }

    .features-section { background: #fff; padding: 20px 0 40px 0; transition: background 0.3s; }
    .features-border { border: 1px solid #E4E7E9; border-radius: 12px; padding: 25px 15px; background: #fff; box-shadow: 0 4px 20px rgba(0,0,0,0.02); }
    .feature-item { display: flex; align-items: center; padding: 0 10px; }
    .feature-item i { font-size: 28px; color: #0b2545; margin-right: 15px; }
    .feature-text h6 { margin-bottom: 2px; font-weight: 600; font-size: 14px; text-transform: uppercase; color: #191C1F; }
    .feature-text p { margin-bottom: 0; font-size: 12px; color: #77878F; }
    
    @media (min-width: 992px) {
        .feature-item:not(:last-child) { border-right: 1px solid #E4E7E9; }
    }
    
    .productos-card { background: #F8F9FA; border: 1px solid #eee; padding: 1rem; border-radius: 14px; transition: transform 0.2s, box-shadow 0.2s; }
    .productos-card:hover { transform: translateY(-4px); box-shadow: 0 10px 25px rgba(0,0,0,0.08); }

    .promo-banner { background-color: #0b2545; color: #fff; padding: 10px 0; font-size: 13px; }
    .promo-highlight { color: #f3d431; font-weight: 700; font-size: 15px; }

    /* SECCIÓN DE OFERTAS INTERMEDIA (MEJORADA) */
    .summer-sale-section {
        background: linear-gradient(rgba(11, 37, 69, 0.85), rgba(11, 37, 69, 0.85)), url('img/section-arriba-f.png') no-repeat center center;
        background-size: cover;
        padding: 70px 20px;
        border-radius: 16px;
        text-align: center;
        color: #fff;
        margin: 40px 0;
        box-shadow: 0 10px 30px rgba(0,0,0,0.15);
    }
    .summer-sale-content h2 {
        font-size: 48px;
        font-weight: 300;
        margin-bottom: 12px;
    }
    .summer-sale-content h2 span {
        font-weight: 700;
        color: #f3d431;
    }
    .summer-sale-content p {
        font-size: 16px;
        color: #ffffffd8;
        max-width: 580px;
        margin: 0 auto 25px;
    }
    .btn-outline-white {
        border: 2px solid #fff;
        color: #fff;
        background: transparent;
        padding: 10px 35px;
        text-transform: uppercase;
        font-weight: 600;
        border-radius: 6px;
        text-decoration: none;
        transition: all 0.3s ease;
    }
    .btn-outline-white:hover {
        background: #fff;
        color: #0b2545;
    }

    /* =========================================
       ADAPTACIÓN MODO OSCURO (DARK MODE)
       ========================================= */
    [data-bs-theme="dark"] .features-section { background: #121212 !important; }
    [data-bs-theme="dark"] .features-border { background: #1e1e1e !important; border-color: #333 !important; }
    [data-bs-theme="dark"] .feature-item i { color: #6ea8fe !important; }
    [data-bs-theme="dark"] .feature-text h6 { color: #f8f9fa !important; }
    [data-bs-theme="dark"] .feature-text p { color: #adb5bd !important; }
    [data-bs-theme="dark"] @media (min-width: 992px) { [data-bs-theme="dark"] .feature-item:not(:last-child) { border-right-color: #333 !important; } }
    
    [data-bs-theme="dark"] .productos-card { background: #1e1e1e !important; border-color: #333 !important; color: #f8f9fa !important; }
    [data-bs-theme="dark"] .productos-card .card-title { color: #f8f9fa !important; }
    [data-bs-theme="dark"] .productos-card .text-muted { color: #adb5bd !important; }
    [data-bs-theme="dark"] h4.mt-4 { color: #f8f9fa !important; }




    /* =========================================
   MEJORAS Y CORRECCIÓN DE TARJETAS (INDEX)
   ========================================= */

/* Estilo general de las tarjetas de productos en el Index */
.productos-card {
    background: #ffffff !important;
    border: 1px solid #e9ecef !important;
    border-radius: 16px !important;
    padding: 1.25rem !important;
    transition: all 0.3s ease !important;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
}

.productos-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 12px 30px rgba(0, 0, 0, 0.08) !important;
    border-color: #0d6efd !important;
}

/* Textos dentro de la tarjeta (Modo Light) */
.productos-card .card-title {
    color: #1a1a1a !important;
    font-weight: 700 !important;
    font-size: 1rem !important;
    margin-bottom: 8px !important;
}

.productos-card .text-muted {
    color: #6c757d !important; /* Texto del vendedor visible y legible en light mode */
    font-size: 0.85rem !important;
}

/* Botón de la tarjeta */
.productos-card .btn-primary {
    background-color: #0b2545 !important;
    border: none !important;
    border-radius: 8px !important;
    padding: 8px 16px !important;
    font-weight: 600 !important;
    transition: background-color 0.2s ease;
}

.productos-card .btn-primary:hover {
    background-color: #0d6efd !important;
}

/* =========================================
   ADAPTACIÓN EXCELENTE PARA MODO OSCURO (DARK MODE)
   ========================================= */
[data-bs-theme="dark"] .productos-card {
    background: #1e1e1e !important;
    border: 1px solid #333 !important;
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.4) !important;
}

[data-bs-theme="dark"] .productos-card:hover {
    border-color: #0d6efd !important;
    box-shadow: 0 10px 25px rgba(13, 110, 253, 0.2) !important;
}

[data-bs-theme="dark"] .productos-card .card-title {
    color: #f8f9fa !important;
}

[data-bs-theme="dark"] .productos-card .text-muted {
    color: #adb5bd !important; /* Texto del vendedor nítido en modo oscuro */
}

[data-bs-theme="dark"] h4.mt-4 {
    color: #f8f9fa !important;
    font-weight: 700 !important;
}
</style>

<div class="container-fluid promo-banner d-none d-md-block">
    <div class="container d-flex justify-content-center align-items-center">
        <span><span style="background:#f3d431; color:#000; padding:2px 6px; font-weight:bold; border-radius:3px;">OFERTAS</span></span>
        <span class="mx-3">Hasta <span class="promo-highlight">40% de Descuento</span> en tecnología seleccionada</span>
    </div>
</div>

<div class="hero-container">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-8">
                <div id="heroCarousel" class="carousel slide main-carousel" data-bs-ride="carousel" data-bs-interval="3500">
                    <div class="carousel-indicators">
                        <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="0" class="active"></button>
                        <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="1"></button>
                    </div>
                    <div class="carousel-inner h-100">
                        <div class="carousel-item active" style="background-image: url('img/bg-xbox.png'); background-color: #1a252c;">
                            <div class="carousel-caption-custom">
                              <div class="col-7">
                                <h5>Lo último en tecnología</h5>
                                <h2>Encuentra tu Smartphone ideal</h2>
                                <p>Rendimiento extremo para tus tareas y juegos favoritos. Pantalla fluida y carga rápida.</p>
                                <a href="#" class="btn btn-orange">Comprar ahora <i class="fas fa-arrow-right ms-2"></i></a>
                              </div>
                              <div class="col-5 text-center div-derecha-hero">
                                <img class="img-banner-hero" src="img/xiaomi.png" alt="">
                              </div>
                            </div>
                        </div>
                        <div class="carousel-item" style="background-image: url('img/bg-gadgets.png'); background-color: #E9ECEF;">
                            <div class="carousel-caption-custom">
                              <div class="col-7">
                                <h5>Todo lo que buscas</h5>
                                <h2 style="color: #212529;">Tecnología que va contigo</h2>
                                <p style="color: #495057;">Descubre gadgets, audio premium y accesorios que elevan tu estilo diario.</p>
                                <a href="#" class="btn btn-orange">Comprar ahora <i class="fas fa-arrow-right ms-2"></i></a>
                              </div>
                              <div class="col-5 text-center div-derecha-hero">
                                <img class="img-banner-hero" src="img/hero-img-dos.png" alt="">
                              </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 promo-column">
                <div class="promo-card bg-dark text-white">
                    <div class="promo-content">
                        <p class="text-warning mb-1" style="font-size: 12px; font-weight: 600;">OFERTA ESPECIAL</p>
                        <h4 class="mb-3">Consigue lo <br> que buscas aquí</h4>
                        <a href="#" class="btn btn-orange btn-sm">Compra ya <i class="fas fa-arrow-right ms-2"></i></a>
                    </div>
                    <span class="promo-badge position-absolute top-0 end-0 m-3">Hasta 20% OFF</span>
                </div>

                <div class="promo-card" style="background-color: #F8F9FA; border: 1px solid #E4E7E9;">
                    <div class="promo-content">
                        <h4 class="mb-1 text-dark">Accesorios <br>Inteligentes</h4>
                        <div class="mb-2"><?= renderPrice(15, 'text-primary fw-bold fs-5', 'text-muted') ?></div>
                        <a href="#" class="btn btn-orange btn-sm">Comprar Ahora <i class="fas fa-arrow-right ms-2"></i></a>
                    </div>
                    <img src="img/audifonos.png" alt="Earbuds" style="width: 130px; height: auto; position: absolute; right: 15px; bottom: 15px; object-fit: contain;">
                </div>
            </div>
        </div>
    </div>
</div>

<div class="features-section">
    <div class="container">
        <div class="features-border">
            <div class="row g-4">
                <div class="col-md-6 col-lg-3">
                    <div class="feature-item">
                        <i class="fas fa-shield-alt"></i>
                        <div class="feature-text">
                            <h6>Compras Protegidas</h6>
                            <p>Subida segura de comprobantes</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="feature-item">
                        <i class="fas fa-user-check"></i>
                        <div class="feature-text">
                            <h6>Cuentas Auditadas</h6>
                            <p>Vendedores validados</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="feature-item">
                        <i class="fas fa-truck-loading"></i>
                        <div class="feature-text">
                            <h6>Control de Pedidos</h6>
                            <p>Órdenes en tiempo real</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="feature-item">
                        <i class="fas fa-database"></i>
                        <div class="feature-text">
                            <h6>Garantía de Stock</h6>
                            <p>Actualización automática</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container productos mb-5">
  <?php if($search !== '' || $category_id !== null): ?>
    <div class="mb-3">
      <small class="text-muted">
        <?php if($search !== ''): ?>Buscando: <strong><?php echo htmlspecialchars($search_raw); ?></strong>. <?php endif; ?>
        <?php if($category_id !== null):
            $cname = $conn->query("SELECT name FROM categories WHERE id = ".(int)$category_id)->fetch_assoc()['name'] ?? '';
        ?>
          Filtrado por: <strong><?php echo htmlspecialchars($cname); ?></strong>.
        <?php endif; ?>
      </small>
    </div>

    <div class="row">
    <?php
      if(!$products || $products->num_rows === 0):
    ?>
      <div class="col-12">
        <div class="alert alert-info">No se encontraron productos que coincidan.</div>
      </div>
    <?php
      else:
        while($p = $products->fetch_assoc()):
          $imgPath = !empty($p['image']) && file_exists(__DIR__ . '/uploads/' . $p['image'])
                     ? 'uploads/' . $p['image']
                     : 'https://via.placeholder.com/400x250?text=Sin+imagen';
    ?>
      <div class="col-md-4 mb-3">
        <div class="card h-100 productos-card">
          <?php 
    // Determinamos si es una URL externa (http) o una imagen local
    $imgSrc = !empty($p['image']) 
        ? (str_starts_with($p['image'], 'http') ? $p['image'] : 'uploads/' . $p['image']) 
        : 'https://via.placeholder.com/300x180?text=Sin+Imagen';
?>
<img src="<?php echo htmlspecialchars($imgSrc); ?>" class="card-img-top img-fluid" alt="<?php echo htmlspecialchars($p['name']); ?>" style="height: 180px; object-fit: cover; background: #f8f9fa;">
          <div class="card-body d-flex flex-column">
            <div class="mb-2">
              <?php if(!empty($p['category_name'])): ?>
                <span class="badge bg-secondary"><?php echo htmlspecialchars($p['category_name']); ?></span>
              <?php endif; ?>
            </div>
            <h5 class="card-title"><?php echo htmlspecialchars($p['name']); ?></h5>
            <p class="card-text text-muted"><?php echo htmlspecialchars(substr($p['description'],0,80)); ?><?php if(strlen($p['description'])>80) echo '...'; ?></p>
            <div class="mt-auto mb-2"><?php echo renderPrice($p['price'], 'fw-bold text-success fs-5', 'text-muted'); ?></div>
            <p class="text-muted small">Vendedor: <?php echo htmlspecialchars($p['business_name']); ?></p>
            <a href="product_view.php?id=<?php echo (int)$p['id']; ?>" class="btn btn-primary mt-2">Ver Producto</a>
          </div>
        </div>
      </div>
    <?php
        endwhile;
      endif;
    ?>
    </div>

  <?php else: ?>
    <?php
    $catsRes2 = $conn->query("SELECT id, name FROM categories ORDER BY name");
    if($catsRes2 && $catsRes2->num_rows > 0):
        $catCount = 0;
        while($cat = $catsRes2->fetch_assoc()):
            $catCount++;
            $cat_id = (int)$cat['id'];
            $cat_name = $cat['name'];
            $prodsRes = $conn->query("SELECT p.*, u.business_name 
                                     FROM products p 
                                     JOIN users u ON p.user_id = u.id 
                                     WHERE p.category_id = $cat_id 
                                     ORDER BY p.created_at DESC");
            $productsList = $prodsRes ? $prodsRes->fetch_all(MYSQLI_ASSOC) : [];
            if(count($productsList) > 0):
                $carouselId = "carouselCat".$cat_id;
    ?>
    <h4 class="mt-4 mb-3 fw-bold"><i class="fas fa-tag text-primary me-2"></i><?php echo htmlspecialchars($cat_name); ?></h4>

    <div id="<?php echo $carouselId; ?>" class="carousel slide mb-4" data-bs-ride="carousel" data-bs-interval="4000">
        <div class="carousel-inner">
            <?php
            $chunks = array_chunk($productsList, 4); 
            foreach($chunks as $index => $chunk):
            ?>
            <div class="carousel-item <?php echo $index === 0 ? 'active' : ''; ?>">
                <div class="contendedor-productos">
                    <div class="row">
                        <?php foreach($chunk as $p):
                            $imgPath = !empty($p['image']) && file_exists(__DIR__ . '/uploads/' . $p['image'])
                                     ? 'uploads/' . $p['image']
                                     : 'https://via.placeholder.com/400x250?text=Sin+imagen';
                        ?>
                        <div class="col-md-3 mb-3 div-productos">
                            <div class="card h-100 productos-card">
                                <?php 
    // Determinamos si es una URL externa (http) o una imagen local
    $imgSrc = !empty($p['image']) 
        ? (str_starts_with($p['image'], 'http') ? $p['image'] : 'uploads/' . $p['image']) 
        : 'https://via.placeholder.com/300x180?text=Sin+Imagen';
?>
<img src="<?php echo htmlspecialchars($imgSrc); ?>" class="card-img-top img-fluid" alt="<?php echo htmlspecialchars($p['name']); ?>" style="height: 180px; object-fit: cover; background: #f8f9fa;">
                                <div class="card-body d-flex flex-column text-center pb-2">
                                    <h5 class="card-title fs-6 fw-bold"><?php echo htmlspecialchars($p['name']); ?></h5>
                                    <div class="mt-auto mb-2"><?php echo renderPrice($p['price'], 'fw-bold text-success fs-5', 'text-muted'); ?></div>
                                    <p class="text-muted small mb-2">Vendedor: <?php echo htmlspecialchars($p['business_name']); ?></p>
                                    <a href="product_view.php?id=<?php echo (int)$p['id']; ?>" class="btn btn-primary btn-sm w-100">Comprar Ahora</a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if(count($chunks) > 1): ?>
        <button class="carousel-control-prev" type="button" data-bs-target="#<?php echo $carouselId; ?>" data-bs-slide="prev" style="width: 5%; z-index: 10;">
            <span class="carousel-control-prev-icon" aria-hidden="true" style="filter: invert(1) grayscale(100) brightness(0.5);"></span>
            <span class="visually-hidden">Anterior</span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#<?php echo $carouselId; ?>" data-bs-slide="next" style="width: 5%; z-index: 10;">
            <span class="carousel-control-next-icon" aria-hidden="true" style="filter: invert(1) grayscale(100) brightness(0.5);"></span>
            <span class="visually-hidden">Siguiente</span>
        </button>
        <?php endif; ?>
    </div>

    <?php
            endif;

            // INSERCIÓN DE LA SECCIÓN DE OFERTAS EN EL MEDIO DE LAS CATEGORÍAS VERTICALMENTE
            if($catCount === 2):
    ?>
    <div class="container-fluid mx-0 px-0">
        <div class="summer-sale-section">
            <div class="summer-sale-content">
                <h2>Mega <span>Ofertas</span> de Temporada</h2>
                <p>Descubre lo último en smartphones, tablets y accesorios con la garantía de nuestros vendedores verificados y envíos rápidos.</p>
                <a href="index.php" class="btn-outline-white">Explorar Ofertas</a>
            </div>
        </div>
    </div>
    <?php
            endif;

        endwhile;
    endif;
    ?>
<?php endif; ?>

</div>

<?php include "inc/welcome_modal.php"; ?>
<?php include 'floating_help.php'; ?>
<?php include "inc/footer.php"; ?>