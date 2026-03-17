<?php
// profile.php
include 'db.php'; 

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// 1. Verificación de sesión
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$success_msg = "";
$error_msg = "";

// --- CLAVE PARA LA ACTUALIZACIÓN INSTANTÁNEA ---
// Procesamos el POST ANTES de incluir el header.php
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $new_password = $_POST['new_password'];

    // Obtenemos la imagen actual de la BD para tener la ruta por si no se cambia
    $checkImg = $conn->prepare("SELECT profile_image, password FROM users WHERE id = ?");
    $checkImg->bind_param("i", $user_id);
    $checkImg->execute();
    $userData = $checkImg->get_result()->fetch_assoc();
    $image_path = $userData['profile_image'];

    if (!empty($_FILES['profile_image']['name'])) {
        $target_dir = "uploads/avatars/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        
        $file_ext = pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION);
        $new_file_name = "user_" . $user_id . "_" . time() . "." . $file_ext;
        $target_file = $target_dir . $new_file_name;

        if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $target_file)) {
            $image_path = $target_file;
            $_SESSION['profile_image'] = $image_path; // Se actualiza AQUÍ para el header
        }
    }

    if (!empty($new_password)) {
        $password_to_save = password_hash($new_password, PASSWORD_DEFAULT);
        $update = $conn->prepare("UPDATE users SET name = ?, email = ?, profile_image = ?, password = ? WHERE id = ?");
        $update->bind_param("ssssi", $name, $email, $image_path, $password_to_save, $user_id);
    } else {
        $update = $conn->prepare("UPDATE users SET name = ?, email = ?, profile_image = ? WHERE id = ?");
        $update->bind_param("sssi", $name, $email, $image_path, $user_id);
    }
    
    if ($update->execute()) {
        $_SESSION['name'] = $name; // Se actualiza AQUÍ para el header
        $success_msg = "¡Perfil actualizado con éxito!";
    } else {
        $error_msg = "Hubo un error al guardar los cambios.";
    }
}

// 2. Ahora sí incluimos el header (ya tendrá los datos de $_SESSION actualizados)
include 'inc/header.php';

// Volvemos a consultar para mostrar los datos frescos en el formulario
$stmt = $conn->prepare("SELECT name, email, profile_image FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
?>

<style>
    :root {
        --primary-color: #f37021; /* Color naranja de MegaMarket */
        --secondary-color: #004a7c; /* Azul oscuro del header */
    }
    .profile-card {
        border-radius: 20px;
        overflow: hidden;
        transition: transform 0.3s ease;
    }
    .profile-header-bg {
        background: linear-gradient(135deg, var(--secondary-color), var(--primary-color));
        height: 120px;
    }
    .avatar-wrapper {
        margin-top: -60px;
        position: relative;
        display: inline-block;
    }
    .avatar-main {
        width: 130px; 
        height: 130px; 
        object-fit: cover; 
        border: 5px solid #fff;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }
    .btn-upload {
        position: absolute;
        bottom: 5px;
        right: 5px;
        background: var(--primary-color);
        color: white;
        border-radius: 50%;
        width: 35px;
        height: 35px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        border: 3px solid #fff;
    }
    .form-label {
        font-weight: 600;
        color: #555;
        font-size: 0.9rem;
    }
    .btn-save {
        background-color: var(--primary-color);
        border: none;
        padding: 12px;
        font-weight: bold;
        transition: 0.3s;
    }
    .btn-save:hover {
        background-color: #d65d1a;
        transform: translateY(-2px);
    }
</style>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-5">
            <div class="card profile-card shadow-lg border-0">
                <div class="profile-header-bg"></div>
                <div class="card-body p-4 text-center">
                    
                    <form action="profile.php" method="POST" enctype="multipart/form-data">
                        <div class="avatar-wrapper mb-4">
                            <img src="<?= !empty($user['profile_image']) ? $user['profile_image'] : 'img/avatar.jpg' ?>" 
                                 alt="Profile" class="rounded-circle avatar-main">
                            <label for="profile_image" class="btn-upload">
                                <i class="fa-solid fa-camera"></i>
                            </label>
                            <input type="file" name="profile_image" id="profile_image" class="d-none" accept="image/*">
                        </div>

                        <h4 class="mb-1 text-dark"><?= htmlspecialchars($user['name']) ?></h4>
                        <p class="text-muted small mb-4">Gestión de cuenta personal</p>

                        <?php if($success_msg): ?>
                            <div class="alert alert-success border-0 shadow-sm small py-2"><?= $success_msg ?></div>
                        <?php endif; ?>

                        <div class="text-start">
                            <div class="mb-3">
                                <label class="form-label"><i class="fa-solid fa-user me-2 text-primary"></i>Nombre Completo</label>
                                <input type="text" name="name" class="form-control form-control-lg fs-6" value="<?= htmlspecialchars($user['name']) ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label"><i class="fa-solid fa-envelope me-2 text-primary"></i>Email</label>
                                <input type="email" name="email" class="form-control form-control-lg fs-6" value="<?= htmlspecialchars($user['email']) ?>" required>
                            </div>

                            <div class="mb-4">
                                <label class="form-label"><i class="fa-solid fa-lock me-2 text-primary"></i>Nueva Contraseña</label>
                                <input type="password" name="new_password" class="form-control form-control-lg fs-6" placeholder="Omitir para no cambiar">
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-save text-white">
                                <i class="fa-solid fa-rotate me-2"></i>Actualizar Perfil
                            </button>
                            <a href="index.php" class="btn btn-link text-muted text-decoration-none small mt-2">
                                <i class="fa-solid fa-arrow-left me-1"></i> Regresar al Inicio
                            </a>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'inc/footer.php'; ?>