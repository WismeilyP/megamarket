<?php
$host = $_SERVER['MYSQLHOST'] ?? $_ENV['MYSQLHOST'] ?? getenv('MYSQLHOST') ?: "localhost";
$user = $_SERVER['MYSQLUSER'] ?? $_ENV['MYSQLUSER'] ?? getenv('MYSQLUSER') ?: "root";
$pass = $_SERVER['MYSQLPASSWORD'] ?? $_ENV['MYSQLPASSWORD'] ?? getenv('MYSQLPASSWORD') ?: "";
$db   = $_SERVER['MYSQLDATABASE'] ?? $_ENV['MYSQLDATABASE'] ?? getenv('MYSQLDATABASE') ?: "marketplace";
$port = (int)($_SERVER['MYSQLPORT'] ?? $_ENV['MYSQLPORT'] ?? getenv('MYSQLPORT') ?: 3306);


$conn = new mysqli($host, $user, $pass, $db, $port);
if($conn->connect_error){
    die("Conexión fallida: ".$conn->connect_error);
}

/**
 * Consulta la tasa oficial del BCV en tiempo real desde DolarApi Venezuela
 */
function fetchLiveBcvRate() {
    $url = "https://ve.dolarapi.com/v1/dolares/oficial";
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 4); // Máximo 4 segundos para no ralentizar la web
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // Evita bloqueos SSL en XAMPP local
    curl_setopt($ch, CURLOPT_USERAGENT, 'MegaMarket-VE/1.0');
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200 && $response) {
        $data = json_decode($response, true);
        if (isset($data['promedio']) && (float)$data['promedio'] > 0) {
            return round((float)$data['promedio'], 2);
        }
    }
    return null;
}

// --- CONFIGURACIÓN TASA BCV GLOBAL (ACTUALIZACIÓN AUTOMÁTICA) ---
$BCV_RATE = 928.55; // Respaldo real si no hay internet la primera vez
$needsSync = true;

$resRate = @$conn->query("SELECT setting_value, TIMESTAMPDIFF(MINUTE, updated_at, NOW()) AS mins_ago FROM settings WHERE setting_key = 'bcv_rate' LIMIT 1");
if ($resRate && $rowRate = $resRate->fetch_assoc()) {
    $savedRate = (float)$rowRate['setting_value'];
    $minsAgo   = (int)$rowRate['mins_ago'];

    if ($savedRate > 0) {
        $BCV_RATE = $savedRate;
    }
    // Solo volvemos a consultar la API si pasó más de 60 minutos o si aún tiene el 50.00 de prueba
    if ($minsAgo < 60 && $savedRate != 50.00) {
        $needsSync = false;
    }
}

if ($needsSync) {
    $liveRate = fetchLiveBcvRate();
    if ($liveRate !== null) {
        $BCV_RATE = $liveRate;
        $rateStr = number_format($BCV_RATE, 2, '.', '');
        $stmtSync = @$conn->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('bcv_rate', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()");
        if ($stmtSync) {
            $stmtSync->bind_param("s", $rateStr);
            $stmtSync->execute();
            $stmtSync->close();
        }
    }
}

/** Formatea un monto en USD convertido a Bolívares (Ej: Bs. 324.983,21) */
function formatBs($usdAmount) {
    global $BCV_RATE;
    $bs = ((float)$usdAmount) * $BCV_RATE;
    return 'Bs. ' . number_format($bs, 2, ',', '.');
}

/** Formatea el monto pequeño de referencia en USD (Ej: Ref. $349.99) */
function formatUsdRef($usdAmount) {
    return 'Ref. $' . number_format((float)$usdAmount, 2, '.', ',');
}

/** Renderiza el bloque visual: Bs. grande + USD pequeño */
function renderPrice($usdAmount, $bsClass = 'fw-bold text-success fs-5', $usdClass = 'text-muted small') {
    return "<span class='d-block {$bsClass}'>" . formatBs($usdAmount) . "</span>"
         . "<span class='d-block {$usdClass}' style='font-size: 0.78rem;'>" . formatUsdRef($usdAmount) . "</span>";
}
?>
