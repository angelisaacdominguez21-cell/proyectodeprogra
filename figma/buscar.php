<?php
session_start();
include "conexion.php";

/* LO QUE ELIGIÓ EL USUARIO (si no eligió nada, se queda vacío) */

$busqueda = "";
if (isset($_GET['busqueda'])) {
    $busqueda = limpiar($conexion, $_GET['busqueda']);
}

$categoria = 0;
if (isset($_GET['categoria'])) {
    $categoria = (int)$_GET['categoria'];     // (int) = número entero
}

$plataforma = "";
if (isset($_GET['plataforma'])) {
    $plataforma = limpiar($conexion, $_GET['plataforma']);
}

$precio = "";
if (isset($_GET['precio'])) {
    $precio = $_GET['precio'];
}

$orden = "";
if (isset($_GET['orden'])) {
    $orden = $_GET['orden'];
}

/* ARMAR LA CONSULTA: se empieza con el SELECT y se le van pegando los filtros con AND */
// LIKE '%texto%' = que el nombre contenga ese texto (si no escribió nada, salen todos)

$sql = "SELECT j.*, c.nombre AS categoria FROM juegos j INNER JOIN categorias c ON c.id=j.categoria_id WHERE j.activo=1 AND j.nombre LIKE '%$busqueda%'";

if ($categoria > 0) {
    $sql = $sql . " AND j.categoria_id=$categoria";
}

if ($plataforma != "") {
    $sql = $sql . " AND j.plataforma='$plataforma'";
}

if ($precio == "menos500") {
    $sql = $sql . " AND j.precio < 500";
} elseif ($precio == "500a800") {
    $sql = $sql . " AND j.precio BETWEEN 500 AND 800";
} elseif ($precio == "800a1000") {
    $sql = $sql . " AND j.precio > 800 AND j.precio <= 1000";
} elseif ($precio == "mas1000") {
    $sql = $sql . " AND j.precio > 1000";
}

if ($orden == "menor") {
    $sql = $sql . " ORDER BY j.precio ASC";
} elseif ($orden == "mayor") {
    $sql = $sql . " ORDER BY j.precio DESC";
} else {
    $sql = $sql . " ORDER BY j.nombre ASC";
}

$resultados = mysqli_query($conexion, $sql) or die("Problemas en el select" . mysqli_error($conexion));

/* SELECT: categorías para el filtro */
$categorias = mysqli_query($conexion, "SELECT * FROM categorias ORDER BY nombre") or die("Problemas en el select" . mysqli_error($conexion));

/* CUÁNTOS PRODUCTOS LLEVA EN EL CARRITO (para el botón de arriba) */
$enCarrito = 0;
if (isset($_SESSION['carrito'])) {
    $enCarrito = array_sum($_SESSION['carrito']);   // suma las cantidades
}

?>


<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Resultados GameStore</title>

<style>

body{
    background:#081120;
    font-family:Arial,sans-serif;
    color:white;
    margin:0;
}

.banner{
    background:#091628;
    padding:20px;
    text-align:center;
}

.buscador{
    padding:20px;
    text-align:center;
}

.buscador input{
    width:400px;
    max-width:65%;
    padding:12px;
    border-radius:10px;
    border:none;
    background:#13213d;
    color:white;
}

.buscador button{
    padding:12px 20px;
    background:#4c53ff;
    border:none;
    color:white;
    border-radius:10px;
    cursor:pointer;
}

.buscador button:hover{
    background:#7165ff;
}

.contenedor{
    display:flex;
}

.filtros{
    width:250px;
    background:#091628;
    padding:20px;
    min-height:100vh;
}

.filtros h3{
    margin-bottom:20px;
}

.filtros label{
    display:block;
    margin:10px 0;
}

.filtros select{
    width:100%;
    padding:10px;
    border-radius:8px;
    border:none;
    background:#13213d;
    color:white;
    margin-bottom:10px;
}

.filtros button{
    width:100%;
    padding:10px;
    margin-top:15px;
    background:#4c53ff;
    border:none;
    color:white;
    border-radius:8px;
    cursor:pointer;
}

.filtros button:hover{
    background:#7165ff;
}

.resultados{
    flex:1;
    padding:20px;
}

.grid{
    display:grid;
    grid-template-columns:repeat(auto-fill,minmax(220px,1fr));
    gap:20px;
}

