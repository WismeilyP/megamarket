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
    /* ... Tus estilos anteriores se mantienen iguales ... */
    .hero-container { padding: 30px 0; }
    .main-carousel { border-radius: 8px; overflow: hidden; height: 100%; min-height: 420px; }
    .carousel-item { height: 420px; background-size: cover; background-position: center; position: relative; }
    .carousel-caption-custom { 
        position: absolute; top: 50%; left: 10%; transform: translateY(-50%); 
        text-align: left;  color: #ffffff;
        display: flex !important;
        flex-direction: row !important;
        align-items: center;
        height: 100% !important;
    }
    .carousel-caption-custom h5 { font-size: 14px; color: #2DA5F3; font-weight: 600; text-transform: uppercase; }
    .carousel-caption-custom h2 { font-size: 48px; font-weight: 700; margin: 10px 0; }
    .carousel-caption-custom p { font-size: 18px; color: #ffffffc8; }
    
    .promo-card { 
        border-radius: 8px; overflow: hidden; height: 200px; 
        position: relative; transition: transform 0.3s; margin-bottom: 20px;
    }
    .promo-card:hover { transform: translateY(-5px); }
    .promo-card img { width: 100%; height: 100%; object-fit: cover; }
    .promo-content { position: absolute; top: 30px; left: 30px; z-index: 2; }
    .promo-badge { background: #EFD33D; color: #000; padding: 4px 12px; font-weight: 700; border-radius: 2px; }
    
    .btn-orange { background-color: #FA8232; color: white; padding: 12px 24px; font-weight: 700; border: none; border-radius: 3px; }
    .btn-orange:hover { background-color: #e0712a; color: white; }
    
    .img-banner-hero { height: 400px !important; object-fit: contain; }
    .div-derecha-hero { position: absolute; bottom: 0px; top: auto; right: 0px; left: auto; }

    .features-section { background: #fff; padding-bottom: 40px; }
    .features-border { border: 1px solid #E4E7E9; border-radius: 8px; padding: 30px 20px; }
    .feature-item { display: flex; align-items: center; padding: 0 15px; }
    .feature-item i { font-size: 32px; color: #191C1F; margin-right: 15px; }
    .feature-text h6 { margin-bottom: 4px; font-weight: 600; font-size: 14px; text-transform: uppercase; color: #191C1F; }
    .feature-text p { margin-bottom: 0; font-size: 13px; color: #77878F; }
    
    @media (min-width: 992px) {
        .feature-item:not(:last-child) { border-right: 1px solid #E4E7E9; }
    }
    .productos-card { background: #F6F6F6; border: none; padding: 1em; border-radius: 20px; }

    .promo-banner { background-color: #121212; color: #fff; padding: 8px 0; font-size: 13px; }
    .promo-highlight { color: #f3d431; font-weight: 700; font-size: 16px; }
    .btn-promo { background: #f3d431; color: #000; padding: 4px 12px; border-radius: 2px; font-size: 12px; font-weight: 700; text-decoration: none; margin-left: 10px; }

    /* NUEVOS ESTILOS PARA LA SECCIÓN SOLICITADA */
    .summer-sale-section {
        background: url(img/section-arriba-f.png) no-repeat center center;
        background-size: cover;
        min-height: 400px;
        display: flex;
        align-items: center;
        justify-content: center;
        text-align: center;
        color: #fff;
        object-fit: contain;
    }
    .summer-sale-content h2 {
        font-size: 64px;
        font-weight: 300;
        margin-bottom: 10px;
    }
    .summer-sale-content h2 span {
        font-weight: 700;
    }
    .summer-sale-content p {
        font-size: 18px;
        color: #ffffffc8;
        max-width: 600px;
        margin: 0 auto 30px;
    }
    .btn-outline-white {
        border: 2px solid #fff;
        color: #fff;
        padding: 12px 40px;
        text-transform: uppercase;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.3s ease;
    }
    .btn-outline-white:hover {
        background: #fff;
        color: #000;
    }
</style>

<div class="container-fluid promo-banner d-none d-md-block">
    <div class="container d-flex justify-content-center align-items-center">
        <span><span style="background:#f3d431; color:#000; padding:2px 5px; font-weight:bold; border-radius:2px;">OFERTAS</span> </span>
        <span class="mx-3">Hasta<span class="promo-highlight"> 40% Descuento</span></span>
      
    </div>
</div>

<div class="hero-container">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-8">
                <div id="heroCarousel" class="carousel slide main-carousel" data-bs-ride="carousel" data-bs-interval="3000">
                    <div class="carousel-indicators">
                        <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="0" class="active"></button>
                        <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="1"></button>
                    </div>
                    <div class="carousel-inner h-100">
                        <div class="carousel-item active" style="background-image: url('img/bg-xbox.png'); background-color: #212529;">
                            <div class="carousel-caption-custom">
                              <div class="col-6">
                                <h5>Lo último en tecnología móvil</h5>
                                <h2>Encuentra tu Smartphone </h2>
                                <p>Rendimiento extremo para tus juegos favoritos. Pantalla de 120Hz y carga ultra rápida.</p>
                                <a href="#" class="btn btn-orange">Comprar ahora <i class="fas fa-arrow-right ms-2"></i></a>
                              </div>
                              <div class="col-6 text-center div-derecha-hero">
                                <img class="img-banner-hero" src="img/xiaomi.png" alt="">
                              </div>
                            </div>
                        </div>
                        <div class="carousel-item" style="background-image: url('img/bg-gadgets.png'); background-color: #F2F4F5;">
                            <div class="carousel-caption-custom">
                              <div class="col-6" >
                                <h5>Todo lo que buscas</h5>
                                <h2 style="color: #232323;">Tecnología que va contigo </h2>
                                <p style="color: #0d0d0d;">Encuentra lo último en Smartwatches, audio premium y accesorios que elevan tu estilo diario.</p>
                                <a href="#" class="btn btn-orange">Comprar ahora <i class="fas fa-arrow-right ms-2"></i></a>
                              </div>
                              <div class="col-6 text-center div-derecha-hero">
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
                        <p class="text-warning mb-1" style="font-size: 12px; font-weight: 600;">Ofertas</p>
                        <h4 class="mb-3">Consigue lo <br> que buscas aquí</h4>
                        <a href="#" class="btn btn-orange btn-sm">Compra ya <i class="fas fa-arrow-right ms-2"></i></a>
                    </div>
                    <span class="promo-badge position-absolute top-0 end-0 m-3">Hasta 20% OFF</span>
                </div>

                <div class="promo-card" style="background-color: #F2F4F5;">
                    <div class="promo-content">
                        <h4 class="mb-1">Accesorios <br>Inteligentes</h4>
                        <p class="text-primary fw-bold mb-3">$15 USD</p>
                        <a href="#" class="btn btn-orange btn-sm">Comprar Ahora <i class="fas fa-arrow-right ms-2"></i></a>
                    </div>
                    <img src="img/audifonos.png" alt="Earbuds" style="width: 150px; height: auto; position: absolute; right: 10px; bottom: 10px;">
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
                            <p>Vendedores validados manualmente</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="feature-item">
                        <i class="fas fa-truck-loading"></i>
                        <div class="feature-text">
                            <h6>Control de Pedidos</h6>
                            <p>Historial de órdenes en tiempo real</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="feature-item">
                        <i class="fas fa-database"></i>
                        <div class="feature-text">
                            <h6>Garantía de Stock</h6>
                            <p>Actualización automática al comprar</p>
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
        <div class="card h-100">
          <img src="<?php echo htmlspecialchars($imgPath); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($p['name']); ?>" style="height:200px; object-fit:contain;">
          <div class="card-body d-flex flex-column">
            <div class="mb-2">
              <?php if(!empty($p['category_name'])): ?>
                <span class="badge bg-secondary"><?php echo htmlspecialchars($p['category_name']); ?></span>
              <?php endif; ?>
            </div>
            <h5 class="card-title"><?php echo htmlspecialchars($p['name']); ?></h5>
            <p class="card-text"><?php echo htmlspecialchars(substr($p['description'],0,80)); ?><?php if(strlen($p['description'])>80) echo '...'; ?></p>
            <p class="mt-auto"><strong>$<?php echo number_format($p['price'],2); ?></strong></p>
            <p class="text-muted small">Vendedor: <?php echo htmlspecialchars($p['business_name']); ?></p>
            <a href="product_view.php?id=<?php echo (int)$p['id']; ?>" class="btn btn-primary">Ver</a>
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
          while($cat = $catsRes2->fetch_assoc()):
              $cat_id = (int)$cat['id'];
              $cat_name = $cat['name'];
              $prodsRes = $conn->query("SELECT p.*, u.business_name 
                                        FROM products p 
                                        JOIN users u ON p.user_id = u.id 
                                        WHERE p.category_id = $cat_id 
                                        ORDER BY p.created_at DESC");
              $products = $prodsRes ? $prodsRes->fetch_all(MYSQLI_ASSOC) : [];
              if(count($products) > 0):
                  $carouselId = "carouselCat".$cat_id;
      ?>
      <h4 class="mt-4 mb-3"><?php echo htmlspecialchars($cat_name); ?></h4>

          <div id="<?php echo $carouselId; ?>" class="carousel slide" data-bs-ride="carousel" data-bs-interval="3000">
         
              <?php
              $chunks = array_chunk($products, 4); 
              foreach($chunks as $index => $chunk):
              ?>
              <div class="contendedor-productos">
                <div class="row">
                  <?php foreach($chunk as $p):
                    $imgPath = !empty($p['image']) && file_exists(__DIR__ . '/uploads/' . $p['image'])
                              ? 'uploads/' . $p['image']
                              : 'https://via.placeholder.com/400x250?text=Sin+imagen';
                  ?>
                  <div class="col-md-3 mb-3 div-productos ">
                    <div class="card h-100 productos-card">
                      <img src="<?php echo htmlspecialchars($imgPath); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($p['name']); ?>" style="height:180px; object-fit:contain;">
                      <div class="card-body d-flex flex-column text-center pb-0">
                        <h5 class="card-title"><?php echo htmlspecialchars($p['name']); ?></h5>
                        <p class="mt-auto"><strong>$<?php echo number_format($p['price'],2); ?></strong></p>
                        <p class="text-muted small">Vendedor: <?php echo htmlspecialchars($p['business_name']); ?></p>
                        <a href="product_view.php?id=<?php echo (int)$p['id']; ?>" class="btn btn-primary btn-sm">Comprar Ahora</a>
                      </div>
                    </div>
                  </div>
                  <?php endforeach; ?>
                </div>
              </div>
              <?php endforeach; ?>
         

            <?php if(count($chunks) > 1): ?>
            <button class="carousel-control-prev" type="button" data-bs-target="#<?php echo $carouselId; ?>" data-bs-slide="prev">
              <span class="carousel-control-prev-icon" aria-hidden="true"></span>
              <span class="visually-hidden">Anterior</span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#<?php echo $carouselId; ?>" data-bs-slide="next">
              <span class="carousel-control-next-icon" aria-hidden="true"></span>
              <span class="visually-hidden">Siguiente</span>
            </button>
            <?php endif; ?>
          </div>

          <?php
            endif;
        endwhile;
    endif;
    ?>
  <?php endif; ?>

  
</div>

<div class="container-fluid mx-0 px-0">
    <div class="summer-sale-section">
        <div class="summer-sale-content">
            <h2>Grandes <span>Ofertas</span></h2>
            <p>escubre lo último en smartphones, tablets y accesorios con la garantía de nuestros vendedores verificados.</p>
            <a href="index.php?search=oferta" class="btn-outline-white">Explorar</a>
        </div>
    </div>
</div>
<?php include "inc/welcome_modal.php"; ?>
<?php include 'floating_help.php'; ?>
<?php include "inc/footer.php"; ?>