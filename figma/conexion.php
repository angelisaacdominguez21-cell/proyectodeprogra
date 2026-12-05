<?php
// ===============================================
// CONEXION A LA BASE DE DATOS (MySQL / MariaDB)
// En XAMPP (localhost) los valores normales son:
//   servidor = localhost · usuario = root · contraseña = "" · base = gamestore
// En Docker se cambian con las variables DB_HOST, DB_USER, DB_PASSWORD y DB_NAME
// ===============================================

// Si una consulta falla, mysqli_query regresa false y el codigo puede revisarlo
mysqli_report(MYSQLI_REPORT_OFF);

$dbHost = getenv('DB_HOST') !== false ? getenv('DB_HOST') : 'localhost';
$dbUser = getenv('DB_USER') !== false ? getenv('DB_USER') : 'root';
$dbPass = getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : '';
$dbName = getenv('DB_NAME') !== false ? getenv('DB_NAME') : 'gamestore';

$conexion = mysqli_connect($dbHost, $dbUser, $dbPass, $dbName);

if (!$conexion) {
    die("Problemas con la conexion: " . mysqli_connect_error());
}

mysqli_set_charset($conexion, "utf8mb4");   // acentos y emojis correctos

// Misma hora en PHP y en MySQL (México)
date_default_timezone_set("America/Mexico_City");
mysqli_query($conexion, "SET time_zone = '-06:00'");

// ===============================================
// CONTRASEÑA DEL PANEL DE ADMINISTRADOR
// Se escribe en el renglón "Admin Terminal" de login.php
// ===============================================
$claveAdministrador = "GameStore-Admin-2026";

// ===============================================
// LIMPIAR UN TEXTO antes de meterlo en una consulta
// Este proyecto NO usa consultas preparadas: los textos se escapan
// con mysqli_real_escape_string y se imprimen con htmlspecialchars.
// ===============================================
function limpiar($conexion, $texto) {
    return mysqli_real_escape_string($conexion, trim((string)$texto));
}

// Atajo para imprimir datos en el HTML sin romperlo
function h($texto) {
    return htmlspecialchars((string)$texto);
}

// Cuenta las piezas que hay en el carrito (tabla carrito)
function contarCarrito($conexion) {
    $resultado = mysqli_query($conexion, "SELECT COALESCE(SUM(cantidad),0) AS total FROM carrito");
    $fila = $resultado ? mysqli_fetch_assoc($resultado) : null;
    return $fila ? (int)$fila['total'] : 0;
}

// ¿Hay sesión de administrador?
function esAdmin() {
    return !empty($_SESSION['admin']);
}

// Mensaje que se muestra una sola vez (después de redirigir)
function tomarFlash() {
    if (isset($_SESSION['flash'])) {
        $mensaje = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $mensaje;
    }
    return "";
}
