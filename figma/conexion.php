<?php
// ===============================================
// CONEXIÓN A LA BASE DE DATOS
// mysqli_connect tiene 4 parámetros: servidor, usuario, contraseña y base de datos
// En el hosting cambia estos 4 datos por los tuyos
// ===============================================

// Si una consulta falla, mysqli_query regresa false y así funciona el "or die(...)"
mysqli_report(MYSQLI_REPORT_OFF);

$conexion = mysqli_connect(
"sql123.epizy.com",
"epiz_xxxxx",
"password",
"epiz_xxxxx_gamestore"
); or die("Problemas con la conexion");

mysqli_set_charset($conexion, "utf8mb4");   // para que se vean bien los acentos y emojis

// Misma hora en PHP y en MySQL (México)
date_default_timezone_set("America/Mexico_City");
mysqli_query($conexion, "SET time_zone = '-06:00'");

// CLAVE SECRETA PARA REGISTRAR ADMINISTRADORES
// Quien la escriba en el registro se crea como administrador.
// Cámbiala por una tuya y no la compartas.
$claveAdministrador = "GameStore-Admin-2026";

// ===============================================
// LIMPIAR UN TEXTO antes de meterlo en una consulta
// trim                       = quita los espacios del inicio y del final
// htmlspecialchars           = convierte < > " ' en texto normal (nadie puede meter código HTML)
// mysqli_real_escape_string  = protege las comillas para que nadie meta código SQL
// ===============================================
function limpiar($conexion, $texto) {
    return mysqli_real_escape_string($conexion, htmlspecialchars(trim($texto)));
}
?>
