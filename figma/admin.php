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
    } elseif (count(filas(consulta($conexion, "SELECT id FROM categorias WHERE nombre = ? LIMIT 1", "s", [$categoria]))) === 0) {
        $error = "Elige una categoría registrada en el apartado Categorías.";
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
        if ($id === 0) {
            $guardar = consulta($conexion,
                "INSERT INTO juegos (nombre, categoria, precio, stock, imagen) VALUES (?, ?, ?, ?, ?)",
                "ssdis", [$nombre, $categoria, $precio, $stock, $imagen]);
            $_SESSION['flash'] = "Producto creado.";
        } else {
            $guardar = consulta($conexion,
                "UPDATE juegos SET nombre = ?, categoria = ?, precio = ?, stock = ?, imagen = ? WHERE id = ?",
                "ssdisi", [$nombre, $categoria, $precio, $stock, $imagen, $id]);
            $_SESSION['flash'] = "Producto actualizado.";
        }

        if ($guardar) {
            header("Location: admin.php?seccion=productos");
            exit;
        }

        $error = "No se pudo guardar el producto.";
    }
}

// ===============================================
// PRODUCTOS: borrar
// ===============================================
if (isset($_POST['borrar_producto'])) {
    $id = (int)$_POST['borrar_producto'];
    consulta($conexion, "DELETE FROM carrito WHERE id_juego = ?", "i", [$id]);
    consulta($conexion, "DELETE FROM juegos WHERE id = ?", "i", [$id]);
    $_SESSION['flash'] = "Producto eliminado.";
    header("Location: admin.php?seccion=productos");
    exit;
}

// ===============================================
// CATEGORIAS: crear o editar
// ===============================================
if (isset($_POST['guardar_categoria'])) {

    $id     = (int)(isset($_POST['id']) ? $_POST['id'] : 0);
    $nombre = trim(isset($_POST['nombre']) ? $_POST['nombre'] : '');

    if ($nombre === '') {
        $error = "Escribe el nombre de la categoría.";
    } elseif (count(filas(consulta($conexion,
            "SELECT id FROM categorias WHERE nombre = ? AND id <> ? LIMIT 1", "si", [$nombre, $id]))) > 0) {
        $error = "Esa categoría ya existe.";
    } elseif ($id === 0) {
        if (consulta($conexion, "INSERT INTO categorias (nombre) VALUES (?)", "s", [$nombre])) {
            $_SESSION['flash'] = "Categoría creada.";
            header("Location: admin.php?seccion=categorias");
            exit;
        }
        $error = "No se pudo crear la categoría.";
    } else {
        $anterior = filas(consulta($conexion, "SELECT nombre FROM categorias WHERE id = ?", "i", [$id]));

        if (count($anterior) === 0) {
            $error = "La categoría no existe.";
        } else {
            $viejo = $anterior[0]['nombre'];

            mysqli_begin_transaction($conexion);
            $okCategoria = consulta($conexion, "UPDATE categorias SET nombre = ? WHERE id = ?", "si", [$nombre, $id]);
            $okJuegos    = consulta($conexion, "UPDATE juegos SET categoria = ? WHERE categoria = ?", "ss", [$nombre, $viejo]);

            if ($okCategoria && $okJuegos) {
                mysqli_commit($conexion);
                $_SESSION['flash'] = "Categoría actualizada.";
                header("Location: admin.php?seccion=categorias");
                exit;
            }

            mysqli_rollback($conexion);
            $error = "No se pudo actualizar la categoría.";
        }
    }
}

// ===============================================
// CATEGORIAS: borrar
// ===============================================
if (isset($_POST['borrar_categoria'])) {
    $id = (int)$_POST['borrar_categoria'];
    $categoria = filas(consulta($conexion, "SELECT nombre FROM categorias WHERE id = ?", "i", [$id]));

    if (count($categoria) === 0) {
        $error = "La categoría no existe.";
    } else {
        $nombre = $categoria[0]['nombre'];
        $usos = filas(consulta($conexion, "SELECT COUNT(*) AS n FROM juegos WHERE categoria = ?", "s", [$nombre]));

        if ((int)$usos[0]['n'] > 0) {
            $error = "No puedes eliminar una categoría que todavía tiene productos.";
        } else {
            consulta($conexion, "DELETE FROM categorias WHERE id = ?", "i", [$id]);
            $_SESSION['flash'] = "Categoría eliminada.";
            header("Location: admin.php?seccion=categorias");
            exit;
        }
    }
}

