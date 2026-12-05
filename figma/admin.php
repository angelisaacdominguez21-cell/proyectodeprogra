<?php
session_start();
include "conexion.php";

// ===============================================
// SEGURIDAD: solo entra el administrador
// ===============================================
if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit;
}
if ($_SESSION['rol'] != "administrador") {
    header("Location: index.php");   // un comprador regresa a la tienda
    exit;
}

// Sección que se va a mostrar: inicio, productos, categorias o usuarios
$seccion = "inicio";
if (isset($_GET['seccion'])) {
    $seccion = $_GET['seccion'];
}

// Mensaje de éxito que se guardó en la sesión (ver la función terminar)
$mensaje = "";
if (isset($_SESSION['mensaje_admin'])) {
    $mensaje = $_SESSION['mensaje_admin'];
    unset($_SESSION['mensaje_admin']);
}

$error  = "";
$editar = null;    // datos que se muestran en el formulario
$plataformas = ["PC", "PlayStation", "Xbox", "Nintendo Switch"];

// Cuando algo sale bien se guarda el mensaje y se recarga la sección
// (así, si presionan F5, el formulario NO se vuelve a enviar)
function terminar($texto, $seccion) {
    $_SESSION['mensaje_admin'] = $texto;
    header("Location: admin.php?seccion=$seccion");
    exit;
}

// ===============================================
// CRUD DE CATEGORÍAS
// ===============================================
if (isset($_POST['guardar_categoria'])) {
    $id     = (int)$_POST['id'];
    $nombre = limpiar($conexion, $_POST['nombre']);
    $icono  = limpiar($conexion, $_POST['icono']);

    // SELECT: ¿ya hay OTRA categoría con ese nombre?
    $registros = mysqli_query($conexion, "SELECT id FROM categorias WHERE nombre='$nombre' AND id<>$id") or die("Problemas en el select" . mysqli_error($conexion));

    if ($nombre == "") {
        $error = "El nombre de la categoría es obligatorio.";
    } elseif (mysqli_num_rows($registros) > 0) {
        $error = "Ya existe una categoría con ese nombre.";
    } elseif ($id == 0) {
        // INSERT INTO: categoría nueva
        mysqli_query($conexion, "INSERT INTO categorias(nombre,icono) VALUES('$nombre','$icono')") or die("Problemas en el insert" . mysqli_error($conexion));
        terminar("Categoría creada.", "categorias");
    } else {
        // UPDATE: editar la categoría
        mysqli_query($conexion, "UPDATE categorias SET nombre='$nombre', icono='$icono' WHERE id=$id") or die("Problemas en el update" . mysqli_error($conexion));
        terminar("Categoría actualizada.", "categorias");
    }

    // Hubo un error: se vuelve a mostrar lo que escribió
    $editar = ["id" => $id, "nombre" => $nombre, "icono" => $icono];
}

// Se borra con un botón POST (no con un enlace)
if (isset($_POST['borrar_categoria'])) {
    $id = (int)$_POST['borrar_categoria'];

    // SELECT: ¿cuántos juegos tiene? Si tiene, no se borra
    $registros = mysqli_query($conexion, "SELECT id FROM juegos WHERE categoria_id=$id") or die("Problemas en el select" . mysqli_error($conexion));
    $usados = mysqli_num_rows($registros);

    if ($usados > 0) {
        $error = "No se puede eliminar: la categoría tiene $usados juego(s). Cámbialos de categoría primero.";
    } else {
        // DELETE: borrar la categoría
        mysqli_query($conexion, "DELETE FROM categorias WHERE id=$id") or die("Problemas en el delete" . mysqli_error($conexion));
        terminar("Categoría eliminada.", "categorias");
    }
}

