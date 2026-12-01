<?php
// register.php
session_start();
include "db.php";

$returnTo = '';
if (!empty($_GET['return'])) $returnTo = $_GET['return'];
if (!empty($_POST['return'])) $returnTo = $_POST['return'];

$flash = null;
$old = ['name' => '', 'email' => ''];

if($_SERVER['REQUEST_METHOD'] === "POST"){
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $passwordPlain = $_POST['password'] ?? '';
    $role = 'cliente';

    $old['name'] = $name;
    $old['email'] = $email;

    // --- NUEVA LÓGICA DE VALIDACIÓN DETALLADA ---
    if($name === ''){
        $flash = ['type'=>'danger','text'=>'Por favor, dinos tu nombre.'];
    } elseif ($email === ''){
        $flash = ['type'=>'danger','text'=>'El correo electrónico es obligatorio.'];
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)){
        $flash = ['type'=>'danger','text'=>'La dirección de correo "'.htmlspecialchars($email).'" no es válida.'];
    } elseif ($passwordPlain === ''){
        $flash = ['type'=>'danger','text'=>'Debes crear una contraseña para tu cuenta.'];
    } elseif (strlen($passwordPlain) < 6){
        $flash = ['type'=>'danger','text'=>'La contraseña es muy corta (mínimo 6 caracteres).'];
    } else {
        // --- TODO OK, PROCEDER A LA BASE DE DATOS ---
        $chk = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $chk->bind_param("s", $email);
        $chk->execute();
        $resChk = $chk->get_result();

        if($resChk->num_rows > 0){
            $flash = ['type'=>'danger','text'=>'Este email ya está en uso. Prueba con otro.'];
        } else {
            $passwordHash = password_hash($passwordPlain, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("
                INSERT INTO users (name,email,password,role,created_at)
                VALUES (?,?,?,?,NOW())
            ");
            $stmt->bind_param("ssss", $name, $email, $passwordHash, $role);

            if($stmt->execute()){
                $_SESSION['user_id'] = (int)$stmt->insert_id;
                $_SESSION['name'] = $name;
                $_SESSION['email'] = $email;
                $_SESSION['role'] = $role;

                // --- ACTIVADORES PARA EL MODAL DE BIENVENIDA ---
                $_SESSION['show_welcome'] = true;
                $_SESSION['welcome_type'] = 'register'; 

                if(!empty($returnTo) && strpos($returnTo, 'http') === false){
                    header("Location: $returnTo");
                } else {
                    header("Location: index.php");
                }
                exit;
            } else {
                $flash = ['type'=>'danger','text'=>'Error interno. Inténtalo más tarde.'];
            }
        }
    }
}

include "inc/header.php";
?>

<style>
/* Estilos originales preservados */
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

<style>
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');

body {
    font-family: 'Poppins', sans-serif;
    background: radial-gradient(circle at top right, #1e293b, #0f172a);
    min-height: 100vh;
    margin: 0;
}

.register-wrap {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 90vh;
    padding: 40px 20px;
}

.register-card {
    width: 1000px;
    max-width: 100%;
    background: #ffffff;
    border-radius: 24px;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
    display: flex;
    overflow: hidden;
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.register-side {
    flex: 1;
    background: linear-gradient(135deg, #0b2545 0%, #1e40af 100%);
    padding: 50px;
    color: #fff;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.register-side h2 { font-size: 32px; font-weight: 700; margin-bottom: 15px; }
.register-side p { opacity: 0.95; margin-bottom: 25px; line-height: 1.5; }

.feature-list { list-style: none; padding: 0; margin: 0; }
.feature-item { display: flex; align-items: center; gap: 12px; margin-bottom: 15px; font-size: 14px; }
.feature-icon {
    background: rgba(255, 255, 255, 0.2);
    width: 28px; height: 28px;
    display: flex; align-items: center; justify-content: center;
    border-radius: 8px;
}

.register-form-wrap {
    flex: 1;
    background: #ffffff;
    padding: 50px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.form-title { font-size: 26px; font-weight: 700; color: #1e293b; margin-bottom: 8px; }
.form-sub { color: #64748b; font-size: 14px; margin-bottom: 30px; }

.form-control {
    border: 1.5px solid #e2e8f0;
    border-radius: 12px;
    padding: 12px 16px;
    transition: all 0.3s ease;
    box-shadow: none;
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
    background: #0d6efd;
    border: none;
    border-radius: 12px;
    padding: 14px;
    font-weight: 600;
    transition: background 0.3s;
}

.btn-primary:hover { background: #0b5ed7; }

.btn-ghost {
    background: #f8fafc;
    border: 1.5px solid #e2e8f0;
    color: #475569;
    border-radius: 12px;
    padding: 12px;
    font-weight: 500;
    text-align: center;
    transition: all 0.3s;
}

.btn-ghost:hover { background: #e2e8f0; }

@media (max-width: 900px) {
    .register-card { flex-direction: column; }
    .register-side { padding: 40px; text-align: center; align-items: center; }
    .register-form-wrap { padding: 40px; }
}

/* =========================================
   ADAPTACIÓN DARK MODE PARA EL REGISTRO
   ========================================= */

/* Hacemos que la tarjeta de registro se vuelva oscura */
[data-bs-theme="dark"] .register-card {
    background-color: #1e1e1e !important;
    border-color: #333 !important;
}

[data-bs-theme="dark"] .register-form-wrap {
    background-color: #1e1e1e !important;
}

/* Ajuste de colores en el botón secundario (Ya tienes cuenta) */
[data-bs-theme="dark"] .register-form-wrap .btn-ghost {
    background-color: transparent !important;
    border-color: #444 !important;
    color: #e0e0e0 !important;
}

[data-bs-theme="dark"] .register-form-wrap .btn-ghost:hover {
    background-color: #2b2b2b !important;
    color: #fff !important;
}
[data-bs-theme="dark"] .form-title {
    font-size: 26px;
    font-weight: 700;
    color: #ffffff;
    margin-bottom: 8px;
}
</style>

<div class="register-wrap">
    <div class="register-card">
        <div class="register-side">
            <img src="img/logo-light.png" alt="Logo" style="height: 44px; margin-bottom: 20px;">
            <h2>Crea tu cuenta</h2>
            <p>Regístrate como cliente o vendedor y comienza a vender hoy. Controla inventario, pedidos y estadísticas.</p>

            <ul class="feature-list">
                <li class="feature-item"><div class="feature-icon"><i class="bi bi-check2"></i></div><span>Registro rápido y seguro</span></li>
                <li class="feature-item"><div class="feature-icon"><i class="bi bi-tags"></i></div><span>Publica productos fácilmente</span></li>
                <li class="feature-item"><div class="feature-icon"><i class="bi bi-shield-lock"></i></div><span>Contraseñas encriptadas</span></li>
            </ul>
        </div>

        <div class="register-form-wrap">
            <div class="register-form">
                <?php if(!empty($flash)): ?>
                    <div class="alert alert-<?php echo $flash['type']; ?> border-0 small mb-4" style="border-radius: 12px;">
                        <?php echo $flash['text']; ?>
                    </div>
                <?php endif; ?>

                <div class="form-title">Registro</div>
                <div class="form-sub">Crea tu cuenta y empieza a usar MegaMarket</div>

                <form method="POST" novalidate>
                    <input type="hidden" name="return" value="<?php echo htmlspecialchars($returnTo); ?>">

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Tu nombre</label>
                        <input class="form-control" type="text" name="name" placeholder="Ej. Juan Pérez" required value="<?php echo htmlspecialchars($old['name']); ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Correo electrónico</label>
                        <input class="form-control" type="email" name="email" placeholder="tucorreo@ejemplo.com" required value="<?php echo htmlspecialchars($old['email']); ?>">
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-bold">Contraseña</label>
                        <div class="input-group-password">
                            <input id="passwordInput" class="form-control w-100" type="password" name="password" placeholder="Mínimo 6 caracteres" required>
                            <button type="button" class="toggle-pass" onclick="togglePassword()">
                                <i id="toggleIcon" class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="d-grid gap-3">
                        <button type="submit" class="btn btn-primary text-white">Crear cuenta</button>
                        <a href="login.php" class="btn btn-ghost text-decoration-none">¿Ya tienes cuenta? Iniciar sesión</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function togglePassword() {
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