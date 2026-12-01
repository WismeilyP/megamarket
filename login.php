<?php
include "db.php";
if(session_status() == PHP_SESSION_NONE) session_start();

$flash_error = null;
$flash_success = null;

if($_SERVER['REQUEST_METHOD'] === "POST"){
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if($email === '' || $password === ''){
        $flash_error = "Por favor completa todos los campos.";
    } else {
        $stmt = $conn->prepare("SELECT id, name, password, role FROM users WHERE email = ? LIMIT 1");
        if($stmt){
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $res = $stmt->get_result();
            if($res && $res->num_rows > 0){
                $user = $res->fetch_assoc();
                if(password_verify($password, $user['password'])){
                    $_SESSION['user_id'] = (int)$user['id'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['name'] = $user['name'];
                    
                    // ACTIVAR MODAL DE BIENVENIDA
                    $_SESSION['show_welcome'] = true;

                    $returnUrl = $_GET['return'] ?? '';
                    if($returnUrl && preg_match('/^[a-zA-Z0-9_\-]+\.php$/', $returnUrl)){
                        header("Location: $returnUrl");
                        exit;
                    }

                    if($user['role'] === "vendedor"){
                        header("Location: dashboard.php");
                        exit;
                    }
                    if($user['role'] === 'admin'){
                        header("Location: admin_dashboard.php");
                        exit;
                    }

                    header("Location: index.php");
                    exit;
                } else {
                    $flash_error = "Contraseña incorrecta.";
                }
            } else {
                $flash_error = "Usuario no encontrado con ese email.";
            }
            $stmt->close();
        } else {
            $flash_error = "Error en la consulta. Intenta nuevamente.";
        }
    }
}

include "inc/header.php";
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

<style>
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');

body {
    font-family: 'Poppins', sans-serif;
    background: radial-gradient(circle at top right, #1e293b, #0f172a);
    min-height: 100vh;
    margin: 0;
}

.login-wrap {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 90vh;
    padding: 20px;
}

.login-card {
    width: 1000px;
    max-width: 100%;
    background: rgba(255, 255, 255, 0.03);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 24px;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
    display: flex;
    overflow: hidden;
}

.login-side {
    flex: 1;
    background: linear-gradient(135deg, #0b2545 0%, #1e40af 100%);
    padding: 50px;
    color: #fff;
    display: flex;
    flex-direction: column;
    justify-content: center;
    position: relative;
}

.login-side h2 { font-size: 32px; font-weight: 700; margin-bottom: 15px; }

.feature-item { display: flex; align-items: center; gap: 12px; margin-bottom: 15px; font-size: 14px; }

.feature-icon {
    background: rgba(255, 255, 255, 0.2);
    width: 28px; height: 28px;
    display: flex; align-items: center; justify-content: center;
    border-radius: 8px;
}

.login-form-wrap { flex: 1; background: #ffffff; padding: 50px; display: flex; flex-direction: column; justify-content: center; }

.form-title { font-size: 26px; font-weight: 700; color: #1e293b; margin-bottom: 8px; }
.form-sub { color: #64748b; font-size: 14px; margin-bottom: 30px; }

.form-control {
    border: 1.5px solid #e2e8f0;
    border-radius: 12px;
    padding: 12px 16px;
    transition: all 0.3s ease;
}

.form-control:focus {
    border-color: #0b2545;
    box-shadow: 0 0 0 4px rgba(11, 37, 69, 0.1);
}

.input-group-password {
    position: relative;
    display: flex;
    align-items: center;
}

.toggle-pass {
    position: absolute;
    right: 15px;
    background: none;
    border: none;
    color: #64748b;
    font-size: 1.2rem;
    cursor: pointer;
    display: flex;
    align-items: center;
    z-index: 10;
    transition: color 0.2s;
}

.toggle-pass:hover { color: #0b2545; }

.btn-primary {
    background: #0b2545;
    border: none;
    border-radius: 12px;
    padding: 14px;
    font-weight: 600;
}

.btn-ghost {
    background: #f8fafc;
    border: 1.5px solid #e2e8f0;
    color: #475569;
    border-radius: 12px;
    padding: 12px;
}

/* Estilos personalizados para el Modal de Bienvenida */
.swal2-popup-custom {
    border-radius: 24px !important;
    font-family: 'Poppins', sans-serif !important;
}

@media (max-width: 900px) {
    .login-card { flex-direction: column; }
    .login-side { padding: 40px; text-align: center; align-items: center; }
}

/* =========================================
   ADAPTACIÓN DARK MODE PARA EL LOGIN Y REGISTRO
   ========================================= */

/* Fondo del lado del formulario */
[data-bs-theme="dark"] .login-form-wrap {
    background-color: #1e1e1e !important;
}

/* Títulos y textos principales */
[data-bs-theme="dark"] .form-title {
    color: #f8f9fa !important;
}

/* Subtítulos y textos pequeños (como el 'Mantener sesión iniciada') */
[data-bs-theme="dark"] .form-sub,
[data-bs-theme="dark"] .form-label,
[data-bs-theme="dark"] .text-muted {
    color: #adb5bd !important;
}

/* Las cajas de los inputs (Correo y Contraseña) */
[data-bs-theme="dark"] .form-control {
    background-color: #2b2b2b !important;
    border-color: #444 !important;
    color: #f8f9fa !important;
}

/* Efecto al hacer clic en los inputs */
[data-bs-theme="dark"] .form-control:focus {
    border-color: #0d6efd !important;
    box-shadow: 0 0 0 4px rgba(13, 110, 253, 0.25) !important;
}

/* El botón del ojito para ver la contraseña */
[data-bs-theme="dark"] .toggle-pass {
    color: #adb5bd !important;
}
[data-bs-theme="dark"] .toggle-pass:hover {
    color: #f8f9fa !important;
}

/* Enlace de ¿Olvidaste tu contraseña? */
[data-bs-theme="dark"] .login-form-wrap a[href="forgot_password.php"] {
    color: #6ea8fe !important; /* Azul más claro para que resalte en el fondo negro */
}

/* Botón de Iniciar Sesión */
[data-bs-theme="dark"] .btn-primary {
    background-color: #0d6efd !important;
    color: #fff !important;
}

/* Botón de Crear cuenta nueva (Transparente) */
[data-bs-theme="dark"] .btn-ghost {
    background-color: transparent !important;
    border-color: #444 !important;
    color: #e0e0e0 !important;
}

[data-bs-theme="dark"] .btn-ghost:hover {
    background-color: #2b2b2b !important;
    color: #fff !important;
}
</style>

<div class="login-wrap">
    <div class="login-card">
        <div class="login-side">
            <img src="img/logo.png" alt="Logo" style="width:150px; margin-bottom:25px;">
            <h2>Impulsa tu negocio en Mega Market</h2>
            <p>Gestiona tus ventas con herramientas de última generación.</p>

            <div class="feature-list">
                <div class="feature-item"><div class="feature-icon">✓</div><span>Estadísticas en tiempo real</span></div>
                <div class="feature-item"><div class="feature-icon">⚡</div><span>Inventario inteligente</span></div>
                <div class="feature-item"><div class="feature-icon">🛡️</div><span>Transacciones seguras</span></div>
            </div>
        </div>

        <div class="login-form-wrap">
            <div class="login-form">
                <?php if(!empty($flash_error)): ?>
                    <div class="alert alert-danger border-0 small mb-4" style="border-radius:12px;"><?php echo htmlspecialchars($flash_error); ?></div>
                <?php endif; ?>
                
                <div class="form-title">Bienvenido de nuevo</div>
                <div class="form-sub">Ingresa tus credenciales para continuar</div>

                <form method="POST" novalidate>
                    <div class="mb-4">
                        <label class="form-label small fw-bold">Correo electrónico</label>
                        <input class="form-control" type="email" name="email" placeholder="ejemplo@correo.com" required value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>">
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-bold">Contraseña</label>
                        <div class="input-group-password">
                            <input id="passwordInput" class="form-control w-100" type="password" name="password" placeholder="••••••••" required>
                            <button type="button" class="toggle-pass" onclick="togglePassword()">
                                <i id="toggleIcon" class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="text-end mb-4">
                        <a href="forgot_password.php" class="small text-decoration-none fw-bold" style="color:#0b2545;">¿Olvidaste tu contraseña?</a>
                    </div>

                    <div class="mb-4">
                        <label class="form-check" style="cursor:pointer;">
                            <input type="checkbox" class="form-check-input" name="remember"> 
                            <span class="small text-muted">Mantener sesión iniciada</span>
                        </label>
                    </div>

                    <div class="d-grid gap-3">
                        <button type="submit" class="btn btn-primary text-white">Iniciar Sesión</button>
                        <a href="register.php" class="btn btn-ghost text-center text-decoration-none">Crear una cuenta nueva</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function togglePassword(){
    const input = document.getElementById('passwordInput');
    const icon = document.getElementById('toggleIcon');
    
    if (input.type === "password") {
        input.type = "text";
        icon.classList.remove('bi-eye');
        icon.classList.add('bi-eye-slash');
    } else {
        input.type = "password";
        icon.classList.remove('bi-eye-slash');
        icon.classList.add('bi-eye');
    }
}
</script>

<?php include "inc/footer.php"; ?>