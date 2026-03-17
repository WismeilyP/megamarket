<?php
include "db.php";
// Importar PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'libs/PHPMailer/src/Exception.php';
require 'libs/PHPMailer/src/PHPMailer.php';
require 'libs/PHPMailer/src/SMTP.php';

if(session_status() == PHP_SESSION_NONE) session_start();

/** * SOLUCIÓN AL SALTO DE PASO: 
 * Si el usuario entra a la página (GET) y no hay un email en sesión, 
 * reiniciamos al paso 1 para evitar que se quede "atrapado" en el paso 2 o 3.
 */
if ($_SERVER['REQUEST_METHOD'] === 'GET' && !isset($_GET['reset']) && !isset($_SESSION['reset_email'])) {
    $_SESSION['reset_step'] = 1;
}

// Opción manual para resetear mediante la URL
if(isset($_GET['reset'])){
    unset($_SESSION['reset_step']);
    unset($_SESSION['reset_email']);
    header("Location: forgot_password.php");
    exit;
}

$step = $_SESSION['reset_step'] ?? 1;
$error = null; 
$success = null;

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    
    // PASO 1: ENVIAR CÓDIGO REAL
    if(isset($_POST['send_code'])){
        $email = trim($_POST['email']);
        $code = rand(100000, 999999);
        $expires = date("Y-m-d H:i:s", strtotime("+15 minutes"));

        $stmt = $conn->prepare("UPDATE users SET reset_token = ?, token_expires = ? WHERE email = ?");
        $stmt->bind_param("iss", $code, $expires, $email);
        $stmt->execute();

        if($stmt->affected_rows > 0){
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = 'webdeveloperwp01@gmail.com'; 
                $mail->Password   = 'umidecwxnvricclr'; 
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = 587;

                $mail->SMTPOptions = array(
                    'ssl' => array(
                        'verify_peer' => false,
                        'verify_peer_name' => false,
                        'allow_self_signed' => true
                    )
                );

                $mail->setFrom('webdeveloperwp01@gmail.com', 'Mega Market Support');
                $mail->addAddress($email);
                $mail->isHTML(true);
                $mail->Subject = 'Codigo de recuperacion - Mega Market';
                $mail->Body    = "Tu código de verificación es: <b>$code</b>. Expira en 15 min.";

                $mail->send();
                $_SESSION['reset_email'] = $email;
                $_SESSION['reset_step'] = 2;
                header("Location: forgot_password.php"); 
                exit;
            } catch (Exception $e) { 
                $error = "Error al enviar: {$mail->ErrorInfo}"; 
            }
        } else { 
            $error = "El correo no está registrado en nuestro sistema."; 
        }
    }

    // PASO 2: VERIFICAR CÓDIGO
    if(isset($_POST['verify_code'])){
        $code = $_POST['code'];
        $email = $_SESSION['reset_email'] ?? '';
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND reset_token = ? AND token_expires > NOW()");
        $stmt->bind_param("si", $email, $code);
        $stmt->execute();
        if($stmt->get_result()->num_rows > 0){
            $_SESSION['reset_step'] = 3;
            header("Location: forgot_password.php"); 
            exit;
        } else { 
            $error = "Código inválido o ya ha expirado."; 
        }
    }

    // PASO 3: CAMBIO FINAL
    if(isset($_POST['reset_pass'])){
        $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $email = $_SESSION['reset_email'] ?? '';
        $stmt = $conn->prepare("UPDATE users SET password = ?, reset_token = NULL, token_expires = NULL WHERE email = ?");
        $stmt->bind_param("ss", $pass, $email);
        if($stmt->execute()){
            unset($_SESSION['reset_step']);
            unset($_SESSION['reset_email']);
            header("Location: login.php?reset=success"); 
            exit;
        }
    }
}

include "inc/header.php";
?>

<style>
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');

body {
    font-family: 'Poppins', sans-serif;
    min-height: 100vh;
}