.card{
    background:#0f1b31;
    border-radius:10px;
    overflow:hidden;
    transition:0.3s;
}

.card:hover{
    transform:translateY(-5px);
}

.card img{
    width:100%;
    height:240px;
    object-fit:cover;
}

.info{
    padding:15px;
}

.precio{
    color:#00ff80;
    font-weight:bold;
    margin:10px 0;
}

.btn{
    display:block;
    background:#4c53ff;
    text-align:center;
    padding:10px;
    border-radius:7px;
    color:white;
    text-decoration:none;
    transition:0.3s;
}

.btn:hover{
    background:#7165ff;
}

.barra{
    display:flex;
    flex-wrap:wrap;
    justify-content:space-between;
    align-items:center;
    gap:10px;
    background:#050d1a;
    padding:12px 20px;
}

.barra .logo{
    color:#38bdf8;
    font-weight:bold;
    font-size:20px;
    text-decoration:none;
}

.barra nav{
    display:flex;
    flex-wrap:wrap;
    gap:8px;
}

.barra nav a{
    color:white;
    text-decoration:none;
    background:#13213d;
    padding:8px 14px;
    border-radius:8px;
}

.barra nav a:hover{
    background:#4c53ff;
}

.foto{
    position:relative;
}

.agotado{
    position:absolute;
    top:10px;
    left:10px;
    background:#b42318;
    color:white;
    font-weight:bold;
    padding:5px 10px;
    border-radius:6px;
}

.categoria{
    display:inline-block;
    background:#203f78;
    color:#cfe0ff;
    font-size:13px;
    padding:3px 8px;
    border-radius:6px;
}

.descripcion{
    color:#c8d3e6;
    font-size:14px;
    display:-webkit-box;
    -webkit-line-clamp:2;
    -webkit-box-orient:vertical;
    overflow:hidden;
}

details{
    margin:10px 0;
    background:#13213d;
    border-radius:7px;
    padding:8px 10px;
}

details summary{
    cursor:pointer;
    color:#38bdf8;
    font-weight:bold;
}

details p{
    margin:8px 0 0;
    font-size:14px;
    color:#dbe4f3;
}

.no-disponible{
    color:#ff7777;
    margin-top:10px;
    font-weight:bold;
}

.no-encontrado{
    background:#0f1b31;
    padding:25px;
    border-radius:10px;
    text-align:center;
    color:#ccc;
}

.volver{
    display:inline-block;
    margin-top:20px;
    background:#203f78;
    padding:10px 20px;
    border-radius:8px;
    color:white;
    text-decoration:none;
}

@media(max-width:700px){

    .contenedor{
        flex-direction:column;
    }

    .filtros{
        width:auto;
        min-height:auto;
    }

    .resultados{
        padding:15px;
    }

}

</style>

</head>

<body>

<!-- BARRA DE NAVEGACIÓN -->

<div class="barra">

<a href="index.php" class="logo">🎮 GameStore</a>

<nav>
<a href="index.php">🏠 Inicio</a>
<a href="carrito.php">🛒 Carrito (<?php echo $enCarrito; ?>)</a>
<?php if (isset($_SESSION['id'])) { ?>
<a href="cerrar_sesion.php">🚪 Cerrar sesión (<?php echo $_SESSION['usuario']; ?>)</a>
<?php } else { ?>
<a href="login.php">👤 Iniciar sesión</a>
<?php } ?>
</nav>

</div>

<!-- BANNER -->

<div class="banner">

<h2>🎮 Todos los juegos en un solo lugar</h2>

</div>

<!-- BUSCADOR -->

<div class="buscador">

<form method="GET">

<input
type="text"
name="busqueda"
placeholder="🔍 Buscar juego"
value="<?php echo $busqueda; ?>">

<button type="submit">
Buscar
</button>

</form>

</div>

<div class="contenedor">

<!-- FILTROS -->

<div class="filtros">

<form method="GET">

<input type="hidden" name="busqueda" value="<?php echo $busqueda; ?>">

<h3>Filtros</h3>

<h4>Categoría</h4>

<select name="categoria">
    <option value="0">Todas</option>
    <?php while ($cat = mysqli_fetch_array($categorias)) { ?>
        <option value="<?php echo $cat['id']; ?>" <?php if ($categoria == $cat['id']) echo "selected"; ?>>
            <?php echo $cat['nombre']; ?>
        </option>
    <?php } ?>
