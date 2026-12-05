<?php
session_start();
include "conexion.php";

/* CATEGORÍA ELEGIDA EN LOS ICONOS DE LA PÁGINA PRINCIPAL
   inicio = todos · top = más caros · descargas = más vendidos · número = id de categoría */

$categoria = $_GET['categoria'] ?? 'inicio';

if ($categoria == "inicio") {

    $resultado = mysqli_query($conexion,
        "SELECT j.*, c.nombre AS categoria FROM juegos j
         INNER JOIN categorias c ON c.id = j.categoria_id
         WHERE j.activo = 1 ORDER BY j.nombre");
    $titulo = "🎮 Todos los Juegos";

} elseif ($categoria == "top") {

    $resultado = mysqli_query($conexion,
        "SELECT j.*, c.nombre AS categoria FROM juegos j
         INNER JOIN categorias c ON c.id = j.categoria_id
         WHERE j.activo = 1 ORDER BY j.precio DESC");
    $titulo = "🏆 Top Juegos";

} elseif ($categoria == "descargas") {

    $resultado = mysqli_query($conexion,
        "SELECT j.*, c.nombre AS categoria,
                (SELECT COALESCE(SUM(d.cantidad), 0) FROM detalle_ventas d WHERE d.juego_id = j.id) AS vendidos
         FROM juegos j INNER JOIN categorias c ON c.id = j.categoria_id
         WHERE j.activo = 1 ORDER BY vendidos DESC LIMIT 6");
    $titulo = "⬇️ Más Vendidos";

} else {

    // Categoría por ID: se convierte a entero para evitar que se introduzca SQL.
    $idCategoria = (int)$categoria;

    $resultado = mysqli_query($conexion,
        "SELECT j.*, c.nombre AS categoria FROM juegos j
         INNER JOIN categorias c ON c.id = j.categoria_id
         WHERE j.activo = 1 AND j.categoria_id = $idCategoria
         ORDER BY j.nombre");

    $consultaCategoria = mysqli_query($conexion,
        "SELECT nombre, icono FROM categorias WHERE id = $idCategoria");
    $cat = $consultaCategoria ? mysqli_fetch_assoc($consultaCategoria) : null;

    $titulo = $cat ? $cat['icono'] . " Juegos de " . $cat['nombre'] : "Categoría no encontrada";
}

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title><?php echo htmlspecialchars($titulo); ?></title>

<style>

*{
margin:0;
padding:0;
box-sizing:border-box;
font-family:Arial,sans-serif;
}

body{
background:#081120;
color:white;
}

header{

background:#091628;
padding:20px;

display:flex;
justify-content:space-between;
align-items:center;

}

.logo{

font-size:28px;
font-weight:bold;
color:#4c53ff;

}

.btn-volver{

background:#4c53ff;
padding:10px 20px;
border-radius:8px;
text-decoration:none;
color:white;

}

.banner{

padding:40px;
text-align:center;

background:
linear-gradient(
135deg,
#101f38,
#15284c
);

}

.banner h1{
font-size:40px;
}

.contenedor{

width:95%;
margin:auto;
padding:30px 0;

}

.juegos{

display:grid;

grid-template-columns:
repeat(auto-fill,minmax(250px,1fr));

gap:25px;

}

.card{

background:#0f1b31;

border-radius:15px;

overflow:hidden;

transition:.3s;

box-shadow:
0 5px 15px rgba(0,0,0,.3);

}

.card:hover{

transform:translateY(-10px);

box-shadow:
0 10px 25px rgba(76,83,255,.5);

}

.card img{

width:100%;
height:260px;
object-fit:cover;

}

.info{
padding:15px;
}

.info h3{
margin-bottom:10px;
}

.categoria{

color:#97a4c9;
font-size:14px;
margin-bottom:10px;
}

.precio{

color:#00ff80;

font-size:22px;

font-weight:bold;

margin-bottom:15px;

}

.btn-comprar{

display:block;

text-align:center;

background:#4c53ff;

color:white;

text-decoration:none;

padding:12px;

border-radius:8px;

font-weight:bold;

}

.btn-comprar:hover{

background:#7165ff;

}

.agotado{
color:#ff7777;
font-weight:bold;
}

.vacio{
background:#0f1b31;
padding:25px;
border-radius:10px;
text-align:center;
color:#ccc;
}

@media(max-width:600px){

.banner h1{
font-size:26px;
}

.card img{
height:200px;
}

}

</style>

</head>

<body>

<header>

<div class="logo">
GameStore
</div>

<a href="index.php"
class="btn-volver">

← Volver

</a>

</header>

<div class="banner">

<h1>
<?php echo htmlspecialchars($titulo); ?>
</h1>

</div>

<div class="contenedor">

<?php if (!$resultado) { ?>
<div class="vacio">No se pudo cargar el catálogo. Verifica la conexión y las tablas de la base de datos.</div>
<?php } elseif (mysqli_num_rows($resultado) == 0) { ?>
<div class="vacio">Todavía no hay juegos en esta categoría.</div>
<?php } ?>

<div class="juegos">

<?php

while ($juego = mysqli_fetch_assoc($resultado))
{

?>

<div class="card">

<img
src="../img/<?php echo htmlspecialchars($juego['imagen']); ?>"
alt="<?php echo htmlspecialchars($juego['nombre']); ?>">

<div class="info">

<h3>
<?php echo htmlspecialchars($juego['nombre']); ?>
</h3>

<p class="categoria">
<?php echo htmlspecialchars($juego['categoria']); ?> · <?php echo htmlspecialchars($juego['plataforma']); ?>
</p>

<p class="precio">
$<?php echo number_format($juego['precio'], 2); ?> MXN
</p>

<?php if ($juego['stock'] > 0) { ?>

<a
href="carrito.php?agregar=<?php echo $juego['id']; ?>"
class="btn-comprar">

🛒 Comprar Ahora

</a>

<?php } else { ?>

<p class="agotado">Agotado</p>

<?php } ?>

</div>

</div>

<?php

}

?>

</div>

</div>

</body>
</html>