// ===============================================
// USUARIOS: crear o editar
// ===============================================
if (isset($_POST['guardar_usuario'])) {

    $id       = (int)(isset($_POST['id']) ? $_POST['id'] : 0);
    $usuario  = trim(isset($_POST['usuario']) ? $_POST['usuario'] : '');
    $correo   = trim(isset($_POST['correo']) ? $_POST['correo'] : '');
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    if ($usuario === '' || $correo === '') {
        $error = "El nombre y el correo son obligatorios.";
    } elseif (strlen($usuario) < 3) {
        $error = "El nombre debe tener al menos 3 letras.";
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = "Ingresa un correo electrónico válido.";
    } elseif ($id === 0 && $password === '') {
        $error = "Escribe una contraseña para el usuario nuevo.";
    } elseif ($password !== '' && (strlen($password) < 8 || !preg_match('/[0-9]/', $password) || !preg_match('/[a-zA-Z]/', $password))) {
        $error = "La contraseña debe tener al menos 8 caracteres, con letras y números.";
    } elseif (count(filas(consulta($conexion,
            "SELECT id FROM usuarios WHERE correo = ? AND id <> ? LIMIT 1", "si", [$correo, $id]))) > 0) {
        $error = "Ese correo ya está registrado.";
    } elseif ($id === 0) {
        $cifrada = password_hash($password, PASSWORD_DEFAULT);
        if (consulta($conexion, "INSERT INTO usuarios (usuario, correo, password) VALUES (?, ?, ?)",
                "sss", [$usuario, $correo, $cifrada])) {
            $_SESSION['flash'] = "Usuario creado.";
            header("Location: admin.php?seccion=usuarios");
            exit;
        }
        $error = "No se pudo crear el usuario.";
    } else {
        if ($password !== '') {
            $cifrada = password_hash($password, PASSWORD_DEFAULT);
            $guardar = consulta($conexion, "UPDATE usuarios SET usuario = ?, correo = ?, password = ? WHERE id = ?",
                "sssi", [$usuario, $correo, $cifrada, $id]);
        } else {
            $guardar = consulta($conexion, "UPDATE usuarios SET usuario = ?, correo = ? WHERE id = ?",
                "ssi", [$usuario, $correo, $id]);
        }

        if ($guardar) {
            $_SESSION['flash'] = "Usuario actualizado.";
            header("Location: admin.php?seccion=usuarios");
            exit;
        }
        $error = "No se pudo actualizar el usuario.";
    }
}