</select>

<h4>Plataforma</h4>

<label><input type="radio" name="plataforma" value="" <?php if ($plataforma == '') echo "checked"; ?>> Todas</label>

<label><input type="radio" name="plataforma" value="PC" <?php if ($plataforma == 'PC') echo "checked"; ?>> PC</label>

<label><input type="radio" name="plataforma" value="PlayStation" <?php if ($plataforma == 'PlayStation') echo "checked"; ?>> PlayStation</label>

<label><input type="radio" name="plataforma" value="Xbox" <?php if ($plataforma == 'Xbox') echo "checked"; ?>> Xbox</label>

<label><input type="radio" name="plataforma" value="Nintendo Switch" <?php if ($plataforma == 'Nintendo Switch') echo "checked"; ?>> Nintendo Switch</label>

<br>

<h4>Precio</h4>

<label><input type="radio" name="precio" value="" <?php if ($precio == '') echo "checked"; ?>> Cualquiera</label>

<label><input type="radio" name="precio" value="menos500" <?php if ($precio == 'menos500') echo "checked"; ?>> Menos de $500</label>

<label><input type="radio" name="precio" value="500a800" <?php if ($precio == '500a800') echo "checked"; ?>> $500 - $800</label>

<label><input type="radio" name="precio" value="800a1000" <?php if ($precio == '800a1000') echo "checked"; ?>> $800 - $1,000</label>

<label><input type="radio" name="precio" value="mas1000" <?php if ($precio == 'mas1000') echo "checked"; ?>> Más de $1,000</label>

<br>

<h4>Ordenar</h4>

<select name="orden">
    <option value="">Nombre (A-Z)</option>
    <option value="menor" <?php if ($orden == 'menor') echo "selected"; ?>>Precio: menor a mayor</option>
    <option value="mayor" <?php if ($orden == 'mayor') echo "selected"; ?>>Precio: mayor a menor</option>
</select>

<button type="submit">Aplicar filtros</button>

</form>

<a href="buscar.php" class="volver">
Limpiar filtros
</a>

<a href="index.php" class="volver">
Volver a GameStore
</a>

</div>

<!-- RESULTADOS -->

<div class="resultados">

<h2>

<?php if ($busqueda != '') { ?>
Resultados para "<?php echo $busqueda; ?>"
<?php } else { ?>
Catálogo de videojuegos
<?php } ?>

</h2>

<p><?php echo mysqli_num_rows($resultados); ?> juego(s) encontrado(s)</p>

<br>

<div class="grid">

<?php

if (mysqli_num_rows($resultados) == 0) {

    echo "<div class='no-encontrado'>
    No se encontraron juegos.
    </div>";

}

while ($juego = mysqli_fetch_array($resultados)) {

?>

<div class="card">

<div class="foto">

<img
src="../img/<?php echo $juego['imagen']; ?>"
alt="<?php echo $juego['nombre']; ?>">

<?php if ($juego['stock'] <= 0) { ?>
<span class="agotado">AGOTADO</span>
<?php } ?>

</div>

<div class="info">

<span class="categoria">
<?php echo $juego['categoria']; ?>
</span>

<h3>

<?php echo $juego['nombre']; ?>

</h3>

<p class="descripcion">

<?php echo $juego['descripcion']; ?>

</p>

<p class="precio">

$<?php echo number_format($juego['precio'], 2); ?> MXN

</p>

<!-- DETALLES DEL PRODUCTO (se abren con un clic) -->

<details>
<summary>Ver detalles</summary>
<p><?php echo $juego['descripcion']; ?></p>
<p><b>Plataforma:</b> <?php echo $juego['plataforma']; ?></p>
<p><b>Categoría:</b> <?php echo $juego['categoria']; ?></p>
<p><b>Disponibles:</b> <?php echo $juego['stock']; ?> pieza(s)</p>
</details>

<?php if ($juego['stock'] > 0) { ?>

<a
href="carrito.php?agregar=<?php echo $juego['id']; ?>"
class="btn">

🛒 Agregar al carrito

</a>

<?php } else { ?>

<p class="no-disponible">
Agotado: producto no disponible en inventario.
</p>

<?php } ?>

</div>

</div>

<?php

}

?>

</div>

</div>

</div>

</body>
</html>
