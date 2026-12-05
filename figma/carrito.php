<?php
session_start();
include "conexion.php";

// El carrito se guarda en la sesión así:  [id del juego => cantidad]
if (!isset($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

// ===============================================
// 1. AGREGAR un producto (o sumar 1 más)
// ===============================================
if (isset($_GET['agregar'])) {
    $id = (int)$_GET['agregar'];

    // SELECT: ¿cuántas piezas hay de ese juego?
    $registros = mysqli_query($conexion, "SELECT stock FROM juegos WHERE id=$id AND activo=1") or die("Problemas en el select" . mysqli_error($conexion));
    $reg = mysqli_fetch_array($registros);

    // ¿Cuántas lleva ya en el carrito?
    $cantidad = 0;
    if (isset($_SESSION['carrito'][$id])) {
        $cantidad = $_SESSION['carrito'][$id];
    }

    if (!$reg) {
        $_SESSION['mensaje'] = "❌ Ese producto no existe.";
    } elseif ($cantidad < $reg['stock']) {
        $_SESSION['carrito'][$id] = $cantidad + 1;
    } else {
        $_SESSION['mensaje'] = "❌ No hay más unidades disponibles en inventario.";
    }
    header("Location: carrito.php");
    exit;
}

// ===============================================
// 2. RESTAR un producto
// ===============================================
if (isset($_GET['restar'])) {
    $id = (int)$_GET['restar'];
    if (isset($_SESSION['carrito'][$id])) {
        $_SESSION['carrito'][$id] = $_SESSION['carrito'][$id] - 1;
        if ($_SESSION['carrito'][$id] <= 0) {
            unset($_SESSION['carrito'][$id]);
        }
    }
    header("Location: carrito.php");
    exit;
}

// ===============================================
// 3. ELIMINAR un producto completo
// ===============================================
if (isset($_GET['eliminar'])) {
    $id = (int)$_GET['eliminar'];
    unset($_SESSION['carrito'][$id]);
    header("Location: carrito.php");
    exit;
}

// ===============================================
// 4. VACIAR el carrito
// ===============================================
if (isset($_GET['vaciar'])) {
    $_SESSION['carrito'] = [];
    header("Location: carrito.php");
    exit;
}

// Mensaje que dejó alguna de las acciones de arriba
$mensaje = "";
if (isset($_SESSION['mensaje'])) {
    $mensaje = $_SESSION['mensaje'];
    unset($_SESSION['mensaje']);
}

// SELECT: historial de compras del usuario (solo si inició sesión)
$misCompras = null;
if (isset($_SESSION['id'])) {
    $idUsuario = $_SESSION['id'];
    $misCompras = mysqli_query($conexion, "SELECT * FROM ventas WHERE usuario_id=$idUsuario ORDER BY fecha DESC") or die("Problemas en el select" . mysqli_error($conexion));
}

$total = 0;
$hayProblemaStock = false;
?>


<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Carrito GameStore</title>

<style>

ul{
    line-height:1.8;
}

h3{
    color:#00ff99;
}

hr{
    margin:30px 0;
}

body{
    background:#071426;
    font-family:Arial;
    color:white;
    margin:0;
}

.btn-menu{
    display:inline-block;
    padding:12px 20px;
    background:#203f78;
    color:white;
    text-decoration:none;
    border-radius:8px;
    font-weight:bold;
    margin-bottom:20px;
    transition:.3s;
}

.btn-menu:hover{
    background:#4c53ff;
    color:white;
}

.mensaje{
    margin-top:15px;
    padding:15px;
    border-radius:10px;
    background:#12294d;
    text-align:center;
    font-weight:bold;
    color:#ffffff;
    overflow-wrap:anywhere;
}

.aviso{
    color:#fbbf24;
    font-weight:bold;
}

.contenedor{
    width:95%;
    margin:auto;
    padding:20px;
    box-sizing:border-box;   /* sin esto, 95% + padding se sale de la pantalla en celular */
    display:grid;
    grid-template-columns:2fr 1fr;
    gap:20px;
}

.panel{
    background:#0b1f3b;
    padding:20px;
    border-radius:15px;
}

.panel-ancho{
    width:95%;
    margin:0 auto 20px;
    box-sizing:border-box;
}

.item{
    display:flex;
    align-items:center;
    justify-content:space-between;
    padding:15px;
    margin-bottom:15px;
    background:#12294d;
    border-radius:10px;
}

.item img{
    width:70px;
    height:90px;
    object-fit:cover;
}

.info{
    flex:1;
    margin-left:20px;
}

.contador{
    display:flex;
    align-items:center;
    gap:10px;
}

.contador button{
    width:35px;
    height:35px;
    background:#203f78;
    color:white;
    border:none;
    border-radius:5px;
    cursor:pointer;
    font-size:18px;
}

.contador button:hover{
    background:#4c53ff;
}

.contador .eliminar{
    background:#b42318;
}

.contador a{
    text-decoration:none;
}

.precio{
    color:#00ff99;
    font-weight:bold;
}

.resumen h2{
    margin-bottom:20px;
}

.total{
    font-size:28px;
    color:#00ff99;
    margin-top:20px;
}

input{
    width:100%;
    padding:12px;
    margin-bottom:10px;
    box-sizing:border-box;
    background:#10203d;
    border:none;
    border-radius:8px;
    color:white;
}

.btn-pagar{
    width:100%;
    padding:15px;
    background:#4c53ff;
    border:none;
    border-radius:10px;
    color:white;
    font-size:18px;
    cursor:pointer;
    text-align:center;
    text-decoration:none;
    display:inline-block;
    box-sizing:border-box;
}

.btn-pagar:hover{
    background:#7165ff;
}

.btn-pagar:disabled{
    opacity:.5;
    cursor:not-allowed;
}

.btn-vaciar{
    display:inline-block;
    padding:10px 16px;
    background:#b42318;
    color:white;
    text-decoration:none;
    border-radius:8px;
    font-weight:bold;
}

.vacio{
    text-align:center;
    padding:30px;
    color:#aaa;
}

table{
    width:100%;
    border-collapse:collapse;
}

th, td{
    padding:12px;
    border-bottom:1px solid #29456c;
    text-align:left;
}

th{
    color:#00ff99;
    background:#12294d;
}

.tabla{
    overflow-x:auto;
}

@media(max-width:750px){

    .contenedor{
        grid-template-columns:1fr;
    }

    .item{
        flex-wrap:wrap;
        gap:10px;
    }
}

</style>

</head>

<body>

<div style="padding:20px 2.5% 0;">

    <a href="index.php" class="btn-menu">
        ← Regresar al menú
    </a>

</div>

<div class="contenedor">

<!-- CARRITO DE COMPRAS -->

<div class="panel">

<h2>🛒 Carrito de Compras</h2>

<?php

if ($mensaje != "") {
    echo "<div class='mensaje'>" . $mensaje . "</div>";
}

if (empty($_SESSION['carrito'])) {

    echo "<div class='vacio'>Tu carrito está vacío.</div>";

} else {

    foreach ($_SESSION['carrito'] as $id => $cantidad) {

        // SELECT: los datos de cada juego del carrito
        $registros = mysqli_query($conexion, "SELECT * FROM juegos WHERE id=$id AND activo=1") or die("Problemas en el select" . mysqli_error($conexion));
        $juego = mysqli_fetch_array($registros);

        // Si el admin lo borró u ocultó, se quita del carrito
        if (!$juego) {
            unset($_SESSION['carrito'][$id]);
            continue;
        }

        $subtotal = $juego['precio'] * $cantidad;

        $total += $subtotal;

?>

<div class="item">

    <img
    src="../img/<?php echo $juego['imagen']; ?>"
    alt="Imagen del juego">

    <div class="info">

        <h3>
        <?php echo $juego['nombre']; ?>
        </h3>

        <p class="precio">
        $<?php echo number_format($juego['precio'], 2); ?> MXN
        </p>

        <p>
        Stock: <?php echo $juego['stock']; ?>
        </p>

        <?php if ($cantidad > $juego['stock']) { ?>
        <p class="aviso">⚠️ Solo quedan <?php echo $juego['stock']; ?>. Baja la cantidad para poder comprar.</p>
        <?php $hayProblemaStock = true; } ?>

        <p>
        Subtotal: $<?php echo number_format($subtotal, 2); ?> MXN
        </p>

    </div>

    <div class="contador">

        <a href="?restar=<?php echo $id; ?>">
            <button type="button">-</button>
        </a>

        <span><?php echo $cantidad; ?></span>

        <a href="?agregar=<?php echo $id; ?>">
            <button type="button">+</button>
        </a>

        <a href="?eliminar=<?php echo $id; ?>" title="Eliminar">
            <button type="button" class="eliminar">🗑</button>
        </a>

    </div>

</div>

<?php
    }
?>

<a href="?vaciar=1" class="btn-vaciar" onclick="return confirm('¿Vaciar el carrito?')">Vaciar carrito</a>

<?php
}
?>

</div>

<!-- RESUMEN DEL PEDIDO -->

<div class="panel resumen">

<h2>📦 Resumen del Pedido</h2>

<p>Tu compra es de:</p>

<div class="total">
$<?php echo number_format($total, 2); ?> MXN
</div>

<hr>

<?php if (empty($_SESSION['carrito'])) { ?>

<p>Agrega videojuegos para poder comprar.</p>
<a href="buscar.php" class="btn-pagar">Ver catálogo</a>

<?php } elseif (!isset($_SESSION['id'])) { ?>

<div class="mensaje">Inicia sesión para poder pagar.</div>
<br>
<a href="login.php" class="btn-pagar">Iniciar sesión</a>

<?php } elseif ($hayProblemaStock) { ?>

<div class="mensaje">Corrige las cantidades marcadas con ⚠️ para continuar.</div>

<?php } else { ?>

<a href="finalizar_compra.php" class="btn-pagar">Finalizar compra →</a>

<?php } ?>

<br><br>
<a href="buscar.php" class="btn-menu" style="width:100%; text-align:center; box-sizing:border-box;">Seguir comprando</a>

</div>

</div>

<!-- MIS COMPRAS -->

<?php if ($misCompras && mysqli_num_rows($misCompras) > 0) { ?>

<div class="panel panel-ancho">

    <h2>🧾 Mis compras</h2>

    <div class="tabla">
        <table>
            <tr><th>Pedido</th><th>Fecha</th><th>Total</th><th></th></tr>
            <?php while ($c = mysqli_fetch_array($misCompras)) { ?>
                <tr>
                    <td>#<?php echo $c['id']; ?></td>
                    <td><?php echo $c['fecha']; ?></td>
                    <td>$<?php echo number_format($c['total'], 2); ?> MXN</td>
                    <td><a href="finalizar_compra.php?pedido=<?php echo $c['id']; ?>" class="btn-menu" style="margin:0;">Ver</a></td>
                </tr>
            <?php } ?>
        </table>
    </div>

</div>

<?php } ?>

</body>
</html>
