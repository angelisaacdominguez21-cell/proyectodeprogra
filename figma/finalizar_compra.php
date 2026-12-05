<?php
session_start();
include "conexion.php";

// Para finalizar la compra hay que iniciar sesión
if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit;
}

$idUsuario = $_SESSION['id'];
$mensaje = "";

// El carrito está en la sesión así:  [id del juego => cantidad]
$carrito = [];
if (isset($_SESSION['carrito'])) {
    $carrito = $_SESSION['carrito'];
}

// ===============================================
// 1. SELECT: datos del comprador (los toma de su cuenta)
// ===============================================
$registros = mysqli_query($conexion, "SELECT usuario, correo FROM usuarios WHERE id=$idUsuario") or die("Problemas en el select" . mysqli_error($conexion));
$comprador = mysqli_fetch_array($registros);

// ===============================================
// 2. CONFIRMAR LA COMPRA
// ===============================================
if (isset($_POST['confirmar'])) {

    // Datos de la tarjeta (ficticios): solo se revisan, NO se guardan
    $tarjeta = str_replace(" ", "", $_POST['tarjeta']);   // quita los espacios
    $fecha   = trim($_POST['fecha']);
    $cvv     = trim($_POST['cvv']);
    $titular = trim($_POST['titular']);

    $mes  = (int)substr($fecha, 0, 2);          // "12/29" -> 12
    $anio = 2000 + (int)substr($fecha, 3, 2);   // "12/29" -> 2029

    if ($tarjeta == "" || $fecha == "" || $cvv == "" || $titular == "") {
        $mensaje = "❌ Completa todos los campos del pago.";
    } elseif (strlen($tarjeta) != 16 || !is_numeric($tarjeta)) {
        $mensaje = "❌ La tarjeta debe tener 16 dígitos.";
    } elseif (strlen($fecha) != 5 || substr($fecha, 2, 1) != "/" || $mes < 1 || $mes > 12) {
        $mensaje = "❌ La fecha debe tener formato MM/AA.";
    } elseif ($anio < date("Y") || ($anio == date("Y") && $mes < date("n"))) {
        $mensaje = "❌ La tarjeta está vencida.";
    } elseif (strlen($cvv) < 3 || strlen($cvv) > 4 || !is_numeric($cvv)) {
        $mensaje = "❌ El CVV debe tener 3 o 4 dígitos.";
    } elseif (count($carrito) == 0) {
        $mensaje = "❌ El carrito está vacío.";
    } else {

        // a) SELECT: revisar que haya inventario de cada juego y calcular el total
        $total = 0;
        $juegos = [];
        foreach ($carrito as $id => $cantidad) {
            $registros = mysqli_query($conexion, "SELECT nombre, precio, stock FROM juegos WHERE id=$id AND activo=1") or die("Problemas en el select" . mysqli_error($conexion));
            $juego = mysqli_fetch_array($registros);

            if (!$juego) {
                $mensaje = "❌ Un juego del carrito ya no está disponible.";
            } elseif ($cantidad > $juego['stock']) {
                $mensaje = "❌ No hay suficiente inventario de " . $juego['nombre'] . " (quedan " . $juego['stock'] . ").";
            } else {
                $total = $total + $juego['precio'] * $cantidad;
                $juegos[$id] = $juego;
            }
        }

        // b) Si todo está bien se guarda. Transacción: o se guarda TODO o NADA
        if ($mensaje == "") {

            mysqli_begin_transaction($conexion);
            $todoBien = true;

            // INSERT INTO: la venta (la fecha y hora la pone MySQL)
            if (!mysqli_query($conexion, "INSERT INTO ventas(usuario_id,total) VALUES($idUsuario,$total)")) {
                $todoBien = false;
            }
            $idVenta = mysqli_insert_id($conexion);   // número de pedido que se acaba de crear

            foreach ($carrito as $id => $cantidad) {
                $nombre   = mysqli_real_escape_string($conexion, $juegos[$id]['nombre']);
                $precio   = $juegos[$id]['precio'];
                $subtotal = $precio * $cantidad;

                // INSERT INTO: un renglón del detalle por cada juego
                if (!mysqli_query($conexion, "INSERT INTO detalle_ventas(venta_id,juego_id,nombre_juego,cantidad,precio_unitario,subtotal) VALUES($idVenta,$id,'$nombre',$cantidad,$precio,$subtotal)")) {
                    $todoBien = false;
                }

                // UPDATE: bajar el inventario, solo si todavía alcanza
                mysqli_query($conexion, "UPDATE juegos SET stock = stock - $cantidad WHERE id=$id AND stock >= $cantidad");
                if (mysqli_affected_rows($conexion) != 1) {
                    $todoBien = false;   // no se cambió ningún renglón: ya no alcanzaba
                }
            }

            if ($todoBien) {
                mysqli_commit($conexion);       // se guarda todo
                $_SESSION['carrito'] = [];      // el carrito se vacía SOLO si se guardó bien
                header("Location: finalizar_compra.php?pedido=$idVenta&nuevo=1");
                exit;
            } else {
                mysqli_rollback($conexion);     // se deshace todo y el carrito se queda igual
                $mensaje = "❌ No se pudo completar la compra. Revisa tu carrito e intenta de nuevo.";
            }
        }
    }
}

