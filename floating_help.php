<?php
// Obtenemos el nombre del archivo actual
$current_page = basename($_SERVER['PHP_SELF']);

// Se oculta en el panel administrativo
if (strpos($current_page, 'admin') === false): 
?>
    <style>
        .help-btn-container {
            position: fixed;
            bottom: 30px;
            left: 30px; /* Movido a la izquierda */
            z-index: 9999;
            display: flex;
            align-items: center;
        }

        .help-btn {
            width: 60px;
            height: 60px;
            background-color: #0d6efd;
            color: #ffffff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            text-decoration: none;
            position: relative;
        }

        .help-btn:hover {
            transform: scale(1.1);
            background-color: #0b2545; /* Tu color --primary */
            color: #4fbeff; /* Invertimos colores al hover */
        }

        /* Etiqueta de texto que sale al pasar el mouse */
        .help-label {
            position: absolute;
            left: 75px;
            background: #0b2545;
            color: white;
            padding: 8px 15px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            opacity: 0;
            visibility: hidden;
            transition: 0.3s;
            white-space: nowrap;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }

        .help-btn-container:hover .help-label {
            opacity: 1;
            visibility: visible;
            left: 70px;
        }

        /* Animación sutil para llamar la atención */
        @keyframes pulse-help {
            0% { box-shadow: 0 0 0 0 rgba(79, 190, 255, 0.7); }
            70% { box-shadow: 0 0 0 15px rgba(79, 190, 255, 0); }
            100% { box-shadow: 0 0 0 0 rgba(79, 190, 255, 0); }
        }
        .help-btn {
            animation: pulse-help 2s infinite;
        }
    </style>

    <div class="help-btn-container">
        <a href="ayuda.php" class="help-btn" title="Centro de Ayuda">
            <svg xmlns="http://www.w3.org/2000/svg" width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-question-mark"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M8 8a3.5 3 0 0 1 3.5 -3h1a3.5 3 0 0 1 3.5 3a3 3 0 0 1 -2 3a3 4 0 0 0 -2 4" /><path d="M12 19l0 .01" /></svg>
        </a>
        <span class="help-label">¿Necesitas ayuda?</span>
    </div>
<?php endif; ?>