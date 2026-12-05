<?php
// Cabecera compartida: HUD de navegación
// Antes de incluirla cada página hace session_start() e include "conexion.php"
if (!isset($titulo)) {
    $titulo = "GameStore";
}

$enCarrito = contarCarrito($conexion);
$flash = tomarFlash();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo h($titulo); ?></title>
<link rel="stylesheet" href="estilos.css">
</head>
<body>

<header class="hud">
    <div class="hud__inner">

        <a class="brand" href="index.php">
            <img class="brand__photo" src="../img/yo.jpg" alt="Angel Isaac Dominguez Espinoza">
            <span class="brand__mark">▚</span> GAMESTORE
        </a>

        <nav class="hud__nav">
            <a href="index.php">Lobby</a>
            <a href="demjuegos.php">Catálogo</a>
            <a href="carrito.php">Carrito <span class="pill"><?php echo $enCarrito; ?></span></a>

            <?php if (esAdmin()) { ?>
                <a class="is-admin" href="admin.php">Admin</a>
            <?php } ?>

            <?php if (isset($_SESSION['id'])) { ?>
                <a href="cerrar_sesion.php">Salir · <?php echo h($_SESSION['usuario']); ?></a>
            <?php } elseif (esAdmin()) { ?>
                <a class="is-admin" href="cerrar_sesion.php">Salir · admin</a>
            <?php } else { ?>
                <a href="login.php">Entrar</a>
            <?php } ?>
        </nav>

        <form class="hud__search" action="buscar.php" method="GET">
            <input type="text" name="busqueda" placeholder="Buscar juego..." aria-label="Buscar juego">
            <button type="submit">Ir</button>
        </form>

    </div>
</header>

<main>
<?php if ($flash !== "") { ?>
    <div class="flash"><?php echo h($flash); ?></div>
<?php } ?>
