<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Centro de Ayuda | Mega Market</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary: #0b2545;
            --secondary: #1e40af;
            --accent: #4fbeff;
            --light: #f8fafc;
        }

        body { background: var(--light); font-family: 'Poppins', sans-serif; color: #334155; }
        
        .video-container {
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            background: #000;
            line-height: 0;
            height: 280px;
        }

        video {
    width: 100%;
    height: 100%; /* Ahora ocupará el 100% de la altura del contenedor */
    object-fit: cover; /* ESTO ES LO IMPORTANTE: recorta el video para que llene el espacio sin estirarse */
    display: block;
}

        .nav-pills .nav-link {
            color: var(--primary);
            font-weight: 600;
            border: 2px solid transparent;
            transition: 0.3s;
            margin: 0 5px;
        }

        .nav-pills .nav-link.active {
            background-color: var(--primary);
            color: white;
        }

        .nav-pills .nav-link:hover:not(.active) {
            border-color: var(--accent);
            color: var(--secondary);
        }

        .card {
            border: none;
            border-radius: 20px;
            transition: 0.3s;
        }

        .card:hover {
            transform: translateY(-5px);
        }

        .btn-back {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: 0.3s;
        }

        .btn-back:hover {
            color: var(--accent);
        }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="text-center mb-5">
        <a href="index.php" class="btn-back mb-3"><i class="bi bi-arrow-left-circle-fill fs-4"></i> Volver al sitio</a>
        <h1 class="fw-bold display-5" style="color: var(--primary);">Centro de <span style="color: var(--accent);">Ayuda</span></h1>
        <p class="text-muted lead">Tutoriales rápidos para dominar Mega Market</p>
    </div>

    <ul class="nav nav-pills mb-5 justify-content-center" id="pills-tab" role="tablist">
        <li class="nav-item">
            <button class="nav-link active px-4 py-2 rounded-pill shadow-sm" id="buyer-tab" data-bs-toggle="pill" data-bs-target="#buyer">
                <i class="bi bi-person-heart me-2"></i>Soy Comprador
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link px-4 py-2 rounded-pill shadow-sm" id="seller-tab" data-bs-toggle="pill" data-bs-target="#seller">
                <i class="bi bi-shop-window me-2"></i>Soy Vendedor
            </button>
        </li>
    </ul>

    <div class="tab-content pt-2">
        <div class="tab-pane fade show active" id="buyer">
            <div class="row g-4">
                <div class="col-md-6">
                    <div class="card p-4 h-100 shadow-sm">
                        <h5 class="fw-bold mb-3"><i class="bi bi-1-circle-fill me-2 text-info"></i>Cómo crear tu cuenta</h5>
                        <div class="video-container">
                            <video controls poster="img/logo.png">
                                <source src="ayuda/crear_cuenta.mp4" type="video/mp4">
                                Tu navegador no soporta el formato de video.
                            </video>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card p-4 h-100 shadow-sm">
                        <h5 class="fw-bold mb-3"><i class="bi bi-2-circle-fill me-2 text-info"></i>Cómo realizar una compra</h5>
                        <div class="video-container">
                            <video controls>
                                <source src="ayuda/realizar_compra.mp4" type="video/mp4">
                                Tu navegador no soporta el formato de video.
                            </video>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="seller">
            <div class="row g-4">
                <div class="col-md-6">
                    <div class="card p-4 h-100 shadow-sm">
                        <h5 class="fw-bold mb-3"><i class="bi bi-person-gear me-2 text-primary"></i>Configurar perfil de vendedor</h5>
                        <div class="video-container">
                            <video controls>
                                <source src="ayuda/editar_perfil.mp4" type="video/mp4">
                                Tu navegador no soporta el formato de video.
                            </video>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card p-4 h-100 shadow-sm">
                        <h5 class="fw-bold mb-3"><i class="bi bi-plus-square-fill me-2 text-primary"></i>Publicar tu primer producto</h5>
                        <div class="video-container">
                            <video controls>
                                <source src="ayuda/subir_producto.mp4" type="video/mp4">
                                Tu navegador no soporta el formato de video.
                            </video>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>