// ===============================================
// 3. COMPROBANTE DEL PEDIDO (finalizar_compra.php?pedido=5)
// ===============================================
$pedido = null;
if (isset($_GET['pedido'])) {
    $idPedido = (int)$_GET['pedido'];

    // SELECT con dos tablas: la venta y los datos del cliente
    $registros = mysqli_query($conexion, "SELECT v.*, u.usuario, u.correo FROM ventas v LEFT JOIN usuarios u ON u.id=v.usuario_id WHERE v.id=$idPedido") or die("Problemas en el select" . mysqli_error($conexion));
    $pedido = mysqli_fetch_array($registros);

    // Un comprador solo puede ver sus propios pedidos (el administrador ve todos)
    if ($pedido && $pedido['usuario_id'] != $idUsuario && $_SESSION['rol'] != "administrador") {
        $pedido = null;
    }

    if ($pedido) {
        // SELECT: los juegos de ese pedido
        $detallePedido = mysqli_query($conexion, "SELECT * FROM detalle_ventas WHERE venta_id=$idPedido") or die("Problemas en el select" . mysqli_error($conexion));

        // Si el cliente ya fue borrado, su nombre viene vacío
        $cliente = $pedido['usuario'];
        $correoCliente = $pedido['correo'];
        if ($cliente == "") {
            $cliente = "Usuario eliminado";
            $correoCliente = "-";
        }
    } else {
        $mensaje = "❌ Ese pedido no existe o no pertenece a tu cuenta.";
    }
}

// ===============================================
// 4. RESUMEN DE LO QUE SE VA A COMPRAR
// ===============================================
$productos = [];
$total = 0;
if (!$pedido) {
    foreach ($carrito as $id => $cantidad) {
        $registros = mysqli_query($conexion, "SELECT nombre, precio, stock, imagen FROM juegos WHERE id=$id AND activo=1") or die("Problemas en el select" . mysqli_error($conexion));
        $juego = mysqli_fetch_array($registros);

        // Si el admin lo borró u ocultó, se quita del carrito
        if (!$juego) {
            unset($_SESSION['carrito'][$id]);
        } else {
            $juego['cantidad'] = $cantidad;
            $juego['subtotal'] = $juego['precio'] * $cantidad;
            $total = $total + $juego['subtotal'];
            $productos[] = $juego;
        }
    }
}
?>


<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Finalizar compra - GameStore</title>

<style>

body{
    background:#071426;
    font-family:Arial;
    color:white;
    margin:0;
}

h3{
    color:#00ff99;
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
}

.btn-menu:hover{
    background:#4c53ff;
}

.mensaje{
    margin:15px 0;
    padding:15px;
    border-radius:10px;
    background:#7f1d1d;
    text-align:center;
    font-weight:bold;
    overflow-wrap:anywhere;
}

.exito{
    background:#14532d;
}

