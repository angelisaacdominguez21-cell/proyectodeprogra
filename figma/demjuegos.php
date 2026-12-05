<?php
session_start();
include "conexion.php";

/* Categoría elegida en los chips:
   inicio = todos · top = más caros · descargas = más vendidos · otro = nombre de categoría */
$categoria = isset($_GET['categoria']) ? trim($_GET['categoria']) : 'inicio';

$tituloPagina = "Catálogo";
$sql = "";

if ($categoria === 'inicio') {
    $tituloPagina = "Todos los juegos";
    $sql = "SELECT * FROM juegos ORDER BY nombre ASC";
} elseif ($categoria === 'top') {
    $tituloPagina = "Top juegos · los más caros";
    $sql = "SELECT * FROM juegos ORDER BY precio DESC";
} elseif ($categoria === 'descargas') {
    $tituloPagina = "Más vendidos";
    $sql = "SELECT j.*, (SELECT COALESCE(SUM(d.cantidad),0) FROM detalle_ventas d WHERE d.juego_id = j.id) AS vendidos
            FROM juegos j ORDER BY vendidos DESC, j.id DESC";
} else {
    $categoriaEsc = limpiar($conexion, $categoria);
    $tituloPagina = "Juegos de " . $categoria;
    $sql = "SELECT * FROM juegos WHERE categoria = '$categoriaEsc' ORDER BY nombre ASC";
}

$resultado = mysqli_query($conexion, $sql);
$juegos = [];
if ($resultado) {
    while ($fila = mysqli_fetch_assoc($resultado)) {
        $juegos[] = $fila;
    }
}

$categorias = mysqli_query($conexion, "SELECT DISTINCT categoria FROM juegos ORDER BY categoria");

$titulo = $tituloPagina . " · GameStore";
$volverTarjeta = 'demjuegos.php';
include "header.php";
?>

<div class="section__head">
    <div>
        <span class="kicker">Catálogo</span>
        <h1><?php echo h($tituloPagina); ?></h1>
    </div>
    <span class="muted"><?php echo count($juegos); ?> juego(s)</span>
</div>

<div class="chips">
    <a class="chip <?php if ($categoria === 'inicio') echo 'is-active'; ?>" href="demjuegos.php?categoria=inicio">Todos</a>
    <a class="chip <?php if ($categoria === 'top') echo 'is-active'; ?>" href="demjuegos.php?categoria=top">Top</a>
    <a class="chip <?php if ($categoria === 'descargas') echo 'is-active'; ?>" href="demjuegos.php?categoria=descargas">Más vendidos</a>
    <?php if ($categorias) { while ($cat = mysqli_fetch_assoc($categorias)) { ?>
        <a class="chip <?php if ($categoria === $cat['categoria']) echo 'is-active'; ?>" href="demjuegos.php?categoria=<?php echo urlencode($cat['categoria']); ?>"><?php echo h($cat['categoria']); ?></a>
    <?php } } ?>
</div>

<?php if (empty($juegos)) { ?>

    <div class="panel empty">No hay juegos en esta categoría.</div>

<?php } else { ?>

    <div class="vault">
        <?php foreach ($juegos as $j) { include "tarjeta_juego.php"; } ?>
    </div>

<?php } ?>

<?php include "footer.php"; ?>
