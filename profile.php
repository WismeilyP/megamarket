<?php
include 'db.php'; 
if (session_status() == PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

$user_id = $_SESSION['user_id'];
$redirectUrl = $_REQUEST['redirect'] ?? 'index.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $cedula = trim($_POST['cedula'] ?? '');
    $country = trim($_POST['country'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $address = $_POST['address'] ?? '';
    $new_password = $_POST['new_password'] ?? '';

    // Consultar datos actuales para preservar imágenes si no se suben nuevas
    $stmt = $conn->prepare("SELECT profile_image, cover_image FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();
    $p_img = $data['profile_image'];
    $c_img = $data['cover_image'];

    // Subida de Avatar
    if (!empty($_FILES['profile_image']['name']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = "uploads/avatars/";
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        $p_img = $uploadDir . "u_".$user_id."_".time().".jpg";
        move_uploaded_file($_FILES['profile_image']['tmp_name'], $p_img);
        $_SESSION['profile_image'] = $p_img;
    }

    // Subida de Portada
    if (!empty($_FILES['cover_image']['name']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = "uploads/covers/";
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        $c_img = $uploadDir . "c_".$user_id."_".time().".jpg";
        move_uploaded_file($_FILES['cover_image']['tmp_name'], $c_img);
    }

    

    // Actualización con o sin contraseña
    if (!empty($new_password)) {
        $h = password_hash($new_password, PASSWORD_DEFAULT);
        $upd = $conn->prepare("UPDATE users SET name=?, email=?, phone=?, cedula=?, country=?, city=?, profile_image=?, cover_image=?, password=? WHERE id=?");
        $upd->bind_param("sssssssssi", $name, $email, $phone, $cedula, $country, $city, $p_img, $c_img, $h, $user_id);
    } else {
        $upd = $conn->prepare("UPDATE users SET name=?, email=?, phone=?, cedula=?, country=?, city=?, profile_image=?, cover_image=? WHERE id=?");
        $upd->bind_param("ssssssssi", $name, $email, $phone, $cedula, $country, $city, $p_img, $c_img, $user_id);
    }
    
    $upd->execute();
    header("Location: " . $redirectUrl); 
    exit();
}

include 'inc/header.php';
$user = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();

$defaultCover = 'https://images.unsplash.com/photo-1579546929518-9e396f3cc809?auto=format&fit=crop&w=1200&q=80';
$coverImg = !empty($user['cover_image']) ? $user['cover_image'] : $defaultCover;
$avatarImg = !empty($user['profile_image']) ? $user['profile_image'] : 'https://ui-avatars.com/api/?name='.urlencode($user['name']).'&background=0b2545&color=fff&size=150';
?>

<style>
    .profile-wrapper { max-width: 850px; margin: 40px auto; }
    .card-profile { border-radius: 20px; overflow: hidden; border: none; box-shadow: 0 15px 35px rgba(0,0,0,0.08); background: #fff; }
    
    /* Portada */
    .cover-area { height: 180px; position: relative; background-size: cover; background-position: center; transition: 0.3s; }
    .cover-overlay { position: absolute; inset: 0; background: rgba(0,0,0,0.4); opacity: 0; transition: 0.3s; display: flex; align-items: center; justify-content: center; color: white; cursor: pointer; font-weight: 600; font-size: 0.9rem; gap: 8px; }
    .cover-area:hover .cover-overlay { opacity: 1; }
    
    /* Avatar Centrado */
    .avatar-container { display: flex; justify-content: center; margin-top: -65px; position: relative; z-index: 2; }
    .avatar-box { width: 120px; height: 120px; border-radius: 50%; border: 4px solid #fff; position: relative; background: #fff; box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
    .avatar-box img { width: 100%; height: 100%; border-radius: 50%; object-fit: cover; }
    .avatar-overlay { position: absolute; inset: 0; background: rgba(0,0,0,0.5); border-radius: 50%; opacity: 0; transition: 0.3s; display: flex; align-items: center; justify-content: center; color: white; cursor: pointer; font-size: 1.2rem; }
    .avatar-box:hover .avatar-overlay { opacity: 1; }

    /* Formulario */
    .form-label { font-size: 0.8rem; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; }
    .form-control { border-radius: 10px; border: 1.5px solid #e2e8f0; padding: 10px 14px; font-size: 0.9rem; transition: 0.2s; background: #f8fafc; }
    .form-control:focus { border-color: #0d6efd; box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.15); background: #fff; }

    /* Botones Profesionales */
    .btn-action { padding: 12px 24px; border-radius: 12px; font-weight: 600; font-size: 0.95rem; transition: 0.2s; display: inline-flex; align-items: center; justify-content: center; gap: 8px; }
    .btn-save { background: #0d6efd; color: white; border: none; box-shadow: 0 4px 12px rgba(13, 110, 253, 0.25); }
    .btn-save:hover { background: #0b5ed7; transform: translateY(-1px); color: white; }
    .btn-back { background: #f1f5f9; color: #475569; border: 1.5px solid #e2e8f0; text-decoration: none; }
    .btn-back:hover { background: #e2e8f0; color: #1e293b; }

    /* Dark Mode Support */
    [data-bs-theme="dark"] .card-profile { background: #1e1e1e !important; box-shadow: 0 15px 35px rgba(0,0,0,0.4); }
    [data-bs-theme="dark"] .form-control { background: #2b2b2b !important; border-color: #444 !important; color: #fff !important; }
    [data-bs-theme="dark"] .avatar-box { border-color: #1e1e1e; background: #2b2b2b; }
    [data-bs-theme="dark"] .btn-back { background: #2b2b2b; color: #cbd5e1; border-color: #444; }
    [data-bs-theme="dark"] .btn-back:hover { background: #383838; color: #fff; }
</style>

<div class="container profile-wrapper">
    <!-- Formulario principal abarcando toda la tarjeta con enctype multipart/form-data -->
    <form id="profileForm" action="profile.php?redirect=<?= urlencode($redirectUrl) ?>" method="POST" enctype="multipart/form-data" class="card card-profile">
        <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirectUrl) ?>">

        <!-- Portada -->
        <div class="cover-area" id="coverPreview" style="background-image: url('<?= htmlspecialchars($coverImg) ?>');">
            <label class="cover-overlay">
                <i class="bi bi-camera-fill fs-5"></i> Cambiar Portada
                <input type="file" name="cover_image" id="coverInput" class="d-none" accept="image/*">
            </label>
        </div>
        
        <div class="card-body px-4 pb-4 pt-0">
            <!-- Avatar -->
            <div class="avatar-container">
                <div class="avatar-box">
                    <img id="avatarPreview" src="<?= htmlspecialchars($avatarImg) ?>" alt="Avatar">
                    <label class="avatar-overlay">
                        <i class="bi bi-camera-fill"></i>
                        <input type="file" name="profile_image" id="avatarInput" class="d-none" accept="image/*">
                    </label>
                </div>
            </div>

            <div class="text-center mb-4">
                <h4 class="fw-bold mb-1 mt-2"><?= htmlspecialchars($user['name']) ?></h4>
                <p class="text-muted small">Configuración general de cuenta y datos de entrega</p>
            </div>

            <!-- Campos del Formulario en 3 columnas -->
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Nombre Completo</label>
                    <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($user['name']) ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Correo Electrónico</label>
                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Cédula <span class="text-danger">*</span></label>
                    <input type="text" name="cedula" class="form-control" value="<?= htmlspecialchars($user['cedula'] ?? '') ?>" required placeholder="Ej: V-12345678">
                </div>
                
                <div class="col-md-4">
                    <label class="form-label">Teléfono <span class="text-danger">*</span></label>
                    <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" required placeholder="Ej: +58 412...">
                </div>
                <div class="col-md-4">
                    <label class="form-label">País</label>
                    <input type="text" name="country" class="form-control" value="<?= htmlspecialchars($user['country'] ?? '') ?>" placeholder="Ej: Venezuela">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Ciudad</label>
                    <input type="text" name="city" class="form-control" value="<?= htmlspecialchars($user['city'] ?? '') ?>" placeholder="Ej: La Victoria">
                </div>

                <div class="col-12 mt-3">
                    <label class="form-label">Nueva Contraseña (Opcional)</label>
                    <input type="password" name="new_password" class="form-control" placeholder="Dejar en blanco para mantener la contraseña actual">
                </div>

                <div class="col-md-12 mb-3">
                    <label class="form-label text-muted small fw-bold">DIRECCIÓN DE ENTREGA *</label>
                    <input type="text" name="address" class="form-control" value="<?php echo htmlspecialchars($user['address'] ?? ''); ?>" required>
                </div>
            </div>

            <!-- Botones -->
            <div class="d-flex gap-3 mt-4 pt-3 border-top">
                <a href="<?= htmlspecialchars($redirectUrl) ?>" class="btn btn-action btn-back flex-grow-1" style="
    height: max-content;
    margin: auto;
">
                    <i class="bi bi-arrow-left"></i> Volver
                </a>
                <button type="submit" class="btn btn-action btn-save flex-grow-1">
                    <i class="bi bi-check2-circle"></i> Guardar Cambios
                </button>
            </div>
        </div>
    </form>
</div>

<script>
// Script para vista previa instantánea de las imágenes antes de guardar
document.getElementById('avatarInput').addEventListener('change', function(e) {
    if (e.target.files && e.target.files[0]) {
        let reader = new FileReader();
        reader.onload = function(event) {
            document.getElementById('avatarPreview').src = event.target.result;
        }
        reader.readAsDataURL(e.target.files[0]);
    }
});

document.getElementById('coverInput').addEventListener('change', function(e) {
    if (e.target.files && e.target.files[0]) {
        let reader = new FileReader();
        reader.onload = function(event) {
            document.getElementById('coverPreview').style.backgroundImage = 'url(' + event.target.result + ')';
        }
        reader.readAsDataURL(e.target.files[0]);
    }
});
</script>

<?php include 'inc/footer.php'; ?>