// ===============================================
// USUARIOS: borrar
// ===============================================
if (isset($_POST['borrar_usuario'])) {
    $id = (int)$_POST['borrar_usuario'];

    if ($id === (int)(isset($_SESSION['id']) ? $_SESSION['id'] : 0)) {
        $error = "No puedes eliminar tu propia cuenta desde aquí.";
    } else {
        consulta($conexion, "DELETE FROM usuarios WHERE id = ?", "i", [$id]);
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
    $resultado = filas(consulta($conexion, "SELECT * FROM juegos WHERE id = ?", "i", [$idEditar]));
    $editar = count($resultado) > 0 ? $resultado[0] : null;
}

$editarCategoria = null;
if ($seccion === 'categorias' && isset($_GET['editar'])) {
    $idEditar = (int)$_GET['editar'];
    $resultado = filas(consulta($conexion, "SELECT * FROM categorias WHERE id = ?", "i", [$idEditar]));
    $editarCategoria = count($resultado) > 0 ? $resultado[0] : null;
}

$editarUsuario = null;
if ($seccion === 'usuarios' && isset($_GET['editar'])) {
    $idEditar = (int)$_GET['editar'];
    $resultado = filas(consulta($conexion, "SELECT * FROM usuarios WHERE id = ?", "i", [$idEditar]));
    $editarUsuario = count($resultado) > 0 ? $resultado[0] : null;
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
    <a class="chip <?php if ($seccion === 'categorias') echo 'is-active'; ?>" href="admin.php?seccion=categorias">Categorías</a>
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
            <a class="btn btn--sm btn--ghost" href="admin.php?seccion=categorias">Gestionar categorías</a>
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
                    <select id="categoria" name="categoria" required>
                        <option value="">Selecciona una categoría</option>
                        <?php
                        $listaCategorias = filas(consulta($conexion, "SELECT nombre FROM categorias ORDER BY nombre"));
                        foreach ($listaCategorias as $cat) { ?>
                            <option value="<?php echo h($cat['nombre']); ?>" <?php if ($editar && $editar['categoria'] === $cat['nombre']) echo 'selected'; ?>><?php echo h($cat['nombre']); ?></option>
                        <?php } ?>
                    </select>
                    <span class="hint">Si falta una categoría, créala en el apartado Categorías.</span>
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

<?php } elseif ($seccion === 'categorias') { ?>

    <!-- ===== CATEGORIAS ===== -->
    <div class="grid-2">

        <div class="panel">
            <h2 style="font-size:1.2rem;margin-bottom:1rem"><?php echo $editarCategoria ? 'Editar categoría' : 'Nueva categoría'; ?></h2>

            <form method="POST" action="admin.php?seccion=categorias">
                <input type="hidden" name="id" value="<?php echo $editarCategoria ? (int)$editarCategoria['id'] : 0; ?>">

                <div class="field">
                    <label for="nombre_categoria">Nombre</label>
                    <input type="text" id="nombre_categoria" name="nombre" maxlength="100" value="<?php echo $editarCategoria ? h($editarCategoria['nombre']) : ''; ?>" required>
                    <span class="hint">Al renombrar una categoría también se actualizan sus productos.</span>
                </div>

                <button class="btn" type="submit" name="guardar_categoria" value="1"><?php echo $editarCategoria ? 'Guardar cambios' : 'Crear categoría'; ?></button>
                <?php if ($editarCategoria) { ?>
                    <a class="btn btn--ghost btn--sm" href="admin.php?seccion=categorias">Cancelar</a>
                <?php } ?>
            </form>
        </div>

        <div class="panel">
            <h2 style="font-size:1.2rem;margin-bottom:1rem">Categorías registradas</h2>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>ID</th><th>Categoría</th><th>Productos</th><th></th></tr>
                    </thead>
                    <tbody>
                        <?php
                        $categorias = mysqli_query($conexion,
                            "SELECT c.*, (SELECT COUNT(*) FROM juegos j WHERE j.categoria = c.nombre) AS productos
                             FROM categorias c ORDER BY c.nombre");
                        if ($categorias && mysqli_num_rows($categorias) > 0) {
                            while ($c = mysqli_fetch_assoc($categorias)) { ?>
                                <tr>
                                    <td><?php echo (int)$c['id']; ?></td>
                                    <td><strong><?php echo h($c['nombre']); ?></strong></td>
                                    <td><?php echo (int)$c['productos']; ?></td>
                                    <td>
                                        <div style="display:flex;gap:.4rem">
                                            <a class="btn btn--sm btn--ghost" href="admin.php?seccion=categorias&editar=<?php echo (int)$c['id']; ?>">Editar</a>
                                            <?php if ((int)$c['productos'] === 0) { ?>
                                                <form method="POST" action="admin.php?seccion=categorias" onsubmit="return confirm('¿Eliminar esta categoría?');">
                                                    <input type="hidden" name="borrar_categoria" value="<?php echo (int)$c['id']; ?>">
                                                    <button class="btn btn--sm btn--pulse" type="submit">Borrar</button>
                                                </form>
                                            <?php } else { ?>
                                                <span class="muted" style="font-size:.7rem;align-self:center">En uso</span>
                                            <?php } ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php }
                        } else { ?>
                            <tr><td colspan="4" class="empty">Todavía no hay categorías.</td></tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

<?php } elseif ($seccion === 'usuarios') { ?>

    <!-- ===== USUARIOS ===== -->
    <div class="grid-2">

        <div class="panel">
            <h2 style="font-size:1.2rem;margin-bottom:1rem"><?php echo $editarUsuario ? 'Editar usuario' : 'Nuevo usuario'; ?></h2>

            <form method="POST" action="admin.php?seccion=usuarios">
                <input type="hidden" name="id" value="<?php echo $editarUsuario ? (int)$editarUsuario['id'] : 0; ?>">

                <div class="field">
                    <label for="usuario">Nombre de usuario</label>
                    <input type="text" id="usuario" name="usuario" maxlength="100" value="<?php echo $editarUsuario ? h($editarUsuario['usuario']) : ''; ?>" required>
                </div>

                <div class="field">
                    <label for="correo">Correo electrónico</label>
                    <input type="email" id="correo" name="correo" maxlength="150" value="<?php echo $editarUsuario ? h($editarUsuario['correo']) : ''; ?>" required>
                </div>

                <div class="field">
                    <label for="password">Contraseña <?php echo $editarUsuario ? '(opcional)' : ''; ?></label>
                    <input type="password" id="password" name="password" minlength="8" <?php echo $editarUsuario ? '' : 'required'; ?>>
                    <span class="hint">Mínimo 8 caracteres, con letras y números. <?php echo $editarUsuario ? 'Déjala vacía para conservar la actual.' : ''; ?></span>
                </div>

                <button class="btn" type="submit" name="guardar_usuario" value="1"><?php echo $editarUsuario ? 'Guardar cambios' : 'Crear usuario'; ?></button>
                <?php if ($editarUsuario) { ?>
                    <a class="btn btn--ghost btn--sm" href="admin.php?seccion=usuarios">Cancelar</a>
                <?php } ?>
            </form>
        </div>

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
                                        <div style="display:flex;gap:.4rem">
                                            <a class="btn btn--sm btn--ghost" href="admin.php?seccion=usuarios&editar=<?php echo (int)$u['id']; ?>">Editar</a>
                                            <form method="POST" action="admin.php?seccion=usuarios" onsubmit="return confirm('¿Eliminar este usuario?');">
                                                <input type="hidden" name="borrar_usuario" value="<?php echo (int)$u['id']; ?>">
                                                <button class="btn btn--sm btn--pulse" type="submit">Borrar</button>
                                            </form>
                                        </div>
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

    </div>

<?php } elseif ($seccion === 'pedidos') { ?>

    <!-- ===== PEDIDOS ===== -->
    <div class="panel">
        <h2 style="font-size:1.2rem;margin-bottom:1rem">Pedidos registrados</h2>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Folio</th><th>Fecha</th><th>Cliente</th><th>Piezas</th><th>Total</th><th></th></tr>
                </thead>
                <tbody>
                    <?php
                    $pedidos = mysqli_query($conexion,
                        "SELECT p.*, u.usuario AS cliente,
                                (SELECT COALESCE(SUM(cantidad),0) FROM detalle_ventas d WHERE d.venta_id = p.id) AS piezas
                         FROM pedidos p LEFT JOIN usuarios u ON u.id = p.usuario_id
                         ORDER BY p.id DESC LIMIT 100");
                    if ($pedidos && mysqli_num_rows($pedidos) > 0) {
                        while ($p = mysqli_fetch_assoc($pedidos)) { ?>
                            <tr>
                                <td>#<?php echo str_pad((string)$p['id'], 6, '0', STR_PAD_LEFT); ?></td>
                                <td><?php echo h($p['fecha']); ?></td>
                                <td><?php echo h($p['cliente'] !== null ? $p['cliente'] : 'Cliente eliminado'); ?></td>
                                <td><?php echo (int)$p['piezas']; ?></td>
                                <td class="price">$<?php echo number_format($p['total'], 2); ?></td>
                                <td><a class="btn btn--sm btn--ghost" href="finalizar_compra.php?pedido=<?php echo (int)$p['id']; ?>">Ver comprobante</a></td>
                            </tr>
                        <?php }
                    } else { ?>
                        <tr><td colspan="6" class="empty">Todavía no hay pedidos.</td></tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

<?php } else { ?>

    <div class="panel empty">Sección no encontrada. <a href="admin.php?seccion=inicio">Volver al panel</a>.</div>

<?php } ?>

<?php include "footer.php"; ?>
