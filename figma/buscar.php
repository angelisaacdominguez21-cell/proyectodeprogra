<?php
session_start();
include "conexion.php";

// Datos del formulario de búsqueda y filtros
$busquedaTexto = isset($_GET['busqueda']) ? trim($_GET['busqueda']) : '';
$categoriaTexto = isset($_GET['categoria']) ? trim($_GET['categoria']) : '';
$precio = isset($_GET['precio']) ? $_GET['precio'] : '';
$orden = isset($_GET['orden']) ? $_GET['orden'] : '';

$busqueda = limpiar($conexion, $busquedaTexto);
$categoria = limpiar($conexion, $categoriaTexto);

// La consulta se arma con los filtros elegidos (textos escapados)
$sql = "SELECT * FROM juegos WHERE nombre LIKE '%$busqueda%'";

if ($categoria !== '') {
    $sql .= " AND categoria = '$categoria'";
}

if ($precio === 'menos500') {
    $sql .= " AND precio < 500";
} elseif ($precio === '500a800') {
    $sql .= " AND precio BETWEEN 500 AND 800";
} elseif ($precio === '800a1000') {
    $sql .= " AND precio > 800 AND precio <= 1000";
} elseif ($precio === 'mas1000') {
    $sql .= " AND precio > 1000";
}

if ($orden === 'menor') {
    $sql .= " ORDER BY precio ASC";
} elseif ($orden === 'mayor') {
    $sql .= " ORDER BY precio DESC";
} else {
    $sql .= " ORDER BY nombre ASC";
}

$resultado = mysqli_query($conexion, $sql);
$juegos = [];
if ($resultado) {
    while ($fila = mysqli_fetch_assoc($resultado)) {
        $juegos[] = $fila;
    }
}

$categorias = mysqli_query($conexion, "SELECT DISTINCT categoria FROM juegos ORDER BY categoria");

$titulo = "Buscar · GameStore";
$volverTarjeta = 'buscar.php';
include "header.php";
?>

<div class="section__head">
    <div>
        <span class="kicker">Buscador</span>
        <h1><?php echo $busquedaTexto !== '' ? 'Resultados para "' . h($busquedaTexto) . '"' : 'Catálogo de videojuegos'; ?></h1>
    </div>
    <span class="muted"><?php echo count($juegos); ?> juego(s)</span>
</div>

<form class="panel filters" method="GET" action="buscar.php">

    <div class="field">
        <label for="busqueda">Buscar</label>
        <input type="text" id="busqueda" name="busqueda" value="<?php echo h($busquedaTexto); ?>" placeholder="Nombre del juego">
    </div>

    <div class="field">
        <label for="categoria">Categoría</label>
        <select id="categoria" name="categoria">
            <option value="">Todas</option>
            <?php if ($categorias) { while ($cat = mysqli_fetch_assoc($categorias)) { ?>
                <option value="<?php echo h($cat['categoria']); ?>" <?php if ($categoriaTexto === $cat['categoria']) echo 'selected'; ?>><?php echo h($cat['categoria']); ?></option>
            <?php } } ?>
        </select>
    </div>

    <div class="field">
        <label for="precio">Precio</label>
        <select id="precio" name="precio">
            <option value="">Cualquiera</option>
            <option value="menos500" <?php if ($precio === 'menos500') echo 'selected'; ?>>Menos de $500</option>
            <option value="500a800" <?php if ($precio === '500a800') echo 'selected'; ?>>$500 - $800</option>
            <option value="800a1000" <?php if ($precio === '800a1000') echo 'selected'; ?>>$800 - $1,000</option>
            <option value="mas1000" <?php if ($precio === 'mas1000') echo 'selected'; ?>>Más de $1,000</option>
        </select>
    </div>

    <div class="field">
        <label for="orden">Ordenar</label>
        <select id="orden" name="orden">
            <option value="">Nombre (A-Z)</option>
            <option value="menor" <?php if ($orden === 'menor') echo 'selected'; ?>>Precio: menor a mayor</option>
            <option value="mayor" <?php if ($orden === 'mayor') echo 'selected'; ?>>Precio: mayor a menor</option>
        </select>
    </div>

    <button class="btn" type="submit">Aplicar filtros</button>
    <a class="btn btn--ghost" href="buscar.php">Limpiar</a>

</form>

<br>

<?php if (empty($juegos)) { ?>

    <div class="panel empty">No se encontraron juegos con esos filtros.</div>

<?php } else { ?>

    <div class="vault">
        <?php foreach ($juegos as $j) { include "tarjeta_juego.php"; } ?>
    </div>

<?php } ?>

<?php include "footer.php"; ?>
