<?php include "chat_widget.php"; ?>

<footer class="footer pt-5 pb-3">
    <div class="container">
        <div class="row g-4 mb-2">
            <!-- Logo y Descripción -->
            <div class="col-lg-4 col-md-6 mb-4 pe-lg-5">
                <a href="index.php" class="d-inline-block mb-3">
                    <img src="img/logo1.png" alt="Logo" style="height:70px; object-fit: contain;">
                </a>
                <p class="footer-description mt-2">
                    Tu marketplace de confianza para la compra y venta de tecnología. 
                    Seguridad garantizada en cada transacción y soporte especializado en todo momento.
                </p>
                <!-- Redes Sociales Modernizadas -->
                <div class="d-flex gap-3 mt-4">
                    <a href="#" class="social-icon"><i class="bi bi-facebook"></i></a>
                    <a href="#" class="social-icon"><i class="bi bi-instagram"></i></a>
                    <a href="#" class="social-icon"><i class="bi bi-twitter-x"></i></a>
                    <a href="#" class="social-icon"><i class="bi bi-linkedin"></i></a>
                </div>
            </div>

            <!-- Enlaces Rápidos -->
            <div class="col-lg-2 col-md-6 mb-4">
                <h5 class="footer-title">Explorar</h5>
                <ul class="list-unstyled footer-list">
                    <li><a href="index.php"><i class="bi bi-chevron-right me-2"></i>Inicio</a></li>
                    <li><a href="index.php?search=oferta"><i class="bi bi-chevron-right me-2"></i>Ofertas</a></li>
                    <li><a href="#"><i class="bi bi-chevron-right me-2"></i>Categorías</a></li>
                    <li><a href="#"><i class="bi bi-chevron-right me-2"></i>Vender</a></li>
                </ul>
            </div>

            <!-- Contacto con Íconos Resaltados -->
            <div class="col-lg-3 col-md-6 mb-4">
                <h5 class="footer-title">Contacto</h5>
                <div class="contact-item mb-3">
                    <div class="icon-wrapper"><i class="bi bi-geo-alt-fill"></i></div>
                    <span>La Victoria, Aragua, Venezuela</span>
                </div>
                <div class="contact-item mb-3">
                    <div class="icon-wrapper"><i class="bi bi-envelope-fill"></i></div>
                    <a href="mailto:soporte@marketplace.com">soporte@marketplace.com</a>
                </div>
                <div class="contact-item mb-3">
                    <div class="icon-wrapper"><i class="bi bi-telephone-fill"></i></div>
                    <a href="tel:+1234567890">+1 234 567 890</a>
                </div>
            </div>

            <!-- Suscripción -->
            <div class="col-lg-3 col-md-6 mb-4">
                <h5 class="footer-title">Suscríbete</h5>
                <p class="small text-muted mb-4">Recibe las mejores ofertas y novedades tecnológicas directo en tu correo.</p>
                <form class="newsletter-form">
                    <div class="input-group">
                        <input type="email" class="form-control" placeholder="Tu correo electrónico" aria-label="Email" required>
                        <button class="btn btn-orange-submit" type="button">
                            <i class="bi bi-send-fill"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <hr class="footer-divider">

        <!-- Copyright y Pagos -->
        <div class="row align-items-center pt-2">
            <div class="col-md-12 text-center  mb-3 mb-md-0">
                <small class="copyright">&copy; <?php echo date('Y'); ?> <span class="text-orange fw-bold">MegaMarket</span>. Desarrollado y diseñado por Wismeily Palma & Roger Hernández.</small>
            </div>
           
        </div>
    </div>
</footer>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<style>
/* Footer general */
.footer {
    background-color: #080808; /* Un poco más oscuro para mayor contraste */
    color: #cbd5e1;
    font-family: 'Inter', 'Poppins', sans-serif;
    border-top: 1px solid #1f1f1f;
}

.footer-description {
    font-size: 0.9rem;
    line-height: 1.7;
    color: #94a3b8;
}

/* Títulos */
.footer-title {
    color: #ffffff;
    font-weight: 700;
    font-size: 1.15rem;
    margin-bottom: 25px;
    position: relative;
    padding-bottom: 10px;
}
.footer-title::after {
    content: '';
    position: absolute;
    left: 0;
    bottom: 0;
    width: 45px;
    height: 3px;
    background-color: #FA8232;
    border-radius: 2px;
}

/* Enlaces (Explorar) */
.footer-list li {
    margin-bottom: 14px;
}
.footer-list a {
    color: #94a3b8;
    text-decoration: none;
    transition: all 0.3s ease;
    font-size: 0.95rem;
    display: inline-flex;
    align-items: center;
}
.footer-list a i {
    font-size: 0.75rem;
    color: #FA8232;
    transition: transform 0.3s ease;
}
.footer-list a:hover {
    color: #ffffff;
    transform: translateX(5px);
}

/* Contacto y Cajas de Íconos */
.contact-item {
    display: flex;
    align-items: center;
    gap: 15px;
    font-size: 0.9rem;
    color: #94a3b8;
}
.contact-item a {
    color: #94a3b8;
    text-decoration: none;
    transition: color 0.3s;
}
.contact-item a:hover {
    color: #FA8232;
}
.icon-wrapper {
    background-color: rgba(250, 130, 50, 0.1); /* Fondo naranja translúcido */
    color: #FA8232;
    width: 38px;
    height: 38px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    font-size: 1.1rem;
    flex-shrink: 0;
    transition: all 0.3s ease;
}
.contact-item:hover .icon-wrapper {
    background-color: #FA8232;
    color: #fff;
    transform: translateY(-2px);
}
.text-orange { color: #FA8232; }

/* Redes sociales */
.social-icon {
    display: flex;
    justify-content: center;
    align-items: center;
    width: 42px;
    height: 42px;
    background: #141414;
    color: #cbd5e1;
    border-radius: 50%;
    transition: all 0.3s ease;
    font-size: 1.2rem;
    border: 1px solid #262626;
    text-decoration: none;
}
.social-icon:hover {
    background: #FA8232;
    color: #fff;
    transform: translateY(-4px);
    border-color: #FA8232;
    box-shadow: 0 5px 15px rgba(250, 130, 50, 0.3);
}

/* Newsletter Moderno */
.newsletter-form .input-group {
    background: #141414;
    border: 1px solid #262626;
    border-radius: 8px;
    overflow: hidden;
    padding: 4px;
    transition: border-color 0.3s;
}
.newsletter-form .input-group:focus-within {
    border-color: #FA8232;
}
.newsletter-form .form-control {
    background: transparent;
    border: none;
    color: #fff;
    font-size: 0.9rem;
    padding: 10px 15px;
    box-shadow: none !important;
}
.newsletter-form .form-control::placeholder {
    color: #64748b;
}
.btn-orange-submit {
    background: #FA8232;
    border: none;
    color: white;
    padding: 0 18px;
    border-radius: 6px !important;
    font-size: 1.1rem;
    transition: all 0.3s ease;
}
.btn-orange-submit:hover {
    background: #e87022;
    transform: scale(0.95);
}

/* Divider, Copyright y Pagos */
.footer-divider {
    border-color: #1f1f1f;
    margin: 30px 0 20px;
}
.copyright {
    color: #64748b;
    font-size: 0.85rem;
}
.payment-method {
    height: 24px;
    filter: grayscale(1) opacity(0.5);
    transition: all 0.3s ease;
}
.payment-method:hover {
    filter: grayscale(0) opacity(1);
    transform: scale(1.1);
}
</style>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>