<?php
// ===============================================
// CONEXION A LA BASE DE DATOS (MySQL / MariaDB)
// En XAMPP (localhost) los valores normales son:
//   servidor = localhost · usuario = root · contraseña = "" · base = gamestore
// En Docker se cambian con las variables DB_HOST, DB_USER, DB_PASSWORD y DB_NAME
// ===============================================

// Si una consulta falla, mysqli_query regresa false y el codigo puede revisarlo
mysqli_report(MYSQLI_REPORT_OFF);

// ===============================================
// DATOS DEL HOSTING (para publicar la pagina en internet)
// Llena estos cuatro datos con los que te da el panel del hosting gratuito.
// Si los dejas vacios, se usan las variables de entorno o los valores de XAMPP.
// Ejemplo con InfinityFree:
//   servidor = sql104.infinityfree.com
//   usuario  = if0_12345678
//   password = la contraseña que elegiste al crear la base
//   base     = if0_12345678_gamestore
// ===============================================
$datosHosting = [
    'servidor' => '',
    'usuario'  => '',
    'password' => '',
    'base'     => '',
];

$dbHost = $datosHosting['servidor'] !== '' ? $datosHosting['servidor'] : (getenv('DB_HOST') !== false ? getenv('DB_HOST') : 'localhost');
$dbUser = $datosHosting['usuario'] !== '' ? $datosHosting['usuario'] : (getenv('DB_USER') !== false ? getenv('DB_USER') : 'root');
$dbPass = $datosHosting['password'] !== '' ? $datosHosting['password'] : (getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : '');
$dbName = $datosHosting['base'] !== '' ? $datosHosting['base'] : (getenv('DB_NAME') !== false ? getenv('DB_NAME') : 'gamestore');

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
// CONSULTAS PREPARADAS
// Todas las consultas que reciben datos del usuario usan mysqli_prepare
// para evitar inyeccion de SQL.
// Uso:  $stmt = consulta($conexion, "SELECT * FROM juegos WHERE id = ?", "i", [$id]);
//       $filas = filas($stmt);
// ===============================================
function consulta($conexion, $sql, $tipos = "", $valores = []) {
    $stmt = mysqli_prepare($conexion, $sql);
    if (!$stmt) {
        return false;
    }

    if ($tipos !== "") {
        $argumentos = [$tipos];
        foreach ($valores as $i => $valor) {
            $argumentos[] = &$valores[$i];
        }
        call_user_func_array([$stmt, 'bind_param'], $argumentos);
    }

    if (!mysqli_stmt_execute($stmt)) {
        return false;
    }

    return $stmt;
}

// Regresa todas las filas de una consulta preparada ya ejecutada
function filas($stmt) {
    $lista = [];
    if (!$stmt) {
        return $lista;
    }

    $resultado = mysqli_stmt_get_result($stmt);
    if ($resultado) {
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $lista[] = $fila;
        }
    }

    return $lista;
}

// Limpia un texto que se va a mostrar (no se usa para consultas)
function limpiar($conexion, $texto) {
    return trim((string)$texto);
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
