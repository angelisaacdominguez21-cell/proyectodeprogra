<?php
session_start();
include "conexion.php";

// Páginas a las que se puede volver después de agregar al carrito
$paginasVolver = ['index.php', 'demjuegos.php', 'buscar.php', 'carrito.php'];
$volver = isset($_POST['volver']) ? $_POST['volver'] : 'carrito.php';
if (!in_array($volver, $paginasVolver, true)) {
    $volver = 'carrito.php';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1. AGREGAR un juego (o sumar una pieza)
    if (isset($_POST['agregar'])) {
        $id = (int)$_POST['agregar'];

        $stmtJuego = consulta($conexion, "SELECT nombre, stock FROM juegos WHERE id = ?", "i", [$id]);
        $resJuego = $stmtJuego ? mysqli_stmt_get_result($stmtJuego) : false;
        $juego = $resJuego ? mysqli_fetch_assoc($resJuego) : null;

        if (!$juego) {
            $_SESSION['flash'] = "Ese juego ya no existe.";
        } else {
            $stmtCarrito = consulta($conexion, "SELECT id, cantidad FROM carrito WHERE id_juego = ? LIMIT 1", "i", [$id]);
            $resCarrito = $stmtCarrito ? mysqli_stmt_get_result($stmtCarrito) : false;
            $fila = $resCarrito ? mysqli_fetch_assoc($resCarrito) : null;
            $cantidad = $fila ? (int)$fila['cantidad'] : 0;

            if ($cantidad >= (int)$juego['stock']) {
                $_SESSION['flash'] = "No hay más unidades de " . $juego['nombre'] . ".";
            } elseif ($fila) {
                $nueva = $cantidad + 1;
                consulta($conexion, "UPDATE carrito SET cantidad = ? WHERE id = ?", "ii", [$nueva, (int)$fila['id']]);
                $_SESSION['flash'] = $juego['nombre'] . " añadido al carrito.";
            } else {
                consulta($conexion, "INSERT INTO carrito (id_juego, cantidad) VALUES (?, 1)", "i", [$id]);
                $_SESSION['flash'] = $juego['nombre'] . " añadido al carrito.";
            }
        }

        header("Location: $volver");
        exit;
    }

    // 2. RESTAR una pieza
    if (isset($_POST['restar'])) {
        $id = (int)$_POST['restar'];
        $stmt = consulta($conexion, "SELECT id, cantidad FROM carrito WHERE id_juego = ? LIMIT 1", "i", [$id]);
        $res = $stmt ? mysqli_stmt_get_result($stmt) : false;
        $fila = $res ? mysqli_fetch_assoc($res) : null;

        if ($fila) {
            if ((int)$fila['cantidad'] <= 1) {
                consulta($conexion, "DELETE FROM carrito WHERE id = ?", "i", [(int)$fila['id']]);
            } else {
                $nueva = (int)$fila['cantidad'] - 1;
                consulta($conexion, "UPDATE carrito SET cantidad = ? WHERE id = ?", "ii", [$nueva, (int)$fila['id']]);
            }
        }

        header("Location: carrito.php");
        exit;
    }

    // 3. ELIMINAR un juego completo
    if (isset($_POST['eliminar'])) {
        $id = (int)$_POST['eliminar'];
        consulta($conexion, "DELETE FROM carrito WHERE id_juego = ?", "i", [$id]);
        header("Location: carrito.php");
        exit;
    }

    // 4. VACIAR el carrito
    if (isset($_POST['vaciar'])) {
        mysqli_query($conexion, "DELETE FROM carrito");
        $_SESSION['flash'] = "Carrito vaciado.";
        header("Location: carrito.php");
        exit;
    }
}

// Productos del carrito con sus datos del juego
$items = [];
$total = 0;
$resultado = mysqli_query($conexion,
    "SELECT c.id_juego, c.cantidad, j.nombre, j.precio, j.stock, j.imagen, j.categoria
     FROM carrito c INNER JOIN juegos j ON j.id = c.id_juego
     ORDER BY c.id");

if ($resultado) {
    while ($fila = mysqli_fetch_assoc($resultado)) {
        $fila['subtotal'] = $fila['precio'] * $fila['cantidad'];
        $total = $total + $fila['subtotal'];
        $items[] = $fila;
    }
}

$titulo = "Carrito · GameStore";
include "header.php";
?>

<div class="section__head">
    <div>
        <span class="kicker">Terminal de compra</span>
        <h1>Tu carrito</h1>
    </div>
    <span class="muted"><?php echo count($items); ?> artículo(s)</span>
</div>

<?php if (empty($items)) { ?>

    <div class="panel empty">
        Tu carrito está vacío. <a href="demjuegos.php?categoria=inicio">Explora el catálogo</a>.
    </div>

<?php } else { ?>

    <div class="grid-2">

        <div class="panel">
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Juego</th>
                            <th>Cantidad</th>
                            <th>Subtotal</th>
                            <th></th>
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
                                <td>
                                    <span class="qty">
                                        <form method="POST" action="carrito.php">
                                            <input type="hidden" name="restar" value="<?php echo (int)$item['id_juego']; ?>">
                                            <button class="icon-btn" type="submit" aria-label="Quitar una pieza">−</button>
                                        </form>
                                        <strong><?php echo (int)$item['cantidad']; ?></strong>
                                        <form method="POST" action="carrito.php">
                                            <input type="hidden" name="agregar" value="<?php echo (int)$item['id_juego']; ?>">
                                            <input type="hidden" name="volver" value="carrito.php">
                                            <button class="icon-btn" type="submit" aria-label="Agregar una pieza">+</button>
                                        </form>
                                    </span>
                                </td>
                                <td class="price">$<?php echo number_format($item['subtotal'], 2); ?></td>
                                <td>
                                    <form method="POST" action="carrito.php">
                                        <input type="hidden" name="eliminar" value="<?php echo (int)$item['id_juego']; ?>">
                                        <button class="icon-btn" type="submit" aria-label="Eliminar del carrito">✕</button>
                                    </form>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>

            <form method="POST" action="carrito.php" style="margin-top:1rem">
                <input type="hidden" name="vaciar" value="1">
                <button class="btn btn--ghost btn--sm" type="submit">Vaciar carrito</button>
            </form>
        </div>

        <div class="panel">
            <span class="kicker">Resumen</span>
            <div class="total-line">
                <span>Total</span>
                <strong>$<?php echo number_format($total, 2); ?></strong>
            </div>
            <p class="muted" style="font-family:var(--mono);font-size:.75rem;margin-top:.6rem">MXN · Pago simulado</p>

            <?php if (isset($_SESSION['id'])) { ?>
                <a class="btn btn--block" href="finalizar_compra.php" style="margin-top:1rem">Finalizar compra</a>
            <?php } else { ?>
                <a class="btn btn--block" href="login.php" style="margin-top:1rem">Inicia sesión para pagar</a>
            <?php } ?>

            <a class="btn btn--ghost btn--block" href="demjuegos.php?categoria=inicio" style="margin-top:.6rem">Seguir comprando</a>
        </div>

    </div>

<?php } ?>

<?php include "footer.php"; ?>