// ===============================================
// CRUD DE PRODUCTOS
// ===============================================
if (isset($_POST['guardar_producto'])) {
    $id          = (int)$_POST['id'];
    $nombre      = limpiar($conexion, $_POST['nombre']);
    $descripcion = limpiar($conexion, $_POST['descripcion']);
    $precio      = (float)$_POST['precio'];        // (float) = número con decimales
    $stock       = (int)$_POST['stock'];
    $plataforma  = limpiar($conexion, $_POST['plataforma']);
    $categoriaId = (int)$_POST['categoria_id'];
    $imagen      = limpiar($conexion, $_POST['imagen_actual']);

    // Los checkbox solo se envían si están marcados
    $destacado = 0;
    if (isset($_POST['destacado'])) {
        $destacado = 1;
    }
    $activo = 0;
    if (isset($_POST['activo'])) {
        $activo = 1;
    }

    // SELECT: ¿existe la categoría elegida?
    $registros = mysqli_query($conexion, "SELECT id FROM categorias WHERE id=$categoriaId") or die("Problemas en el select" . mysqli_error($conexion));

    // 1) Validar los datos
    if ($nombre == "") {
        $error = "El nombre es obligatorio.";
    } elseif ($precio <= 0) {
        $error = "El precio debe ser mayor a 0.";
    } elseif ($stock < 0) {
        $error = "El stock no puede ser negativo.";
    } elseif (mysqli_num_rows($registros) == 0) {
        $error = "Elige una categoría.";
    } elseif (!in_array($plataforma, $plataformas)) {
        $error = "Elige una plataforma válida.";
    } elseif ($id == 0 && $_FILES['imagen']['name'] == "") {
        $error = "Sube una imagen para el producto nuevo.";
    }

    // 2) Subir la imagen (solo si los datos están bien y eligieron una)
    if ($error == "" && $_FILES['imagen']['name'] != "") {
        $extension = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));

        if ($_FILES['imagen']['error'] != 0) {
            $error = "No se pudo subir la imagen (puede ser muy pesada).";
        } elseif (!in_array($extension, ["jpg", "jpeg", "png", "webp"])) {
            $error = "La imagen debe ser JPG, PNG o WEBP.";
        } elseif ($_FILES['imagen']['size'] > 2000000) {
            $error = "La imagen no debe pesar más de 2 MB.";
        } elseif (!getimagesize($_FILES['imagen']['tmp_name'])) {
            $error = "El archivo no es una imagen.";
        } else {
            // Nombre nuevo para que dos imágenes no se encimen
            $nuevaImagen = "juego_" . time() . "_" . rand(100, 999) . "." . $extension;
            if (move_uploaded_file($_FILES['imagen']['tmp_name'], "../img/" . $nuevaImagen)) {
                $imagen = $nuevaImagen;
            } else {
                $error = "No se pudo guardar la imagen en el servidor.";
            }
        }
    }

    // 3) Guardar en la base de datos
    if ($error == "") {
        if ($id == 0) {
            // INSERT INTO: producto nuevo
            mysqli_query($conexion, "INSERT INTO juegos(nombre,descripcion,precio,stock,imagen,plataforma,categoria_id,destacado,activo) VALUES('$nombre','$descripcion',$precio,$stock,'$imagen','$plataforma',$categoriaId,$destacado,$activo)") or die("Problemas en el insert" . mysqli_error($conexion));
            terminar("Producto creado.", "productos");
        } else {
            // UPDATE: editar el producto (aquí también se actualizan las existencias)
            mysqli_query($conexion, "UPDATE juegos SET nombre='$nombre', descripcion='$descripcion', precio=$precio, stock=$stock, imagen='$imagen', plataforma='$plataforma', categoria_id=$categoriaId, destacado=$destacado, activo=$activo WHERE id=$id") or die("Problemas en el update" . mysqli_error($conexion));
            terminar("Producto actualizado.", "productos");
        }
    }

    // Hubo un error: se vuelve a mostrar lo que escribió
    $editar = ["id" => $id, "nombre" => $nombre, "descripcion" => $descripcion, "precio" => $precio, "stock" => $stock,
               "imagen" => $imagen, "plataforma" => $plataforma, "categoria_id" => $categoriaId,
               "destacado" => $destacado, "activo" => $activo];
}

if (isset($_POST['borrar_producto'])) {
    $id = (int)$_POST['borrar_producto'];

    // SELECT: ¿ya se vendió? Si sí, solo se oculta para no perder el historial
    $registros = mysqli_query($conexion, "SELECT id FROM detalle_ventas WHERE juego_id=$id") or die("Problemas en el select" . mysqli_error($conexion));

    if (mysqli_num_rows($registros) > 0) {
        // UPDATE: ocultarlo de la tienda
        mysqli_query($conexion, "UPDATE juegos SET activo=0 WHERE id=$id") or die("Problemas en el update" . mysqli_error($conexion));
        terminar("El juego ya tiene ventas, así que se ocultó de la tienda en lugar de borrarlo.", "productos");
    } else {
        // DELETE: borrar el producto
        mysqli_query($conexion, "DELETE FROM juegos WHERE id=$id") or die("Problemas en el delete" . mysqli_error($conexion));
        terminar("Producto eliminado.", "productos");
    }
}