.contenedor{
    width:95%;
    margin:auto;
    padding:0 0 20px;
    display:grid;
    grid-template-columns:3fr 2fr;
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

.tabla{
    overflow-x:auto;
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

td img{
    width:45px;
    height:60px;
    object-fit:cover;
    border-radius:5px;
    vertical-align:middle;
    margin-right:8px;
}

.total{
    font-size:28px;
    color:#00ff99;
    margin-top:20px;
    font-weight:bold;
}

.datos p{
    margin:6px 0;
}

label{
    display:block;
    margin-bottom:5px;
    color:#cbd5e1;
}

input{
    width:100%;
    padding:12px;
    margin-bottom:12px;
    box-sizing:border-box;
    background:#10203d;
    border:1px solid #29456c;
    border-radius:8px;
    color:white;
}

.btn-pagar{
    width:100%;
    padding:15px;
    background:#16a34a;
    border:none;
    border-radius:10px;
    color:white;
    font-size:18px;
    font-weight:bold;
    cursor:pointer;
    text-align:center;
    text-decoration:none;
    display:inline-block;
    box-sizing:border-box;
}

.btn-pagar:hover{
    background:#15803d;
}

.nota{
    color:#94a3b8;
    font-size:14px;
}

.vacio{
    text-align:center;
    padding:30px;
    color:#aaa;
}

@media(max-width:750px){
    .contenedor{
        grid-template-columns:1fr;
    }
}

/* Al imprimir el comprobante (o "Guardar como PDF") */
@media print{
    body{ background:white; color:black; }
    .no-imprimir{ display:none; }
    .panel{ background:white; color:black; border:1px solid #999; }
    th, h3, .total{ color:black; background:#eee; }
    .exito{ background:white; color:black; border:1px solid #999; }
}

</style>

</head>

<body>

<div style="padding:20px 2.5% 0;" class="no-imprimir">
    <a href="carrito.php" class="btn-menu">← Regresar al carrito</a>
    <a href="index.php" class="btn-menu">🏠 Inicio</a>
</div>

<?php if ($pedido) { ?>

<!-- ===== COMPROBANTE DE COMPRA CON NÚMERO DE PEDIDO ===== -->

<div class="panel panel-ancho">

    <?php if (isset($_GET['nuevo'])) { ?>
    <div class="mensaje exito">✅ ¡Compra realizada con éxito! Gracias por comprar en GameStore.</div>
    <?php } ?>

    <h2>🧾 Pedido #<?php echo $pedido['id']; ?></h2>

    <div class="datos">
        <p><b>Fecha y hora:</b> <?php echo date("d/m/Y H:i", strtotime($pedido['fecha'])); ?></p>
        <p><b>Cliente:</b> <?php echo $cliente; ?></p>
        <p><b>Correo:</b> <?php echo $correoCliente; ?></p>
    </div>

    <br>

    <div class="tabla">
        <table>
            <tr><th>Videojuego</th><th>Cantidad</th><th>Precio</th><th>Subtotal</th></tr>
            <?php while ($d = mysqli_fetch_array($detallePedido)) { ?>
                <tr>
                    <td><?php echo $d['nombre_juego']; ?></td>
                    <td><?php echo $d['cantidad']; ?></td>
                    <td>$<?php echo number_format($d['precio_unitario'], 2); ?></td>
                    <td>$<?php echo number_format($d['subtotal'], 2); ?></td>
                </tr>
            <?php } ?>
        </table>
    </div>

    <div class="total">Total: $<?php echo number_format($pedido['total'], 2); ?> MXN</div>

    <br>
    <button onclick="window.print()" class="btn-pagar no-imprimir">🖨️ Imprimir o guardar como PDF</button>
    <br><br>
    <a href="buscar.php" class="btn-menu no-imprimir">Seguir comprando</a>

</div>

<?php } elseif (count($productos) == 0) { ?>

<!-- ===== CARRITO VACÍO ===== -->

<div class="panel panel-ancho">
    <?php if ($mensaje != "") { ?><div class="mensaje"><?php echo $mensaje; ?></div><?php } ?>
    <div class="vacio">Tu carrito está vacío. Agrega videojuegos para poder comprar.</div>
    <a href="buscar.php" class="btn-pagar">Ver catálogo</a>
</div>

<?php } else { ?>

<!-- ===== FINALIZAR COMPRA ===== -->

<div class="contenedor">

<!-- RESUMEN DE PRODUCTOS -->

<div class="panel">

    <h2>📦 Resumen de tu compra</h2>

    <div class="tabla">
        <table>
            <tr><th>Videojuego</th><th>Cantidad</th><th>Precio</th><th>Subtotal</th></tr>
            <?php foreach ($productos as $p) { ?>
                <tr>
                    <td><img src="../img/<?php echo $p['imagen']; ?>" alt=""><?php echo $p['nombre']; ?></td>
                    <td><?php echo $p['cantidad']; ?></td>
                    <td>$<?php echo number_format($p['precio'], 2); ?></td>
                    <td>$<?php echo number_format($p['subtotal'], 2); ?></td>
                </tr>
            <?php } ?>
        </table>
    </div>

    <div class="total">Total: $<?php echo number_format($total, 2); ?> MXN</div>

    <hr style="border:1px solid #203f78; margin:25px 0;">

    <h3>👤 Datos del comprador</h3>
    <div class="datos">
        <p><b>Nombre:</b> <?php echo $comprador['usuario']; ?></p>
        <p><b>Correo:</b> <?php echo $comprador['correo']; ?></p>
        <p><b>Fecha:</b> <?php echo date("d/m/Y H:i"); ?></p>
    </div>

</div>

<!-- PAGO SIMULADO Y BOTÓN DE CONFIRMAR -->

<div class="panel">

    <h3>💳 Método de pago</h3>

    <p class="nota">Pago simulado para el proyecto escolar. Usa únicamente datos ficticios; no se procesa ningún cobro real y los datos de la tarjeta no se guardan.</p>

    <?php if ($mensaje != "") { ?><div class="mensaje"><?php echo $mensaje; ?></div><?php } ?>

    <form method="POST" action="finalizar_compra.php">

        <label for="tarjeta">Número de tarjeta (ficticio)</label>
        <input type="text" id="tarjeta" name="tarjeta" placeholder="1234 5678 9012 3456" maxlength="19" inputmode="numeric" autocomplete="off" required>

        <label for="fecha">Vencimiento</label>
        <input type="text" id="fecha" name="fecha" placeholder="MM/AA" maxlength="5" required>

        <label for="cvv">CVV</label>
        <input type="password" id="cvv" name="cvv" placeholder="123" maxlength="4" inputmode="numeric" autocomplete="off" required>

        <label for="titular">Nombre del titular</label>
        <input type="text" id="titular" name="titular" placeholder="Nombre como aparece en la tarjeta" required>

        <button type="submit" name="confirmar" class="btn-pagar">✅ Confirmar compra ($<?php echo number_format($total, 2); ?>)</button>

    </form>

</div>

</div>

<?php } ?>

</body>
</html>
<?php mysqli_close($conexion); ?>
