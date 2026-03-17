<?php include "chat_widget.php"; ?>

<footer class="footer pt-5 pb-2">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4 col-md-6 mb-4">
                <a href="index.php" class="d-inline-block mb-3">
                    <img src="img/logo1.png" alt="Logo" style="height:80px;">
                </a>
                <p class="footer-description">
                    Tu marketplace de confianza para la compra y venta de tecnología. 
                    Seguridad garantizada en cada transacción y soporte especializado en todo momento.
                </p>
                <div class="d-flex gap-3 mt-4">
                    <a href="#" class="social-icon"><i class="bi bi-facebook"></i></a>
                    <a href="#" class="social-icon"><i class="bi bi-instagram"></i></a>
                    <a href="#" class="social-icon"><i class="bi bi-twitter-x"></i></a>
                    <a href="#" class="social-icon"><i class="bi bi-linkedin"></i></a>
                </div>
            </div>

            <div class="col-lg-2 col-md-6 mb-4">
                <h5 class="footer-title">Explorar</h5>
                <ul class="list-unstyled footer-list">
                    <li><a href="index.php">Inicio</a></li>
                    <li><a href="index.php?search=oferta">Ofertas</a></li>
                    <li><a href="#">Categorías</a></li>
                    <li><a href="#">Vender</a></li>
                </ul>
            </div>

            <div class="col-lg-3 col-md-6 mb-4">
                <h5 class="footer-title">Contacto</h5>
                <div class="contact-item mb-3">
                    <i class="bi bi-geo-alt-fill text-orange"></i>
                    <span>La Victoria, Aragua, Venezuela</span>
                </div>
                <div class="contact-item mb-3">
                    <i class="bi bi-envelope-fill text-orange"></i>
                    <a href="mailto:soporte@marketplace.com">soporte@marketplace.com</a>
                </div>
                <div class="contact-item mb-3">
                    <i class="bi bi-telephone-fill text-orange"></i>
                    <a href="tel:+1234567890">+1 234 567 890</a>
                </div>
            </div>

            <div class="col-lg-3 col-md-6 mb-4">
                <h5 class="footer-title">Suscríbete</h5>
                <p class="small text-muted mb-3">Recibe las mejores ofertas y novedades tecnológicas en tu correo.</p>
                <form class="newsletter-form">
                    <div class="input-group">
                        <input type="email" class="form-control" placeholder="Tu email" aria-label="Email">
                        <button class="btn btn-orange-small" type="button"><i class="bi bi-send"></i></button>
                    </div>
                </form>
            </div>
        </div>

        <hr class="footer-divider">

        <div class="row align-items-center">
            <div class="col-md-6 text-center text-md-start">
                <small class="copyright">&copy; <?php echo date('Y'); ?> <span class="text-orange fw-bold">MegaMarket</span>. Desarrollado y diseñado por Wismeily Palma & Roger Hernández</small>
            </div>
            <div class="col-md-6 text-center text-md-end mt-2 mt-md-0">
                <img src="https://upload.wikimedia.org/wikipedia/commons/b/b5/PayPal.svg" alt="Paypal" class="payment-method">
                <img src="https://upload.wikimedia.org/wikipedia/commons/5/5e/Visa_Inc._logo.svg" alt="Visa" class="payment-method">
                <img src="https://upload.wikimedia.org/wikipedia/commons/2/2a/Mastercard-logo.svg" alt="Mastercard" class="payment-method">
            </div>
        </div>
    </div>
</footer>

<style>
/* Footer general */
.footer {
    background-color: #0d0d0d; /* Negro profundo elegante */
    color: #e0e0e0;
    font-family: 'Poppins', sans-serif;
}

.footer-description {
    font-size: 0.95rem;
    line-height: 1.6;
    color: #999;
}

.footer-title {
    color: #ffffff;
    font-weight: 600;
    font-size: 1.1rem;
    margin-bottom: 25px;
    position: relative;
}

.footer-title::after {
    content: '';
    position: absolute;
    left: 0;
    bottom: -8px;
    width: 40px;
    height: 2px;
    background-color: #FA8232;
}

/* Enlaces y Listas */
.footer-list li {
    margin-bottom: 12px;
}
.footer-list a {
    color: #999;
    text-decoration: none;
    transition: all 0.3s ease;
    font-size: 0.95rem;
}
.footer-list a:hover {
    color: #FA8232;
    padding-left: 8px;
}

/* Contacto */
.contact-item {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    font-size: 0.95rem;
}
.contact-item a {
    color: #999;
    text-decoration: none;
    transition: color 0.3s;
}
.contact-item a:hover {
    color: #ffffff;
}
.text-orange { color: #FA8232; }

/* Redes sociales */
.social-icon {
    display: flex;
    justify-content: center;
    align-items: center;
    width: 38px;
    height: 38px;
    background: #1a1a1a;
    color: #fff;
    border-radius: 50%;
    transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    font-size: 1.1rem;
    border: 1px solid #333;
}
.social-icon:hover {
    background: #FA8232;
    color: #fff;
    transform: translateY(-5px);
    border-color: #FA8232;
}

/* Newsletter */
.newsletter-form .form-control {
    background: #1a1a1a;
    border: 1px solid #333;
    color: #fff;
    border-radius: 4px 0 0 4px;
    font-size: 0.9rem;
}
.newsletter-form .form-control:focus {
    box-shadow: none;
    border-color: #FA8232;
}
.btn-orange-small {
    background: #FA8232;
    border: none;
    color: white;
    padding: 0 15px;
    border-radius: 0 4px 4px 0;
}

/* Divider y Copyright */
.footer-divider {
    border-color: rgba(255,255,255,0.05);
    margin: 40px 0 20px;
}
.copyright {
    color: #666;
}

/* Métodos de pago */
.payment-method {
    height: 25px;
    margin-left: 15px;
    filter: grayscale(1) opacity(0.6);
    transition: all 0.3s;
}
.payment-method:hover {
    filter: grayscale(0) opacity(1);
}
</style>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>