// ===============================================
// CRUD DE USUARIOS
// ===============================================
if (isset($_POST['guardar_usuario'])) {
    $id       = (int)$_POST['id'];
    $usuario  = limpiar($conexion, $_POST['usuario']);
    $correo   = limpiar($conexion, $_POST['correo']);
    $password = $_POST['password'];
    $rol = "comprador";
    if ($_POST['rol'] == "administrador") {
        $rol = "administrador";
    }

    // SELECT: ¿el correo ya lo tiene OTRO usuario?
    $registros = mysqli_query($conexion, "SELECT id FROM usuarios WHERE correo='$correo' AND id<>$id") or die("Problemas en el select" . mysqli_error($conexion));

    if ($usuario == "" || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = "Escribe un nombre y un correo válido.";
    } elseif (mysqli_num_rows($registros) > 0) {
        $error = "Ese correo ya está registrado.";
    } elseif ($id == $_SESSION['id'] && $rol != "administrador") {
        $error = "No puedes quitarte tu propio rol de administrador.";
    } elseif (($id == 0 || $password != "") && strlen($password) < 8) {
        $error = "La contraseña debe tener al menos 8 caracteres.";
    } elseif ($id == 0) {
        // INSERT INTO: usuario nuevo con la contraseña cifrada
        $cifrada = password_hash($password, PASSWORD_DEFAULT);
        mysqli_query($conexion, "INSERT INTO usuarios(usuario,correo,password,rol) VALUES('$usuario','$correo','$cifrada','$rol')") or die("Problemas en el insert" . mysqli_error($conexion));
        terminar("Usuario creado.", "usuarios");
    } else {
        // UPDATE: editar nombre, correo y rol
        mysqli_query($conexion, "UPDATE usuarios SET usuario='$usuario', correo='$correo', rol='$rol' WHERE id=$id") or die("Problemas en el update" . mysqli_error($conexion));

        // UPDATE: la contraseña solo si escribieron una nueva
        if ($password != "") {
            $cifrada = password_hash($password, PASSWORD_DEFAULT);
            mysqli_query($conexion, "UPDATE usuarios SET password='$cifrada' WHERE id=$id") or die("Problemas en el update" . mysqli_error($conexion));
        }

        // Si el administrador se editó a sí mismo, se cambia el nombre de la barra
        if ($id == $_SESSION['id']) {
            $_SESSION['usuario'] = $usuario;
        }
        terminar("Usuario actualizado.", "usuarios");
    }

    // Hubo un error: se vuelve a mostrar lo que escribió (la contraseña no)
    $editar = ["id" => $id, "usuario" => $usuario, "correo" => $correo, "rol" => $rol];
}

if (isset($_POST['borrar_usuario'])) {
    $id = (int)$_POST['borrar_usuario'];

    if ($id == $_SESSION['id']) {
        $error = "No puedes eliminar tu propia cuenta.";
    } else {
        // DELETE: sus ventas se conservan (la base de datos deja usuario_id en NULL)
        mysqli_query($conexion, "DELETE FROM usuarios WHERE id=$id") or die("Problemas en el delete" . mysqli_error($conexion));
        terminar("Usuario eliminado. Sus compras se conservan en el historial.", "usuarios");
    }
}

// ===============================================
// DATOS PARA EDITAR (cuando se da clic en "Editar")
// ===============================================
if ($editar == null && isset($_GET['editar'])) {
    $idEditar = (int)$_GET['editar'];

    if ($seccion == "productos") {
        $registros = mysqli_query($conexion, "SELECT * FROM juegos WHERE id=$idEditar");
    } elseif ($seccion == "categorias") {
        $registros = mysqli_query($conexion, "SELECT * FROM categorias WHERE id=$idEditar");
    } else {
        $registros = mysqli_query($conexion, "SELECT id, usuario, correo, rol FROM usuarios WHERE id=$idEditar");
    }
    $editar = mysqli_fetch_array($registros);
}

// Si no se está editando nada, el formulario va vacío
if ($editar == null) {
    $editar = ["id" => 0, "nombre" => "", "descripcion" => "", "precio" => "", "stock" => 0, "imagen" => "",
               "plataforma" => "", "categoria_id" => 0, "destacado" => 0, "activo" => 1, "icono" => "🎮",
               "usuario" => "", "correo" => "", "rol" => "comprador"];
}

