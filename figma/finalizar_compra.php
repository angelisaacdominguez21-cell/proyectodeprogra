<?php
session_start();
include "conexion.php";

// Para finalizar la compra hay que iniciar sesión.
// El administrador puede abrir un comprobante sin tener cuenta de comprador.
$idUsuario = isset($_SESSION['id']) ? (int)$_SESSION['id'] : 0;
$viendoPedido = isset($_GET['pedido']);

if ($idUsuario === 0 && !(esAdmin() && $viendoPedido)) {
    $_SESSION['flash'] = "Inicia sesión para finalizar tu compra.";
    header("Location: login.php");
    exit;
}

$mensaje = "";
$comprador = null;

// Datos del comprador
if ($idUsuario > 0) {
    $stmtComprador = consulta($conexion, "SELECT usuario, correo FROM usuarios WHERE id = ?", "i", [$idUsuario]);
    $resComprador = $stmtComprador ? mysqli_stmt_get_result($stmtComprador) : false;
    $comprador = $resComprador ? mysqli_fetch_assoc($resComprador) : null;

    if (!$comprador) {
        session_destroy();
        header("Location: login.php");
        exit;
    }
}

// Productos del carrito (tabla carrito + juegos)
$items = [];
$total = 0;
$resultado = mysqli_query($conexion,
    "SELECT c.id_juego, c.cantidad, j.nombre, j.precio, j.stock, j.imagen
     FROM carrito c INNER JOIN juegos j ON j.id = c.id_juego
     ORDER BY c.id");

if ($resultado) {
    while ($fila = mysqli_fetch_assoc($resultado)) {
        $fila['subtotal'] = $fila['precio'] * $fila['cantidad'];
        $total = $total + $fila['subtotal'];
        $items[] = $fila;
    }
}

// ===============================================
// CONFIRMAR LA COMPRA (pago simulado)
// ===============================================
if (isset($_POST['confirmar'])) {

    $tarjeta = str_replace(" ", "", isset($_POST['tarjeta']) ? $_POST['tarjeta'] : '');
    $fecha   = trim(isset($_POST['fecha']) ? $_POST['fecha'] : '');
    $cvv     = trim(isset($_POST['cvv']) ? $_POST['cvv'] : '');
    $titular = trim(isset($_POST['titular']) ? $_POST['titular'] : '');

    $mes  = (int)substr($fecha, 0, 2);
    $anio = 2000 + (int)substr($fecha, 3, 2);

    if ($tarjeta === '' || $fecha === '' || $cvv === '' || $titular === '') {
        $mensaje = "Completa todos los campos del pago.";
    } elseif (strlen($tarjeta) !== 16 || !is_numeric($tarjeta)) {
        $mensaje = "La tarjeta debe tener 16 dígitos.";
    } elseif (strlen($fecha) !== 5 || substr($fecha, 2, 1) !== "/" || $mes < 1 || $mes > 12) {
        $mensaje = "La fecha debe tener formato MM/AA.";
    } elseif ($anio < (int)date("Y") || ($anio === (int)date("Y") && $mes < (int)date("n"))) {
        $mensaje = "La tarjeta está vencida.";
    } elseif (strlen($cvv) < 3 || strlen($cvv) > 4 || !is_numeric($cvv)) {
        $mensaje = "El CVV debe tener 3 o 4 dígitos.";
    } elseif (count($items) === 0) {
        $mensaje = "El carrito está vacío.";
    } else {

        // Revisar inventario antes de guardar
        foreach ($items as $item) {
            if ((int)$item['cantidad'] > (int)$item['stock']) {
                $mensaje = "No hay suficiente inventario de " . $item['nombre'] . " (quedan " . $item['stock'] . ").";
            }
        }

        if ($mensaje === '') {
            mysqli_begin_transaction($conexion);
            $todoBien = true;

            // INSERT del pedido (la fecha la pone MySQL)
            $stmtPedido = consulta($conexion, "INSERT INTO pedidos (usuario_id, total) VALUES (?, ?)", "id", [$idUsuario, $total]);
            if (!$stmtPedido) {
                $todoBien = false;
            }
            $idPedido = (int)mysqli_insert_id($conexion);

            if ($idPedido <= 0) {
                $todoBien = false;
            }

            foreach ($items as $item) {
                $idJuego  = (int)$item['id_juego'];
                $cantidad = (int)$item['cantidad'];
                $nombre   = $item['nombre'];
                $precio   = $item['precio'];
                $subtotal = $item['subtotal'];

                // Un renglón del detalle por cada juego
                $stmtDetalle = consulta($conexion,
                    "INSERT INTO detalle_ventas (venta_id, juego_id, nombre_juego, cantidad, precio_unitario, subtotal)
                     VALUES (?, ?, ?, ?, ?, ?)",
                    "iisidd", [$idPedido, $idJuego, $nombre, $cantidad, $precio, $subtotal]);
                if (!$stmtDetalle) {
                    $todoBien = false;
                }

                // Bajar el inventario solo si todavía alcanza
                $stmtStock = consulta($conexion,
                    "UPDATE juegos SET stock = stock - ? WHERE id = ? AND stock >= ?",
                    "iii", [$cantidad, $idJuego, $cantidad]);
                if (!$stmtStock || mysqli_stmt_affected_rows($stmtStock) !== 1) {
                    $todoBien = false;
                }
            }

            if ($todoBien) {
                mysqli_query($conexion, "DELETE FROM carrito");
                mysqli_commit($conexion);

                // El comprador puede volver a ver este comprobante
                if (!isset($_SESSION['pedidos']) || !is_array($_SESSION['pedidos'])) {
                    $_SESSION['pedidos'] = [];
                }
                $_SESSION['pedidos'][] = (int)$idPedido;

                header("Location: finalizar_compra.php?pedido=$idPedido&nuevo=1");
                exit;
            } else {
                mysqli_rollback($conexion);
                $mensaje = "No se pudo completar la compra. Revisa el inventario e inténtalo de nuevo.";
            }
        }
    }
}

// ===============================================
// COMPROBANTE DE UN PEDIDO (finalizar_compra.php?pedido=5)
// ===============================================
$pedido = null;
$detalle = null;

if (isset($_GET['pedido'])) {
    $idPedido = (int)$_GET['pedido'];

    $stmtPedido = consulta($conexion,
        "SELECT p.*, u.usuario AS cliente_usuario, u.correo AS cliente_correo
         FROM pedidos p LEFT JOIN usuarios u ON u.id = p.usuario_id
         WHERE p.id = ?", "i", [$idPedido]);
    $resPedido = $stmtPedido ? mysqli_stmt_get_result($stmtPedido) : false;
    $pedido = $resPedido ? mysqli_fetch_assoc($resPedido) : null;

    $puedeVer = $pedido && (esAdmin() || (isset($_SESSION['pedidos']) && in_array($idPedido, $_SESSION['pedidos'], true)));

    if (!$pedido) {
        $mensaje = "Ese pedido no existe.";
    } elseif (!$puedeVer) {
        $pedido = null;
        $mensaje = "Ese pedido no pertenece a tu cuenta.";
    } else {
        $detalle = filas(consulta($conexion, "SELECT * FROM detalle_ventas WHERE venta_id = ? ORDER BY id", "i", [$idPedido]));

        // Datos del comprador guardados en el pedido (o los de la sesión si ya no existe)
        $clienteNombre = !empty($pedido['cliente_usuario']) ? $pedido['cliente_usuario'] : ($comprador ? $comprador['usuario'] : 'Cliente eliminado');
        $clienteCorreo = !empty($pedido['cliente_correo']) ? $pedido['cliente_correo'] : ($comprador ? $comprador['correo'] : 'Sin correo');
    }
}

$titulo = "Finalizar compra · GameStore";
include "header.php";
?>

<?php if ($pedido) { ?>

    <!-- ===== COMPROBANTE DE PAGO (se puede imprimir) ===== -->

    <?php if (isset($_GET['nuevo'])) { ?>
        <div class="flash flash--ok no-imprimir">Compra realizada con éxito. Este es tu comprobante de pago.</div>
    <?php } ?>

    <div class="no-imprimir" style="display:flex;gap:.6rem;flex-wrap:wrap;margin-bottom:1.2rem">
        <button class="btn" type="button" onclick="window.print()">Imprimir / Guardar PDF</button>
        <a class="btn btn--ghost" href="demjuegos.php?categoria=inicio">Seguir comprando</a>
        <a class="btn btn--ghost" href="index.php">Volver al lobby</a>
    </div>

    <article class="comprobante">

        <div class="comprobante__head">
            <div class="comprobante__brand">
                GAMESTORE
                <span>Comprobante de pago</span>
            </div>
            <div class="comprobante__folio">FOLIO #<?php echo str_pad((string)$pedido['id'], 6, '0', STR_PAD_LEFT); ?></div>
        </div>

        <div class="comprobante__meta">
            <p><b>Fecha:</b> <?php echo date("d/m/Y H:i", strtotime($pedido['fecha'])); ?></p>
            <p><b>Cliente:</b> <?php echo h($clienteNombre); ?></p>
            <p><b>Correo:</b> <?php echo h($clienteCorreo); ?></p>
            <p><b>Método de pago:</b> Tarjeta simulada</p>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Videojuego</th>
                        <th>Cantidad</th>
                        <th>Precio unitario</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($detalle as $d) { ?>
                        <tr>
                            <td><?php echo h($d['nombre_juego']); ?></td>
                            <td><?php echo (int)$d['cantidad']; ?></td>
                            <td>$<?php echo number_format($d['precio_unitario'], 2); ?></td>
                            <td>$<?php echo number_format($d['subtotal'], 2); ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>

        <div class="comprobante__total">
            <span>Total pagado</span>
            <strong>$<?php echo number_format($pedido['total'], 2); ?> MXN</strong>
        </div>

        <p class="comprobante__note">Pago simulado para el proyecto escolar: no se realizó ningún cobro real y no se guardaron los datos de la tarjeta.</p>

        <div class="comprobante__foot">
            GameStore · Angel Isaac Dominguez Espinoza<br>
            Calle Geronimo Hernandez colonia Francisco villa<br>
            Número Telefónico: 618 231 7060<br>
            Comprobante generado el <?php echo date("d/m/Y H:i"); ?>
        </div>

    </article>

<?php } elseif (count($items) === 0) { ?>

    <!-- ===== CARRITO VACÍO ===== -->

    <div class="panel empty">
        <?php if ($mensaje !== "") { ?><p><?php echo h($mensaje); ?></p><?php } ?>
        Tu carrito está vacío. Agrega videojuegos para poder comprar.
        <div style="margin-top:1.2rem">
            <a class="btn" href="demjuegos.php?categoria=inicio">Ver catálogo</a>
        </div>
    </div>

<?php } else { ?>

    <!-- ===== FINALIZAR COMPRA ===== -->

    <div class="section__head">
        <div>
            <span class="kicker">Terminal de pago</span>
            <h1>Finalizar compra</h1>
        </div>
        <span class="muted"><?php echo count($items); ?> artículo(s)</span>
    </div>

    <div class="grid-2">

        <!-- RESUMEN DE PRODUCTOS -->
        <div class="panel">
            <h2 style="font-size:1.3rem;margin-bottom:1rem">Resumen de tu compra</h2>

            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Juego</th>
                            <th>Cantidad</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item) { ?>
                            <tr>
                                <td>
                                    <div style="display:flex;gap:.7rem;align-items:center">
                                        <img src="../img/<?php echo h($item['imagen']); ?>" alt="">
                                        <div>
                                            <strong><?php echo h($item['nombre']); ?></strong><br>
                                            <span class="muted" style="font-size:.78rem">$<?php echo number_format($item['precio'], 2); ?> c/u</span>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo (int)$item['cantidad']; ?></td>
                                <td class="price">$<?php echo number_format($item['subtotal'], 2); ?></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>

            <div class="total-line">
                <span>Total</span>
                <strong>$<?php echo number_format($total, 2); ?></strong>
            </div>

            <div style="margin-top:1.2rem;font-family:var(--mono);font-size:.8rem;color:var(--muted)">
                <p><b style="color:#fff">Nombre:</b> <?php echo h($comprador['usuario']); ?></p>
                <p><b style="color:#fff">Correo:</b> <?php echo h($comprador['correo']); ?></p>
                <p><b style="color:#fff">Fecha:</b> <?php echo date("d/m/Y H:i"); ?></p>
            </div>
        </div>

        <!-- PAGO SIMULADO -->
        <div class="panel">
            <h2 style="font-size:1.3rem;margin-bottom:.4rem">Método de pago</h2>
            <p class="muted" style="font-size:.8rem">Pago simulado para el proyecto escolar. Usa datos ficticios; no se procesa ningún cobro real y los datos de la tarjeta no se guardan.</p>

            <?php if ($mensaje !== "") { ?>
                <div class="flash flash--error"><?php echo h($mensaje); ?></div>
            <?php } ?>

            <form method="POST" action="finalizar_compra.php">
                <div class="field">
                    <label for="tarjeta">Número de tarjeta (ficticio)</label>
                    <input type="text" id="tarjeta" name="tarjeta" placeholder="1234 5678 9012 3456" maxlength="19" inputmode="numeric" autocomplete="off" required>
                </div>
                <div class="field">
                    <label for="fecha">Vencimiento</label>
                    <input type="text" id="fecha" name="fecha" placeholder="MM/AA" maxlength="5" required>
                </div>
                <div class="field">
                    <label for="cvv">CVV</label>
                    <input type="password" id="cvv" name="cvv" placeholder="123" maxlength="4" inputmode="numeric" autocomplete="off" required>
                </div>
                <div class="field">
                    <label for="titular">Nombre del titular</label>
                    <input type="text" id="titular" name="titular" placeholder="Nombre como aparece en la tarjeta" required>
                </div>
                <button class="btn btn--block" type="submit" name="confirmar" value="1">Confirmar compra ($<?php echo number_format($total, 2); ?>)</button>
            </form>
        </div>

    </div>

<?php } ?>

<?php include "footer.php"; ?>