.reset-wrap {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 90vh;
    padding: 20px;
    background: #e7e7e7;
}

.reset-card {
    width: 450px;
    max-width: 100%;
    background: #ffffff;
    border-radius: 24px;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
    padding: 40px;
    overflow: hidden;
    position: relative;
}

.reset-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 6px;
    background: linear-gradient(90deg, #0b2545, #1e40af);
}

.form-title {
    font-size: 24px;
    font-weight: 700;
    color: #1e293b;
    margin-bottom: 8px;
    text-align: center;
}

.form-sub {
    color: #64748b;
    font-size: 14px;
    margin-bottom: 30px;
    text-align: center;
}

.form-label {
    font-weight: 500;
    color: #334155;
    margin-bottom: 8px;
    font-size: 14px;
}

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

.btn-primary {
    background: #0b2545;
    border: none;
    border-radius: 12px;
    padding: 14px;
    font-weight: 600;
    transition: all 0.3s ease;
}

.btn-primary:hover {
    background: #04263a;
    transform: translateY(-2px);
    box-shadow: 0 10px 15px -3px rgba(11, 37, 69, 0.3);
}

.step-indicator {
    background: #f1f5f9;
    color: #475569;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    display: inline-block;
    margin-bottom: 20px;
}

.back-to-login {
    display: block;
    text-align: center;
    margin-top: 25px;
    color: #64748b;
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;
    transition: color 0.2s;
}

.back-to-login:hover {
    color: #0b2545;
}
</style>

<div class="reset-wrap">
    <div class="reset-card">
        <div class="text-center">
            <img src="img/logo.png" alt="Logo" style="width:140px; margin-bottom:20px;">
            <br>
            <span class="step-indicator">Paso <?php echo $step; ?> de 3</span>
        </div>

        <div class="form-title">Recuperar Cuenta</div>
        <div class="form-sub">Sigue los pasos para restablecer tu contraseña</div>

        <?php if($error): ?>
            <div class="alert alert-danger border-0 small mb-4" style="border-radius:12px; background-color: #fef2f2; color: #991b1b;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if($step == 1): ?>
            <form method="POST">
                <div class="mb-4">
                    <label class="form-label">Correo Electrónico</label>
                    <input type="email" name="email" class="form-control" required placeholder="tucorreo@ejemplo.com">
                </div>
                <button type="submit" name="send_code" class="btn btn-primary w-100 text-white">Enviar Código de Seguridad</button>
            </form>

        <?php elseif($step == 2): ?>
            <form method="POST">
                <div class="mb-4">
                    <label class="form-label text-center d-block">Introduce el código de 6 dígitos</label>
                    <input type="number" name="code" class="form-control text-center fs-3 fw-bold" style="letter-spacing: 8px;" required placeholder="000000">
                    <div class="form-text mt-3 text-center small">
                        Enviamos un código a:<br> <strong class="text-dark"><?php echo $_SESSION['reset_email'] ?? 'tu correo'; ?></strong>
                    </div>
                </div>
                <button type="submit" name="verify_code" class="btn btn-primary w-100 text-white">Verificar Código</button>
                <div class="text-center mt-3">
                    <a href="forgot_password.php?reset=true" class="small text-decoration-none fw-bold" style="color: #ef4444;">¿No es tu correo? Corregir</a>
                </div>
            </form>

        <?php elseif($step == 3): ?>
            <form method="POST">
                <div class="mb-4">
                    <label class="form-label">Nueva Contraseña</label>
                    <input type="password" name="password" class="form-control" required placeholder="Mínimo 6 caracteres" minlength="6">
                </div>
                <button type="submit" name="reset_pass" class="btn btn-primary w-100 text-white">Actualizar Contraseña</button>
            </form>
        <?php endif; ?>

        <a href="login.php" class="back-to-login">
            <i class="bi bi-arrow-left me-1"></i> Volver al inicio de sesión
        </a>
    </div>
</div>

<?php include "inc/footer.php"; ?>