// ¿El formulario es para editar (id mayor a 0) o para crear uno nuevo?
$modoEditar = $editar['id'] > 0;
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Administración - GameStore</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body{background:#081120;color:white;font-family:Arial,sans-serif}.navbar{background:#091628;padding:15px;border-bottom:1px solid #1e3a5f}.navbar-brand{color:#38bdf8!important;font-size:23px;font-weight:bold}.contenedor{padding:30px}.titulo{color:#38bdf8;margin-bottom:10px}.subtitulo{color:#94a3b8}.tarjeta,.seccion{background:#10213a;border:1px solid #1e3a5f;border-radius:12px;padding:22px;height:100%}.tarjeta h2{color:#38bdf8;font-size:29px;margin-top:10px}.tarjeta p{color:#cbd5e1;margin:0}.seccion{margin-top:28px;height:auto}.table{color:white;vertical-align:middle}.table thead th{background:#14243d;color:#38bdf8;border-color:#334b68}.table tbody td{background:#10213a;color:white;border-color:#334b68}.venta-total{color:#00ff99!important;font-weight:bold}.dato-verde{color:#00ff99!important}.badge-admin{background:#166534}.badge-comprador{background:#075985}.sin-datos{text-align:center;color:#aab7c8;padding:20px}@media(max-width:600px){.contenedor{padding:15px}.seccion{padding:15px}}
/* Formularios del CRUD */
.form-control,.form-select{background:#14243d;color:white;border-color:#334b68}.form-control:focus,.form-select:focus{background:#1a2d4b;color:white;border-color:#38bdf8;box-shadow:none}.form-label{color:#cbd5e1}.form-check-label{color:#cbd5e1}
/* Menú lateral: columna a la izquierda en computadora, fila de botones en celular */
.menu-lateral{background:#091628;border-right:1px solid #1e3a5f;padding:20px 12px}
.menu-lateral .menu-titulo{color:#94a3b8;font-size:13px;text-transform:uppercase;letter-spacing:1px;margin:0 8px 10px}
.menu-lateral .nav-link{color:#cbd5e1;border-radius:8px;padding:10px 12px;font-weight:bold}
.menu-lateral .nav-link:hover{background:#14243d;color:white}
.menu-lateral .nav-link.activo{background:#1e3a5f;color:#38bdf8}
.menu-lateral .salir{color:#fca5a5}
@media(min-width:768px){.menu-lateral{min-height:calc(100vh - 75px)}}
@media(max-width:767px){.menu-lateral{border-right:none;border-bottom:1px solid #1e3a5f}.menu-lateral hr{display:none}}
</style>
</head>
<body>

<nav class="navbar"><div class="container-fluid"><a class="navbar-brand" href="admin.php">🎮 GameStore Admin</a><span class="text-light">Administrador: <?php echo $_SESSION['usuario']; ?></span></div></nav>

<div class="container-fluid">
<div class="row">

<!-- MENÚ LATERAL DEL PANEL -->
<aside class="col-md-3 col-lg-2 menu-lateral">
    <p class="menu-titulo">Menú</p>
    <nav class="nav flex-md-column gap-1">
        <a href="admin.php" class="nav-link <?php if ($seccion == 'inicio') echo 'activo'; ?>">📊 Indicadores</a>
        <a href="admin.php?seccion=productos" class="nav-link <?php if ($seccion == 'productos') echo 'activo'; ?>">🎮 Productos</a>
        <a href="admin.php?seccion=categorias" class="nav-link <?php if ($seccion == 'categorias') echo 'activo'; ?>">🏷️ Categorías</a>
        <a href="admin.php?seccion=usuarios" class="nav-link <?php if ($seccion == 'usuarios') echo 'activo'; ?>">👥 Usuarios</a>
        <a href="ventas.php" class="nav-link">📅 Reporte de ventas</a>
        <hr>
        <a href="index.php" class="nav-link">🏠 Ver tienda</a>
        <a href="cerrar_sesion.php" class="nav-link salir">🚪 Cerrar sesión</a>
    </nav>
</aside>

<main class="col-md-9 col-lg-10 contenedor">

<h1 class="titulo">Panel de Administración</h1>
<p class="subtitulo">Bienvenido al sistema de administración de GameStore. Consulta y administra usuarios, videojuegos, categorías e ingresos de la tienda.</p>

<?php if ($mensaje != "") { ?><div class="alert alert-success">✅ <?php echo $mensaje; ?></div><?php } ?>
<?php if ($error != "") { ?><div class="alert alert-danger">❌ <?php echo $error; ?></div><?php } ?>


<?php
// =====================================================
// SECCIÓN 1: INDICADORES
// =====================================================
if ($seccion == 'inicio') {

    // Totales: mysqli_num_rows cuenta cuántos renglones regresó el SELECT
    $totalProductos  = mysqli_num_rows(mysqli_query($conexion, "SELECT id FROM juegos"));
    $totalCategorias = mysqli_num_rows(mysqli_query($conexion, "SELECT id FROM categorias"));
    $totalUsuarios   = mysqli_num_rows(mysqli_query($conexion, "SELECT id FROM usuarios"));

    // Inicios de sesión: se van sumando con un while
    $totalAccesos = 0;
    $totalActivos = 0;
    $registros = mysqli_query($conexion, "SELECT inicios_sesion FROM usuarios");
    while ($reg = mysqli_fetch_array($registros)) {
        $totalAccesos = $totalAccesos + $reg['inicios_sesion'];
        if ($reg['inicios_sesion'] > 0) {
            $totalActivos = $totalActivos + 1;
        }
    }

    // Ventas de HOY: DATE(fecha) toma solo el día, sin la hora
    $hoy = date("Y-m-d");
    $registros = mysqli_query($conexion, "SELECT total FROM ventas WHERE DATE(fecha)='$hoy'");
    $ventasHoy = mysqli_num_rows($registros);
    $ingresosHoy = 0;
    while ($reg = mysqli_fetch_array($registros)) {
        $ingresosHoy = $ingresosHoy + $reg['total'];
    }

    // Ventas del MES: desde el día 1 del mes actual
    $inicioMes = date("Y-m-01");
    $registros = mysqli_query($conexion, "SELECT total FROM ventas WHERE fecha >= '$inicioMes'");
    $ventasMes = mysqli_num_rows($registros);
    $ingresosMes = 0;
    while ($reg = mysqli_fetch_array($registros)) {
        $ingresosMes = $ingresosMes + $reg['total'];
    }

    // TODAS las ventas
    $registros = mysqli_query($conexion, "SELECT total FROM ventas");
    $ventasTotales = mysqli_num_rows($registros);
    $ingresosTotales = 0;
    while ($reg = mysqli_fetch_array($registros)) {
        $ingresosTotales = $ingresosTotales + $reg['total'];
    }

    // SELECT con GROUP BY: el mes que más dinero ha generado
    $registros = mysqli_query($conexion, "SELECT DATE_FORMAT(fecha, '%Y-%m') AS periodo, COUNT(*) AS cantidad, SUM(total) AS dinero FROM ventas GROUP BY DATE_FORMAT(fecha, '%Y-%m') ORDER BY dinero DESC LIMIT 1") or die("Problemas en el select" . mysqli_error($conexion));
    $mejorMes = mysqli_fetch_array($registros);

    // El día que más vendió dentro de ese mes
    $mejorDia = null;
    if ($mejorMes) {
        $periodo = $mejorMes['periodo'];
        $registros = mysqli_query($conexion, "SELECT DATE(fecha) AS dia, COUNT(*) AS cantidad, SUM(total) AS dinero FROM ventas WHERE DATE_FORMAT(fecha, '%Y-%m')='$periodo' GROUP BY DATE(fecha) ORDER BY dinero DESC LIMIT 1") or die("Problemas en el select" . mysqli_error($conexion));
        $mejorDia = mysqli_fetch_array($registros);
    }

    // Ganancias de cada día (últimos 15 días)
    $resultadoDias = mysqli_query($conexion, "SELECT DATE(fecha) AS dia, COUNT(*) AS cantidad, SUM(total) AS dinero FROM ventas WHERE fecha >= DATE_SUB(CURDATE(), INTERVAL 14 DAY) GROUP BY DATE(fecha) ORDER BY dia DESC") or die("Problemas en el select" . mysqli_error($conexion));

    // SELECT con dos tablas: las últimas 100 ventas con el nombre del cliente y cuántos productos tiene
    $resultadoVentas = mysqli_query($conexion, "SELECT v.id, v.fecha, v.total, u.usuario, (SELECT COUNT(*) FROM detalle_ventas d WHERE d.venta_id=v.id) AS cantidad_productos FROM ventas v LEFT JOIN usuarios u ON u.id=v.usuario_id ORDER BY v.id DESC LIMIT 100") or die("Problemas en el select" . mysqli_error($conexion));

    // SELECT: juegos con poco inventario
    $stockBajo = mysqli_query($conexion, "SELECT nombre, stock FROM juegos WHERE stock <= 3 AND activo=1");
?>

<h3 class="titulo mt-4">Resumen de la tienda</h3>
<div class="row g-3 mt-1">
<div class="col-xl col-md-4 col-6"><div class="tarjeta"><p>🎮 Total de productos</p><h2><?php echo $totalProductos; ?></h2></div></div>
<div class="col-xl col-md-4 col-6"><div class="tarjeta"><p>🏷️ Total de categorías</p><h2><?php echo $totalCategorias; ?></h2></div></div>
<div class="col-xl col-md-4 col-6"><div class="tarjeta"><p>👥 Total de usuarios</p><h2><?php echo $totalUsuarios; ?></h2></div></div>
<div class="col-xl col-md-6 col-6"><div class="tarjeta"><p>🛒 Ventas del día</p><h2><?php echo $ventasHoy; ?></h2></div></div>
<div class="col-xl col-md-6 col-12"><div class="tarjeta"><p>💰 Ingresos del día</p><h2 class="dato-verde">$<?php echo number_format($ingresosHoy, 2); ?></h2><p>MXN</p></div></div>
</div>

<?php if (mysqli_num_rows($stockBajo) > 0) { ?>
<div class="alert alert-warning mt-3">⚠️ Poco inventario:
<?php while ($s = mysqli_fetch_array($stockBajo)) { echo $s['nombre'] . " (" . $s['stock'] . ") "; } ?>
</div>
<?php } ?>

<h3 class="titulo mt-5">📊 Estadísticas de ventas</h3>
<div class="row g-3 mt-1">
<div class="col-lg-3 col-sm-6"><div class="tarjeta"><p>Ventas del mes actual</p><h2><?php echo $ventasMes; ?></h2><p class="dato-verde">$<?php echo number_format($ingresosMes, 2); ?> MXN</p></div></div>
<div class="col-lg-3 col-sm-6"><div class="tarjeta"><p>Mes con mayores ganancias</p><?php if ($mejorMes) { ?><h2 class="dato-verde">$<?php echo number_format($mejorMes['dinero'], 2); ?></h2><p><?php echo $mejorMes['periodo']; ?> · <?php echo $mejorMes['cantidad']; ?> ventas</p><?php } else { ?><h2>$0.00</h2><p>Sin ventas registradas</p><?php } ?></div></div>
<div class="col-lg-3 col-sm-6"><div class="tarjeta"><p>Día más vendido dentro de ese mes</p><?php if ($mejorDia) { ?><h2 class="dato-verde">$<?php echo number_format($mejorDia['dinero'], 2); ?></h2><p><?php echo $mejorDia['dia']; ?> · <?php echo $mejorDia['cantidad']; ?> ventas</p><?php } else { ?><h2>$0.00</h2><p>Sin ventas registradas</p><?php } ?></div></div>
<div class="col-lg-3 col-sm-6"><div class="tarjeta"><p>Inicios de sesión</p><h2><?php echo $totalAccesos; ?></h2><p><?php echo $totalActivos; ?> usuario(s) han ingresado</p></div></div>
</div>
<div class="row g-3 mt-1">
<div class="col-md-6"><div class="tarjeta"><p>Total de ventas históricas</p><h2><?php echo $ventasTotales; ?></h2></div></div>
<div class="col-md-6"><div class="tarjeta"><p>Dinero total vendido</p><h2 class="dato-verde">$<?php echo number_format($ingresosTotales, 2); ?> MXN</h2></div></div>
</div>

<div class="seccion">
<h3 class="titulo">📅 Ganancias por día (últimos 15 días)</h3><div class="table-responsive"><table class="table table-bordered mt-3"><thead><tr><th>Día</th><th>Número de ventas</th><th>Dinero generado</th></tr></thead><tbody>
<?php if (mysqli_num_rows($resultadoDias) > 0) { while ($dia = mysqli_fetch_array($resultadoDias)) { ?><tr><td><?php echo $dia['dia']; ?></td><td><?php echo $dia['cantidad']; ?></td><td class="venta-total">$<?php echo number_format($dia['dinero'], 2); ?> MXN</td></tr><?php } } else { ?><tr><td colspan="3" class="sin-datos">Todavía no hay ventas en este periodo.</td></tr><?php } ?>
</tbody></table></div>
</div>

<div class="seccion">
<h3 class="titulo">🧾 Historial de ventas</h3><p class="subtitulo">Últimas 100 compras registradas. Para consultar por fecha usa el reporte de ventas.</p><div class="table-responsive"><table class="table table-bordered table-hover mt-3"><thead><tr><th>Pedido</th><th>Cliente</th><th>Fecha y hora</th><th>Productos</th><th>Total</th><th></th></tr></thead><tbody>
<?php if (mysqli_num_rows($resultadoVentas) > 0) { while ($venta = mysqli_fetch_array($resultadoVentas)) { ?><tr><td>#<?php echo $venta['id']; ?></td><td><?php if ($venta['usuario'] == "") { echo "Usuario eliminado"; } else { echo $venta['usuario']; } ?></td><td><?php echo $venta['fecha']; ?></td><td><?php echo $venta['cantidad_productos']; ?></td><td class="venta-total">$<?php echo number_format($venta['total'], 2); ?> MXN</td><td><a href="finalizar_compra.php?pedido=<?php echo $venta['id']; ?>" class="btn btn-sm btn-info">Ver</a></td></tr><?php } } else { ?><tr><td colspan="6" class="sin-datos">Todavía no hay ventas registradas.</td></tr><?php } ?>
</tbody></table></div><a href="ventas.php" class="btn btn-success mt-2">📅 Abrir reporte de ventas por fecha</a>
</div>

<div class="seccion"><h3 class="titulo">Accesos rápidos</h3><div class="d-flex flex-wrap gap-3 mt-3"><a href="admin.php?seccion=productos" class="btn btn-primary">🎮 Productos</a><a href="admin.php?seccion=categorias" class="btn btn-primary">🏷️ Categorías</a><a href="admin.php?seccion=usuarios" class="btn btn-primary">👥 Usuarios</a><a href="ventas.php" class="btn btn-warning">📅 Reporte de ventas</a><a href="buscar.php" class="btn btn-info">🔍 Catálogo</a></div></div>

<?php } ?>


<?php
// =====================================================
// SECCIÓN 2: CRUD DE PRODUCTOS
// =====================================================
if ($seccion == 'productos') {
    $categorias = mysqli_query($conexion, "SELECT * FROM categorias ORDER BY nombre");
    $productos  = mysqli_query($conexion, "SELECT j.*, c.nombre AS categoria FROM juegos j INNER JOIN categorias c ON c.id = j.categoria_id ORDER BY j.id DESC");
?>

<div class="seccion">
<h3 class="titulo"><?php echo $modoEditar ? "✏️ Editar producto" : "➕ Nuevo producto"; ?></h3>

<form method="POST" action="admin.php?seccion=productos" enctype="multipart/form-data" class="row g-3">
    <input type="hidden" name="id" value="<?php echo $editar['id']; ?>">
    <input type="hidden" name="imagen_actual" value="<?php echo $editar['imagen']; ?>">

    <div class="col-md-6"><label class="form-label">Nombre</label><input type="text" name="nombre" class="form-control" value="<?php echo $editar['nombre']; ?>" required></div>
    <div class="col-md-3"><label class="form-label">Precio (MXN)</label><input type="number" name="precio" step="0.01" min="0.01" class="form-control" value="<?php echo $editar['precio']; ?>" required></div>
    <div class="col-md-3"><label class="form-label">Stock (existencias)</label><input type="number" name="stock" min="0" class="form-control" value="<?php echo $editar['stock']; ?>" required></div>
    <div class="col-12"><label class="form-label">Descripción</label><textarea name="descripcion" rows="2" class="form-control"><?php echo $editar['descripcion']; ?></textarea></div>
    <div class="col-md-4"><label class="form-label">Plataforma</label>
        <select name="plataforma" class="form-select">
            <?php foreach ($plataformas as $p) { ?>
                <option <?php if ($editar['plataforma'] == $p) echo "selected"; ?>><?php echo $p; ?></option>
            <?php } ?>
        </select>
    </div>
    <div class="col-md-4"><label class="form-label">Categoría</label>
        <select name="categoria_id" class="form-select">
            <?php while ($c = mysqli_fetch_array($categorias)) { ?>
                <option value="<?php echo $c['id']; ?>" <?php if ($editar['categoria_id'] == $c['id']) echo "selected"; ?>><?php echo $c['nombre']; ?></option>
            <?php } ?>
        </select>
    </div>
    <div class="col-md-4"><label class="form-label">Imagen (JPG, PNG o WEBP, máx. 2 MB)</label><input type="file" name="imagen" accept=".jpg,.jpeg,.png,.webp" class="form-control" <?php if (!$modoEditar) echo "required"; ?>>
        <?php if ($editar['imagen'] != "") { ?><small class="text-secondary">Imagen actual: <?php echo $editar['imagen']; ?> (déjalo vacío para conservarla)</small><?php } ?>
    </div>
    <div class="col-12">
        <div class="form-check form-check-inline"><input type="checkbox" name="activo" id="activo" class="form-check-input" <?php if ($editar['activo']) echo "checked"; ?>><label for="activo" class="form-check-label">Visible en la tienda</label></div>
        <div class="form-check form-check-inline"><input type="checkbox" name="destacado" id="destacado" class="form-check-input" <?php if ($editar['destacado']) echo "checked"; ?>><label for="destacado" class="form-check-label">Mostrar en el carrusel</label></div>
    </div>
    <div class="col-12">
        <button type="submit" name="guardar_producto" class="btn btn-success">Guardar</button>
        <a href="admin.php?seccion=productos" class="btn btn-secondary">Cancelar</a>
    </div>
</form>
</div>

<div class="seccion">
<h3 class="titulo">🎮 Lista de productos e inventario</h3>
<div class="table-responsive"><table class="table table-bordered table-hover mt-3">
<thead><tr><th>Imagen</th><th>Nombre</th><th>Categoría</th><th>Plataforma</th><th>Precio</th><th>Stock</th><th>Visible</th><th>Acciones</th></tr></thead><tbody>
<?php while ($p = mysqli_fetch_array($productos)) { ?>
<tr>
    <td><img src="../img/<?php echo $p['imagen']; ?>" width="45" alt=""></td>
    <td><?php echo $p['nombre']; ?></td>
    <td><?php echo $p['categoria']; ?></td>
    <td><?php echo $p['plataforma']; ?></td>
    <td class="venta-total">$<?php echo number_format($p['precio'], 2); ?></td>
    <td>
        <?php echo $p['stock']; ?>
        <?php if ($p['stock'] == 0) { ?><span class="badge bg-danger">Agotado</span><?php } elseif ($p['stock'] <= 3) { ?><span class="badge bg-warning text-dark">Bajo</span><?php } ?>
    </td>
    <td><?php echo $p['activo'] ? "Sí" : "No"; ?></td>
    <td class="text-nowrap">
        <a href="admin.php?seccion=productos&editar=<?php echo $p['id']; ?>" class="btn btn-sm btn-primary">Editar</a>
        <form method="POST" action="admin.php?seccion=productos" class="d-inline" onsubmit="return confirm('¿Eliminar este producto?')">
            <input type="hidden" name="borrar_producto" value="<?php echo $p['id']; ?>">
            <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
        </form>
    </td>
</tr>
<?php } ?>
</tbody></table></div>
</div>

<?php } ?>


<?php
// =====================================================
// SECCIÓN 3: CRUD DE CATEGORÍAS
// =====================================================
if ($seccion == 'categorias') {
    // SELECT: cada categoría con cuántos juegos tiene
    $categorias = mysqli_query($conexion, "SELECT c.*, (SELECT COUNT(*) FROM juegos j WHERE j.categoria_id=c.id) AS juegos FROM categorias c ORDER BY c.nombre") or die("Problemas en el select" . mysqli_error($conexion));
?>

<div class="seccion">
<h3 class="titulo"><?php echo $modoEditar ? "✏️ Editar categoría" : "➕ Nueva categoría"; ?></h3>

<form method="POST" action="admin.php?seccion=categorias" class="row g-3">
    <input type="hidden" name="id" value="<?php echo $editar['id']; ?>">
    <div class="col-md-6"><label class="form-label">Nombre</label><input type="text" name="nombre" class="form-control" value="<?php echo $editar['nombre']; ?>" required></div>
    <div class="col-md-3"><label class="form-label">Icono (emoji)</label><input type="text" name="icono" class="form-control" value="<?php echo $editar['icono']; ?>"></div>
    <div class="col-12">
        <button type="submit" name="guardar_categoria" class="btn btn-success">Guardar</button>
        <a href="admin.php?seccion=categorias" class="btn btn-secondary">Cancelar</a>
    </div>
</form>
</div>

<div class="seccion">
<h3 class="titulo">🏷️ Lista de categorías</h3>
<div class="table-responsive"><table class="table table-bordered table-hover mt-3">
<thead><tr><th>ID</th><th>Icono</th><th>Nombre</th><th>Juegos</th><th>Acciones</th></tr></thead><tbody>
<?php while ($c = mysqli_fetch_array($categorias)) { ?>
<tr>
    <td><?php echo $c['id']; ?></td>
    <td><?php echo $c['icono']; ?></td>
    <td><?php echo $c['nombre']; ?></td>
    <td><?php echo $c['juegos']; ?></td>
    <td class="text-nowrap">
        <a href="admin.php?seccion=categorias&editar=<?php echo $c['id']; ?>" class="btn btn-sm btn-primary">Editar</a>
        <form method="POST" action="admin.php?seccion=categorias" class="d-inline" onsubmit="return confirm('¿Eliminar esta categoría?')">
            <input type="hidden" name="borrar_categoria" value="<?php echo $c['id']; ?>">
            <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
        </form>
    </td>
</tr>
<?php } ?>
</tbody></table></div>
</div>

<?php } ?>


<?php
// =====================================================
// SECCIÓN 4: CRUD DE USUARIOS
// =====================================================
if ($seccion == 'usuarios') {
    $resultadoLista = mysqli_query($conexion, "SELECT id, usuario, correo, inicios_sesion, rol FROM usuarios ORDER BY id DESC");
?>

<div class="seccion">
<h3 class="titulo"><?php echo $modoEditar ? "✏️ Editar usuario" : "➕ Nuevo usuario"; ?></h3>

<form method="POST" action="admin.php?seccion=usuarios" class="row g-3">
    <input type="hidden" name="id" value="<?php echo $editar['id']; ?>">
    <div class="col-md-6"><label class="form-label">Nombre de usuario</label><input type="text" name="usuario" class="form-control" value="<?php echo $editar['usuario']; ?>" required></div>
    <div class="col-md-6"><label class="form-label">Correo</label><input type="email" name="correo" class="form-control" value="<?php echo $editar['correo']; ?>" required></div>
    <div class="col-md-6"><label class="form-label">Contraseña <?php if ($modoEditar) echo "(déjala vacía para no cambiarla)"; ?></label><input type="password" name="password" minlength="8" class="form-control" <?php if (!$modoEditar) echo "required"; ?>></div>
    <div class="col-md-6"><label class="form-label">Rol</label>
        <select name="rol" class="form-select">
            <option value="comprador">Comprador</option>
            <option value="administrador" <?php if ($editar['rol'] == 'administrador') echo "selected"; ?>>Administrador</option>
        </select>
    </div>
    <div class="col-12">
        <button type="submit" name="guardar_usuario" class="btn btn-success">Guardar</button>
        <a href="admin.php?seccion=usuarios" class="btn btn-secondary">Cancelar</a>
    </div>
</form>
</div>

<div class="seccion">
<h3 class="titulo">👥 Usuarios registrados</h3><div class="table-responsive"><table class="table table-bordered table-hover mt-3"><thead><tr><th>ID</th><th>Usuario</th><th>Correo</th><th>Inicios de sesión</th><th>Rol</th><th>Acciones</th></tr></thead><tbody>
<?php while ($usuario = mysqli_fetch_array($resultadoLista)) { ?>
<tr>
    <td><?php echo $usuario['id']; ?></td>
    <td><?php echo $usuario['usuario']; ?></td>
    <td><?php echo $usuario['correo']; ?></td>
    <td><?php echo $usuario['inicios_sesion']; ?></td>
    <td><?php if ($usuario['rol'] == 'administrador') { ?><span class="badge badge-admin">Administrador</span><?php } else { ?><span class="badge badge-comprador">Comprador</span><?php } ?></td>
    <td class="text-nowrap">
        <a href="admin.php?seccion=usuarios&editar=<?php echo $usuario['id']; ?>" class="btn btn-sm btn-primary">Editar</a>
        <?php if ($usuario['id'] != $_SESSION['id']) { ?>
            <form method="POST" action="admin.php?seccion=usuarios" class="d-inline" onsubmit="return confirm('¿Eliminar este usuario?')">
                <input type="hidden" name="borrar_usuario" value="<?php echo $usuario['id']; ?>">
                <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
            </form>
        <?php } ?>
    </td>
</tr>
<?php } ?>
</tbody></table></div>
</div>

<?php } ?>

</main>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php mysqli_close($conexion); ?>
