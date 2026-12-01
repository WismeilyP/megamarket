<?php
include "db.php";
if (session_status() == PHP_SESSION_NONE) session_start();

// Lógica de contacto mejorada
$msg_status = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['send_contact']) || isset($_POST['name']))) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']); 
    $subject = mysqli_real_escape_string($conn, $_POST['subject']);
    $message = mysqli_real_escape_string($conn, $_POST['message']);

    // Verificamos que los campos no estén vacíos
    if(!empty($name) && !empty($email)) {
        $sql = "INSERT INTO admin_messages (name, email, phone, subject, message) VALUES ('$name', '$email', '$phone', '$subject', '$message')";
        
        try {
            if($conn->query($sql)) {
                $msg_status = "success";
            }
        } catch (Exception $e) {
            // Si la columna 'phone' no existe en tu DB de Railway, esto fallará.
            $msg_status = "error";
        }
    }
}

// Obtener 4 productos aleatorios
$res_prod = $conn->query("SELECT * FROM products ORDER BY RAND() LIMIT 4");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mega Market | Conecta, Compra y Emprende</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        :root {
            --primary: #0b2545;
            --secondary: #1e40af;
            --accent: #4fbeff;
            --light: #f8fafc;
        }

        body { font-family: 'Poppins', sans-serif; background: var(--light); color: #334155; }

        .navbar {
            background: rgba(11, 37, 69, 0.95);
            backdrop-filter: blur(15px);
            padding: 15px 0;
        }

        .hero {
            background: linear-gradient(135deg, #0b2545 0%, #1e293b 100%);
            padding: 140px 0 100px;
            color: white;
            clip-path: ellipse(150% 100% at 50% 0%);
        }

        .product-card {
            border: none;
            border-radius: 20px;
            overflow: hidden;
            transition: 0.3s;
            background: white;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            display: flex;
            flex-direction: column;
            height: 100%; 
        }
        .product-card:hover { transform: translateY(-10px); box-shadow: 0 20px 40px rgba(0,0,0,0.1); }
        
        .img-container {
            height: 220px;
            background: #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .img-container img { width: 100%; height: 100%; object-fit: cover; }

        .btn-marketplace {
            background: #0b2545;
            color: white;
            border: none;
            font-weight: 600;
            padding: 10px;
            transition: 0.3s;
        }
        .btn-marketplace:hover {
            background: #162e4d;
            color: white;
            transform: translateY(-2px);
        }

        footer { background: #0f172a; color: #94a3b8; padding: 80px 0 30px; }
        .footer-title { color: white; font-weight: 700; margin-bottom: 25px; }
        .footer-link { color: #94a3b8; text-decoration: none; transition: 0.3s; display: block; margin-bottom: 10px; }
        .footer-link:hover { color: var(--accent); }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark fixed-top">
    <div class="container">
        <a class="navbar-brand" href="landing.php">
            <img src="img/logo.png" alt="Logo" height="60">
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-center">
                <li class="nav-item"><a class="nav-link px-3" href="#productos">Productos</a></li>
                <li class="nav-item"><a class="nav-link px-3" href="#vendedores">Vender</a></li>
                <li class="nav-item"><a class="nav-link px-3" href="#contacto">Contacto</a></li>
                <li class="nav-item ms-lg-3">
                    <a href="login.php" class="btn btn-outline-info btn-sm px-4 rounded-pill">Iniciar Sesión</a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<section class="hero">
    <div class="container text-center">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <h1 class="display-3 fw-bold mb-4">Tu vitrina digital al <span class="text-info">siguiente nivel</span></h1>
                <p class="lead mb-5 text-white-50">La plataforma líder en Aragua para comprar y vender online. Únete a miles de emprendedores hoy mismo.</p>
                <div class="d-flex justify-content-center gap-3">
                    <a href="index.php" class="btn btn-info btn-lg px-5 rounded-pill shadow fw-bold" style="color:#0b2545;">Explorar Tienda</a>
                    <a href="register.php" class="btn btn-outline-light btn-lg px-5 rounded-pill">Crear Cuenta</a>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="productos" class="py-5">
    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-end mb-5">
            <div>
                <h2 class="fw-bold mb-0">Lo más buscado</h2>
                <p class="text-muted">Descubre las tendencias de nuestra comunidad</p>
            </div>
            <a href="index.php" class="btn btn-link text-decoration-none fw-bold">Ver todo <i class="bi bi-arrow-right"></i></a>
        </div>

        <div class="row g-4">
            <?php while($p = $res_prod->fetch_assoc()): ?>
            <div class="col-lg-3 col-md-6"> 
                <div class="product-card">
                    <div class="img-container">
                        <?php 
                        $img_path = 'uploads/'.$p['image'];
                        if(!empty($p['image']) && file_exists($img_path)): ?>
                            <img src="<?php echo $img_path; ?>" alt="Producto">
                        <?php else: ?>
                            <i class="bi bi-image text-muted fs-1"></i>
                        <?php endif; ?>
                    </div>
                    <div class="card-body p-4 d-flex flex-column">
                        <h6 class="fw-bold mb-1"><?php echo htmlspecialchars($p['name']); ?></h6>
                        <p class="text-primary fw-bold fs-5 mb-3">$<?php echo number_format($p['price'], 2); ?></p>
                        <div class="mt-auto"> 
                            <a href="index.php?view_product=<?php echo $p['id']; ?>" class="btn btn-marketplace w-100 rounded-3">
                                Ver Producto
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</section>

<section id="vendedores" class="bg-white py-5">
    <div class="container py-5">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <h2 class="display-5 fw-bold mb-4">¿Tienes algo que vender? <br><span class="text-primary">Nosotros te ayudamos.</span></h2>
                <div class="d-flex mb-4">
                    <div class="me-4 text-primary fs-2"><i class="bi bi-graph-up-arrow"></i></div>
                    <div>
                        <h5 class="fw-bold">Escala tus ventas</h5>
                        <p class="text-muted">Llega a clientes en todo el estado Aragua y más allá con nuestras herramientas.</p>
                    </div>
                </div>
                <div class="d-flex mb-4">
                    <div class="me-4 text-primary fs-2"><i class="bi bi-palette"></i></div>
                    <div>
                        <h5 class="fw-bold">Tu marca, tu estilo</h5>
                        <p class="text-muted">Personaliza tu perfil de vendedor y destaca sobre la competencia.</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-6" id="contacto">
                <div class="card p-4 shadow-lg border-0 rounded-4" style="background: var(--light);">
                    <h4 class="fw-bold mb-4 text-center">Solicita tu acceso Vendedor</h4>
                    <form action="landing.php" method="POST">
                        <div class="row g-3">
                            <div class="col-md-12">
                                <input type="text" name="name" class="form-control" placeholder="Nombre completo o del negocio" required>
                            </div>
                            <div class="col-md-6">
                                <input type="email" name="email" class="form-control" placeholder="Email de contacto" required>
                            </div>
                            <div class="col-md-6">
                                <input type="tel" name="phone" class="form-control" placeholder="Teléfono / WhatsApp" required>
                            </div>
                            <div class="col-12">
                                <input type="text" name="subject" class="form-control" placeholder="Asunto" required>
                            </div>
                            <div class="col-12">
                                <textarea name="message" class="form-control" rows="4" placeholder="Cuéntanos un poco sobre lo que vendes..." required></textarea>
                            </div>
                            <div class="col-12 text-center">
                                <button type="submit" name="send_contact" class="btn btn-marketplace px-5 py-3 rounded-pill shadow">Enviar Solicitud</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<footer>
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <h4 class="footer-title">MEGA MARKET</h4>
                <p>La plataforma definitiva para el comercio universitario y profesional en Venezuela. Calidad, seguridad y comunidad en un solo lugar.</p>
                <div class="fs-4 d-flex gap-3">
                    <i class="bi bi-facebook text-white-50"></i>
                    <i class="bi bi-instagram text-white-50"></i>
                    <i class="bi bi-linkedin text-white-50"></i>
                </div>
            </div>
            <div class="col-lg-2">
                <h5 class="footer-title">Marketplace</h5>
                <a href="index.php" class="footer-link">Todos los productos</a>
                <a href="#" class="footer-link">Categorías</a>
                <a href="#" class="footer-link">Nuevos Ingresos</a>
            </div>
            <div class="col-lg-2">
                <h5 class="footer-title">Empresa</h5>
                <a href="#vendedores" class="footer-link">Ser Vendedor</a>
                <a href="#contacto" class="footer-link">Soporte</a>
                <a href="login.php" class="footer-link">Admin Acceso</a>
            </div>
            <div class="col-lg-4 text-lg-end">
                <h5 class="footer-title">Ubicación</h5>
                <p><i class="bi bi-geo-alt me-2"></i> Universidad Politécnica Territorial Aragua<br>La Victoria, Edo. Aragua.</p>
                <p><i class="bi bi-envelope me-2"></i> contacto@megamarket.com</p>
            </div>
        </div>
        <hr class="my-5 border-secondary">
        <div class="text-center small">
            <p>&copy; 2026 Mega Market. Desarrollado con <i class="bi bi-heart-fill text-danger"></i> por Wismeily Palma & Roger Hernández.</p>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<?php if($msg_status === 'success'): ?>
<script>
    Swal.fire({
        title: '¡Recibido!',
        text: 'Tu solicitud ha sido enviada con éxito. Pronto te contactaremos.',
        icon: 'success',
        confirmButtonColor: '#0b2545'
    });
</script>
<?php elseif($msg_status === 'error'): ?>
<script>
    Swal.fire({
        title: 'Error',
        text: 'No se pudo enviar el mensaje. Verifica la base de datos.',
        icon: 'error',
        confirmButtonColor: '#0b2545'
    });
</script>
<?php endif; ?>

</body>
</html>