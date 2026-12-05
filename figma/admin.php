<?php
session_start();
include "conexion.php";

// Solo se entra con la contraseña de administrador (Admin Terminal del login)
if (!esAdmin()) {
    $_SESSION['flash'] = "Escribe la contraseña de administrador para abrir el panel.";
    header("Location: login.php");
    exit;
}

$seccion = isset($_GET['seccion']) ? $_GET['seccion'] : 'inicio';
$error = "";

// Utilidad: un solo valor de una consulta
function valor($conexion, $sql, $campo) {
    $resultado = mysqli_query($conexion, $sql);
    if (!$resultado) {
        return 0;
    }
    $fila = mysqli_fetch_assoc($resultado);
    return isset($fila[$campo]) ? $fila[$campo] : 0;
}

// ===============================================
// PRODUCTOS: crear o editar
// ===============================================
if (isset($_POST['guardar_producto'])) {

    $id        = (int)(isset($_POST['id']) ? $_POST['id'] : 0);
    $nombre    = trim(isset($_POST['nombre']) ? $_POST['nombre'] : '');
    $categoria = trim(isset($_POST['categoria']) ? $_POST['categoria'] : '');
    $precio    = (float)(isset($_POST['precio']) ? $_POST['precio'] : 0);
    $stock     = (int)(isset($_POST['stock']) ? $_POST['stock'] : 0);
    $imagen    = trim(isset($_POST['imagen_actual']) ? $_POST['imagen_actual'] : '');

    if ($nombre === '' || $categoria === '') {
        $error = "El nombre y la categoría son obligatorios.";
    } elseif ($precio <= 0) {
        $error = "El precio debe ser mayor a 0.";
    } elseif ($stock < 0) {
        $error = "El stock no puede ser negativo.";
    } elseif ($id === 0 && empty($_FILES['imagen']['name']) && $imagen === '') {
        $error = "Sube una imagen para el producto nuevo.";
    }

    // Subir imagen nueva (si eligieron una)
    if ($error === '' && !empty($_FILES['imagen']['name'])) {
        $extension = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));

        if ($_FILES['imagen']['error'] !== 0) {
            $error = "No se pudo subir la imagen (puede ser muy pesada).";
        } elseif (!in_array($extension, ['jpg', 'jpeg', 'png', 'webp'])) {
            $error = "La imagen debe ser JPG, PNG o WEBP.";
        } elseif ($_FILES['imagen']['size'] > 2000000) {
            $error = "La imagen no debe pesar más de 2 MB.";
        } elseif (!getimagesize($_FILES['imagen']['tmp_name'])) {
            $error = "El archivo no es una imagen.";
        } else {
            $nuevaImagen = "juego_" . time() . "_" . rand(100, 999) . "." . $extension;
            if (move_uploaded_file($_FILES['imagen']['tmp_name'], "../img/" . $nuevaImagen)) {
                $imagen = $nuevaImagen;
            } else {
                $error = "No se pudo guardar la imagen en el servidor.";
            }
        }
    }

    if ($error === '') {
        $nombreEsc    = mysqli_real_escape_string($conexion, $nombre);
        $categoriaEsc = mysqli_real_escape_string($conexion, $categoria);
        $imagenEsc    = mysqli_real_escape_string($conexion, $imagen);

        if ($id === 0) {
            mysqli_query($conexion,
                "INSERT INTO juegos (nombre, categoria, precio, stock, imagen)
                 VALUES ('$nombreEsc', '$categoriaEsc', $precio, $stock, '$imagenEsc')");
            $_SESSION['flash'] = "Producto creado.";
        } else {
            mysqli_query($conexion,
                "UPDATE juegos SET nombre = '$nombreEsc', categoria = '$categoriaEsc',
                 precio = $precio, stock = $stock, imagen = '$imagenEsc' WHERE id = $id");
            $_SESSION['flash'] = "Producto actualizado.";
        }

        header("Location: admin.php?seccion=productos");
        exit;
    }
}

// ===============================================
// PRODUCTOS: borrar
// ===============================================
if (isset($_POST['borrar_producto'])) {
    $id = (int)$_POST['borrar_producto'];
    mysqli_query($conexion, "DELETE FROM carrito WHERE id_juego = $id");
    mysqli_query($conexion, "DELETE FROM juegos WHERE id = $id");
    $_SESSION['flash'] = "Producto eliminado.";
    header("Location: admin.php?seccion=productos");
    exit;
}

// ===============================================
// USUARIOS: borrar
// ===============================================
if (isset($_POST['borrar_usuario'])) {
    $id = (int)$_POST['borrar_usuario'];

    if ($id === (int)(isset($_SESSION['id']) ? $_SESSION['id'] : 0)) {
        $error = "No puedes eliminar tu propia cuenta desde aquí.";
    } else {
        mysqli_query($conexion, "DELETE FROM usuarios WHERE id = $id");
        $_SESSION['flash'] = "Usuario eliminado.";
        header("Location: admin.php?seccion=usuarios");
        exit;
    }
}

// ===============================================
// DATOS PARA LAS SECCIONES
// ===============================================
$totalJuegos   = (int)valor($conexion, "SELECT COUNT(*) AS n FROM juegos", "n");
$totalUsuarios = (int)valor($conexion, "SELECT COUNT(*) AS n FROM usuarios", "n");
$totalPedidos  = (int)valor($conexion, "SELECT COUNT(*) AS n FROM pedidos", "n");
$ingresos      = (float)valor($conexion, "SELECT COALESCE(SUM(total),0) AS n FROM pedidos", "n");
$ventasHoy     = (int)valor($conexion, "SELECT COUNT(*) AS n FROM pedidos WHERE DATE(fecha) = CURDATE()", "n");
$ingresosHoy   = (float)valor($conexion, "SELECT COALESCE(SUM(total),0) AS n FROM pedidos WHERE DATE(fecha) = CURDATE()", "n");
$stockTotal    = (int)valor($conexion, "SELECT COALESCE(SUM(stock),0) AS n FROM juegos", "n");

$editar = null;
if ($seccion === 'productos' && isset($_GET['editar'])) {
    $idEditar = (int)$_GET['editar'];
    $resEditar = mysqli_query($conexion, "SELECT * FROM juegos WHERE id = $idEditar");
    $editar = $resEditar ? mysqli_fetch_assoc($resEditar) : null;
}

$titulo = "Panel de administración · GameStore";
include "header.php";
?>

<div class="section__head">
    <div>
        <span class="kicker">System Override</span>
        <h1>Panel de administración</h1>
    </div>
    <a class="btn btn--ghost btn--sm" href="cerrar_sesion.php">Cerrar panel</a>
</div>

<div class="chips">
    <a class="chip <?php if ($seccion === 'inicio') echo 'is-active'; ?>" href="admin.php?seccion=inicio">Indicadores</a>
    <a class="chip <?php if ($seccion === 'productos') echo 'is-active'; ?>" href="admin.php?seccion=productos">Productos</a>
    <a class="chip <?php if ($seccion === 'usuarios') echo 'is-active'; ?>" href="admin.php?seccion=usuarios">Usuarios</a>
    <a class="chip <?php if ($seccion === 'pedidos') echo 'is-active'; ?>" href="admin.php?seccion=pedidos">Pedidos</a>
    <a class="chip" href="ventas.php">Reporte de ventas</a>
</div>

<?php if ($error !== "") { ?>
    <div class="flash flash--error"><?php echo h($error); ?></div>
<?php } ?>

<?php if ($seccion === 'inicio') { ?>

    <!-- ===== INDICADORES ===== -->
    <div class="stats">
        <div class="stat"><span>Productos</span><strong><?php echo $totalJuegos; ?></strong></div>
        <div class="stat"><span>Stock total</span><strong><?php echo $stockTotal; ?></strong></div>
        <div class="stat"><span>Usuarios</span><strong><?php echo $totalUsuarios; ?></strong></div>
        <div class="stat"><span>Pedidos</span><strong><?php echo $totalPedidos; ?></strong></div>
        <div class="stat"><span>Ingresos</span><strong>$<?php echo number_format($ingresos, 2); ?></strong></div>
        <div class="stat"><span>Ventas de hoy</span><strong><?php echo $ventasHoy; ?></strong></div>
        <div class="stat"><span>Ingresos de hoy</span><strong>$<?php echo number_format($ingresosHoy, 2); ?></strong></div>
    </div>

    <div class="panel" style="margin-top:1.4rem">
        <span class="kicker">Accesos rápidos</span>
        <div style="display:flex;gap:.6rem;flex-wrap:wrap;margin-top:.6rem">
            <a class="btn btn--sm" href="admin.php?seccion=productos">Gestionar productos</a>
            <a class="btn btn--sm btn--ghost" href="admin.php?seccion=usuarios">Ver usuarios</a>
            <a class="btn btn--sm btn--ghost" href="admin.php?seccion=pedidos">Ver pedidos</a>
            <a class="btn btn--sm btn--ghost" href="ventas.php">Reporte de ventas</a>
        </div>
    </div>

<?php } elseif ($seccion === 'productos') { ?>

    <!-- ===== PRODUCTOS ===== -->
    <div class="grid-2">

        <div class="panel">
            <h2 style="font-size:1.2rem;margin-bottom:1rem"><?php echo $editar ? 'Editar producto' : 'Nuevo producto'; ?></h2>

            <form method="POST" action="admin.php?seccion=productos" enctype="multipart/form-data">
                <input type="hidden" name="id" value="<?php echo $editar ? (int)$editar['id'] : 0; ?>">
                <input type="hidden" name="imagen_actual" value="<?php echo $editar ? h($editar['imagen']) : ''; ?>">

                <div class="field">
                    <label for="nombre">Nombre</label>
                    <input type="text" id="nombre" name="nombre" value="<?php echo $editar ? h($editar['nombre']) : ''; ?>" required>
                </div>

                <div class="field">
                    <label for="categoria">Categoría</label>
                    <input type="text" id="categoria" name="categoria" list="listaCategorias" value="<?php echo $editar ? h($editar['categoria']) : ''; ?>" required>
                    <datalist id="listaCategorias">
                        <?php
                        $cats = mysqli_query($conexion, "SELECT DISTINCT categoria FROM juegos ORDER BY categoria");
                        if ($cats) { while ($cat = mysqli_fetch_assoc($cats)) { ?>
                            <option value="<?php echo h($cat['categoria']); ?>"></option>
                        <?php } } ?>
                    </datalist>
                </div>

                <div class="field">
                    <label for="precio">Precio (MXN)</label>
                    <input type="number" id="precio" name="precio" min="1" step="0.01" value="<?php echo $editar ? h($editar['precio']) : ''; ?>" required>
                </div>

                <div class="field">
                    <label for="stock">Stock</label>
                    <input type="number" id="stock" name="stock" min="0" step="1" value="<?php echo $editar ? (int)$editar['stock'] : 0; ?>" required>
                </div>

                <div class="field">
                    <label for="imagen">Imagen <?php echo $editar ? '(opcional)' : ''; ?></label>
                    <input type="file" id="imagen" name="imagen" accept="image/*">
                    <?php if ($editar) { ?>
                        <span class="hint">Actual: <?php echo h($editar['imagen']); ?></span>
                    <?php } ?>
                </div>

                <button class="btn" type="submit" name="guardar_producto" value="1"><?php echo $editar ? 'Guardar cambios' : 'Crear producto'; ?></button>
                <?php if ($editar) { ?>
                    <a class="btn btn--ghost btn--sm" href="admin.php?seccion=productos">Cancelar</a>
                <?php } ?>
            </form>
        </div>

        <div class="panel">
            <h2 style="font-size:1.2rem;margin-bottom:1rem">Lista de productos</h2>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th></th><th>Juego</th><th>Precio</th><th>Stock</th><th></th></tr>
                    </thead>
                    <tbody>
                        <?php
                        $productos = mysqli_query($conexion, "SELECT * FROM juegos ORDER BY id");
                        if ($productos && mysqli_num_rows($productos) > 0) {
                            while ($p = mysqli_fetch_assoc($productos)) { ?>
                                <tr>
                                    <td><img src="../img/<?php echo h($p['imagen']); ?>" alt=""></td>
                                    <td>
                                        <strong><?php echo h($p['nombre']); ?></strong><br>
                                        <span class="muted" style="font-size:.75rem"><?php echo h($p['categoria']); ?></span>
                                    </td>
                                    <td class="price">$<?php echo number_format($p['precio'], 2); ?></td>
                                    <td><?php echo (int)$p['stock']; ?></td>
                                    <td>
                                        <div style="display:flex;gap:.4rem">
                                            <a class="btn btn--sm btn--ghost" href="admin.php?seccion=productos&editar=<?php echo (int)$p['id']; ?>">Editar</a>
                                            <form method="POST" action="admin.php?seccion=productos" onsubmit="return confirm('¿Eliminar este producto?');">
                                                <input type="hidden" name="borrar_producto" value="<?php echo (int)$p['id']; ?>">
                                                <button class="btn btn--sm btn--pulse" type="submit">Borrar</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php }
                        } else { ?>
                            <tr><td colspan="5" class="empty">Todavía no hay productos.</td></tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

<?php } elseif ($seccion === 'usuarios') { ?>

    <!-- ===== USUARIOS ===== -->
    <div class="panel">
        <h2 style="font-size:1.2rem;margin-bottom:1rem">Usuarios registrados</h2>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>ID</th><th>Usuario</th><th>Correo</th><th>Inicios de sesión</th><th>Registro</th><th></th></tr>
                </thead>
                <tbody>
                    <?php
                    $usuarios = mysqli_query($conexion, "SELECT * FROM usuarios ORDER BY id");
                    if ($usuarios && mysqli_num_rows($usuarios) > 0) {
                        while ($u = mysqli_fetch_assoc($usuarios)) { ?>
                            <tr>
                                <td><?php echo (int)$u['id']; ?></td>
                                <td><strong><?php echo h($u['usuario']); ?></strong></td>
                                <td><?php echo h($u['correo']); ?></td>
                                <td><?php echo (int)$u['inicios_sesion']; ?></td>
                                <td><?php echo h($u['fecha_registro']); ?></td>
                                <td>
                                    <form method="POST" action="admin.php?seccion=usuarios" onsubmit="return confirm('¿Eliminar este usuario?');">
                                        <input type="hidden" name="borrar_usuario" value="<?php echo (int)$u['id']; ?>">
                                        <button class="btn btn--sm btn--pulse" type="submit">Borrar</button>
                                    </form>
                                </td>
                            </tr>
                        <?php }
                    } else { ?>
                        <tr><td colspan="6" class="empty">Todavía no hay usuarios registrados.</td></tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

<?php } elseif ($seccion === 'pedidos') { ?>

    <!-- ===== PEDIDOS ===== -->
    <div class="panel">
        <h2 style="font-size:1.2rem;margin-bottom:1rem">Pedidos registrados</h2>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Folio</th><th>Fecha</th><th>Piezas</th><th>Total</th><th></th></tr>
                </thead>
                <tbody>
                    <?php
                    $pedidos = mysqli_query($conexion,
                        "SELECT p.*, (SELECT COALESCE(SUM(cantidad),0) FROM detalle_ventas d WHERE d.venta_id = p.id) AS piezas
                         FROM pedidos p ORDER BY p.id DESC LIMIT 100");
                    if ($pedidos && mysqli_num_rows($pedidos) > 0) {
                        while ($p = mysqli_fetch_assoc($pedidos)) { ?>
                            <tr>
                                <td>#<?php echo str_pad((string)$p['id'], 6, '0', STR_PAD_LEFT); ?></td>
                                <td><?php echo h($p['fecha']); ?></td>
                                <td><?php echo (int)$p['piezas']; ?></td>
                                <td class="price">$<?php echo number_format($p['total'], 2); ?></td>
                                <td><a class="btn btn--sm btn--ghost" href="finalizar_compra.php?pedido=<?php echo (int)$p['id']; ?>">Ver comprobante</a></td>
                            </tr>
                        <?php }
                    } else { ?>
                        <tr><td colspan="5" class="empty">Todavía no hay pedidos.</td></tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

<?php } else { ?>

    <div class="panel empty">Sección no encontrada. <a href="admin.php?seccion=inicio">Volver al panel</a>.</div>

<?php } ?>

<?php include "footer.php"; ?>
