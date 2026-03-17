<?php if(isset($_SESSION['show_welcome']) && isset($_SESSION['name'])): ?>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
    .swal2-popup-custom {
        border-radius: 24px !important;
        font-family: 'Poppins', sans-serif !important;
        padding: 2rem !important;
    }
    .swal2-title {
        color: #1e293b !important;
        font-weight: 700 !important;
    }
</style>

<script>
    Swal.fire({
        title: '¡Bienvenido, <?php echo htmlspecialchars($_SESSION['name']); ?>!',
        text: 'Has iniciado sesión exitosamente en Mega Market.',
        icon: 'success',
        timer: 3500,
        showConfirmButton: false,
        timerProgressBar: true,
        customClass: {
            popup: 'swal2-popup-custom'
        },
        backdrop: `rgba(11, 37, 69, 0.5)`,
        showClass: {
            popup: 'animate__animated animate__fadeInUp'
        }
    });
</script>
<?php 
    // Limpiamos la variable para que solo salga una vez
    unset($_SESSION['show_welcome']); 
endif; 
?>