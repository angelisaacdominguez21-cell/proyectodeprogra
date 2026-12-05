<?php
session_start();
include "conexion.php";

/* JUEGOS DESTACADOS PARA EL CARRUSEL (los marca el admin) */
$resultado = mysqli_query($conexion, "SELECT * FROM juegos WHERE activo = 1 AND destacado = 1 ORDER BY id LIMIT 5");
$destacados = [];
while ($fila = mysqli_fetch_assoc($resultado)) {
    $destacados[] = $fila;
}
$totalSlides = max(count($destacados), 1);

/* CATEGORÍAS PARA LOS ICONOS */
$categorias = mysqli_query($conexion, "SELECT * FROM categorias ORDER BY nombre");

/* JUEGOS POPULARES: los más vendidos (si no hay ventas, los más nuevos) */
$populares = mysqli_query($conexion,
    "SELECT j.*, (SELECT COALESCE(SUM(d.cantidad), 0) FROM detalle_ventas d WHERE d.juego_id = j.id) AS vendidos
     FROM juegos j
     WHERE j.activo = 1
     ORDER BY vendidos DESC, j.id DESC
     LIMIT 4");
?>
<!DOCTYPE html>
<html lang="es">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>GameStore</title>

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
}

body{
    background:#081120;
    font-family:Arial, sans-serif;
    color:white;
}

/* Barra superior */

nav{
    background:#091628;
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:10px 20px;
}

.logo{
    display:flex;
    align-items:center;
    gap:10px;
    font-size:18px;
    font-weight:bold;
}

.logo img{
    width:40px;
    height:40px;
    object-fit:contain;
}

/* Buscador */

.buscador form{
    display:flex;
    align-items:center;
    gap:8px;
}

.buscador input{
    width:300px;
    padding:11px 15px;
    background:#14243d;
    border:2px solid #263c60;
    border-radius:10px;
    color:white;
    font-size:14px;
    outline:none;
    transition:0.3s;
}

.buscador input::placeholder{
    color:#a5b4cc;
}

.buscador input:focus{
    border-color:#7165ff;
    background:#1a2d4b;
    box-shadow:0 0 10px rgba(113,101,255,0.35);
}

/* Boton Buscar */

.btn-buscar{
    padding:11px 18px;
    background:#4c53ff;
    color:white;
    border:none;
    border-radius:10px;
    cursor:pointer;
    font-size:14px;
    font-weight:bold;
    transition:0.3s;
}

.btn-buscar:hover{
    background:#7165ff;
}

/* BOTONES GAMING */

.botones{
    display:flex;
    gap:12px;
}

.botones a{
    text-decoration:none;
    color:white;
    padding:11px 22px;
    border-radius:12px;
    font-size:14px;
    font-weight:bold;
    transition:all .3s ease;
    position:relative;
    overflow:hidden;
    background:#14243d;
}

/* Iniciar sesión */

.botones a:first-child{
    background:linear-gradient(135deg,#4c53ff,#7c4dff);
    box-shadow:0 4px 15px rgba(76,83,255,.35);
}

/* Admin */

.botones .btn-admin{
    background:linear-gradient(135deg,#ff9800,#ffc107);
    color:#081120;
    box-shadow:0 4px 15px rgba(255,193,7,.3);
}

.botones .btn-admin:hover{
    background:#ffca28;
    transform:translateY(-3px);
}

/* Carrito */

.botones a:last-child{
    background:linear-gradient(135deg,#00c853,#00e676);
    box-shadow:0 4px 15px rgba(0,230,118,.35);
}

.botones a:hover{
    transform:translateY(-3px);
}

/* EFECTO BRILLO */

.botones a::before{
    content:'';
    position:absolute;
    top:0;
    left:-100%;
    width:100%;
    height:100%;
    background:linear-gradient(
        90deg,
        transparent,
        rgba(255,255,255,.25),
        transparent
    );
    transition:.7s;
}

.botones a:hover::before{
    left:100%;
}

/* CARRUSEL */

.carrusel{
    width:95%;
    height:250px;
    margin:20px auto;
    overflow:hidden;
    border-radius:12px;
    position:relative;
}

.carrusel-track{
    display:flex;
    width:<?php echo $totalSlides * 100; ?>%;
    height:100%;
    animation:mover <?php echo $totalSlides * 4; ?>s infinite;
}

.slide{
    flex:0 0 <?php echo 100 / $totalSlides; ?>%;
    height:100%;
    display:flex;
    align-items:center;
    justify-content:space-between;
    padding:20px 35px;
    background:linear-gradient(110deg,#101e36,#182c4b);
    overflow:hidden;
}

/* Texto del carrusel */

.slide-info{
    width:50%;
    padding-right:10px;
    z-index:2;
}

.slide-info h2{
    font-size:27px;
    margin-bottom:10px;
}

.slide-info p{
    font-size:15px;
    color:#c4cde0;
    margin-bottom:20px;
}

/* Boton Comprar */

.btn-comprar{
    display:inline-block;
    background:#4c53ff;
    color:white;
    text-decoration:none;
    padding:11px 22px;
    border-radius:25px;
    font-size:14px;
    font-weight:bold;
    border:none;
    cursor:pointer;
    transition:0.3s;
}

.btn-comprar:hover{
    background:#7165ff;
    transform:scale(1.05);
}

/* Imagenes */

.slide img{
    width:45%;
    height:190px;
    object-fit:contain;
    display:block;
    border-radius:10px;
}

.panel{
    background:#0b1f3b;
    padding:20px;
    border-radius:15px;
    width:95%;
    margin:30px auto;
}

/* Movimiento automatico (se calcula según cuántos juegos hay) */

@keyframes mover{
<?php
for ($i = 0; $i < $totalSlides; $i++) {
    $inicio = round($i * 100 / $totalSlides);
    $fin    = round(($i + 1) * 100 / $totalSlides) - 5;
    $mover  = round($i * 100 / $totalSlides, 4);
    echo "    {$inicio}%, {$fin}% { transform:translateX(-{$mover}%); }\n";
}
?>
    100% { transform:translateX(0); }
}

/* Accesibilidad: si el usuario pidió "reducir movimiento" en su sistema, el carrusel no se mueve */
@media (prefers-reduced-motion: reduce){
    .carrusel-track{ animation:none; }
}

/* Iconos */

.iconos{
    width:95%;
    margin:25px auto;
    display:flex;
    justify-content:space-around;
    gap:15px;
}

.icono{
    background:#0e1a2e;
    width:100px;
    height:80px;
    border-radius:12px;
    text-align:center;
    line-height:80px;
    font-size:30px;
    transition:0.3s;
    cursor:pointer;
    text-decoration:none;
    color:white;
}

.icono:hover{
    background:#263c60;
    transform:translateY(-5px);
}

/* Juegos */

.titulo{
    width:95%;
    margin:25px auto;
}

.juegos{
    width:95%;
    margin:auto;
    display:flex;
    gap:15px;
    justify-content:space-between;
}

.card{
    background:#0f1b31;
    width:23%;
    border-radius:10px;
    overflow:hidden;
    transition:0.3s;
}

.card:hover{
    transform:translateY(-5px);
}

.card img{
    width:100%;
    height:140px;
    object-fit:cover;
}

.info{
    padding:12px;
}

.precio{
    color:#00ff80;
    margin-top:5px;
    font-weight:bold;
}

.agotado{
    color:#ff7777;
    margin-top:10px;
}

/* Botones de los juegos */

.info .btn-comprar{
    width:100%;
    margin-top:12px;
    padding:10px;
    border-radius:7px;
    font-size:13px;
    text-align:center;
}

/* Adaptacion a celulares */

@media(max-width:900px){

    nav{
        flex-wrap:wrap;
        gap:12px;
    }

    .buscador input{
        width:200px;
    }

    .botones{
        flex-wrap:wrap;
    }

    .carrusel{
        height:220px;
    }

    .slide{
        padding:15px;
    }

    .slide-info h2{
        font-size:20px;
    }

    .slide-info p{
        font-size:12px;
    }

    .slide img{
        height:160px;
    }

    .icono{
        width:75px;
        height:70px;
        line-height:70px;
        font-size:26px;
    }

    .juegos{
        flex-wrap:wrap;
    }

    .card{
        width:48%;
        margin-bottom:15px;
    }

}

@media(max-width:500px){

    .carrusel{
        height:190px;
    }

    .slide{
        padding:10px;
    }

    .slide-info h2{
        font-size:16px;
    }

    .slide-info p{
        font-size:11px;
        margin-bottom:12px;
    }

    .slide img{
        width:43%;
        height:130px;
    }

    .btn-comprar{
        padding:8px 12px;
        font-size:11px;
    }

    .iconos{
        flex-wrap:wrap;
    }

    .card{
        width:100%;
    }

}

</style>
</head>

<body>

<!-- BARRA SUPERIOR -->

<nav>

<div class="logo">
    <img src="../img/foto.jpg" alt="Logo GameStore">
    Video Juegos Chingones
</div>

<!-- BUSCADOR -->

<div class="buscador">

<form action="buscar.php" method="GET">

<input type="text"
name="busqueda"
placeholder="🔍 Buscar juegos...">

<button type="submit" class="btn-buscar">
Buscar
</button>

</form>

</div>

<!-- BOTONES (cambian si hay sesión iniciada) -->

<div class="botones">

    <?php if (isset($_SESSION['id'])) { ?>

        <a href="cerrar_sesion.php">Cerrar sesión (<?php echo htmlspecialchars($_SESSION['usuario']); ?>)</a>

        <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] == 'administrador') { ?>
            <a href="admin.php" class="btn-admin">🔐 Panel de administración</a>
        <?php } ?>

    <?php } else { ?>

        <a href="login.php">Iniciar Sesión</a>
        <a href="registro.php">Registrarse</a>

    <?php } ?>

    <a href="carrito.php">Carrito</a>

</div>

</nav>

<!-- CARRUSEL (juegos destacados desde la base de datos) -->

<div class="carrusel">

<div class="carrusel-track">

<?php foreach ($destacados as $juego) { ?>

<div class="slide">

<div class="slide-info">

<h2><?php echo htmlspecialchars($juego['nombre']); ?></h2>

<p><?php echo htmlspecialchars($juego['descripcion']); ?></p>

<?php if ($juego['stock'] > 0) { ?>

<a
href="carrito.php?agregar=<?php echo $juego['id']; ?>"
class="btn-comprar">
🛒 Comprar Ahora
</a>

<?php } else { ?>

<p>Producto agotado.</p>

<?php } ?>

</div>

<img src="../img/<?php echo htmlspecialchars($juego['imagen']); ?>" alt="<?php echo htmlspecialchars($juego['nombre']); ?>">

</div>

<?php } ?>

<?php if (empty($destacados)) { ?>
<!-- Si el admin no ha marcado juegos destacados, el carrusel no se queda vacío -->
<div class="slide">
<div class="slide-info">
<h2>Bienvenido a la tienda</h2>
<p>Explora todo nuestro catálogo de videojuegos.</p>
<a href="demjuegos.php?categoria=inicio" class="btn-comprar">🎮 Ver catálogo</a>
</div>
</div>
<?php } ?>

</div>

</div>

<!-- MENU DE ICONOS (categorías desde la base de datos) -->

<div class="iconos">

<!-- aria-label: el lector de pantalla dice el nombre y no solo el emoji -->
<a href="demjuegos.php?categoria=inicio" class="icono" title="Todos los juegos" aria-label="Todos los juegos">🏠</a>

<?php while ($cat = mysqli_fetch_assoc($categorias)) { ?>
<a href="demjuegos.php?categoria=<?php echo $cat['id']; ?>" class="icono" title="<?php echo htmlspecialchars($cat['nombre']); ?>" aria-label="<?php echo htmlspecialchars($cat['nombre']); ?>"><?php echo htmlspecialchars($cat['icono']); ?></a>
<?php } ?>

<a href="demjuegos.php?categoria=top" class="icono" title="Top juegos" aria-label="Top juegos">🏆</a>

<a href="demjuegos.php?categoria=descargas" class="icono" title="Más vendidos" aria-label="Más vendidos">⬇️</a>

</div>

<!-- TITULO -->

<div class="titulo">
<h2>🎮 Juegos Populares</h2>
</div>

<!-- JUEGOS (los más vendidos, desde la base de datos) -->

<div class="juegos">

<?php while ($juego = mysqli_fetch_assoc($populares)) { ?>

<div class="card">

<img src="../img/<?php echo htmlspecialchars($juego['imagen']); ?>" alt="<?php echo htmlspecialchars($juego['nombre']); ?>">

<div class="info">

<h4><?php echo htmlspecialchars($juego['nombre']); ?></h4>

<p class="precio">$<?php echo number_format($juego['precio'], 2); ?> MXN</p>

<?php if ($juego['stock'] > 0) { ?>

<a
href="carrito.php?agregar=<?php echo $juego['id']; ?>"
class="btn-comprar">
🛒 Comprar Ahora
</a>

<?php } else { ?>

<p class="agotado">Producto agotado.</p>

<?php } ?>

</div>

</div>

<?php } ?>

</div>

<div class="panel">

    <!-- La página es pública: no se publican domicilio ni teléfono personales -->
    <h2>📋 Nombre Del Creador</h2>
    <ul>
        <li>Angel Isaac Dominguez Espinoza</li>
    </ul>
    <h2>📋 Correo Electronico </h2>
    <ul>
        <li>angel.dominguez.espinoza@cbtis89.edu.mx</li>
    </ul>
    <h2>📋 Calle </h2>
    <ul>
        <li>Calle 4 de Abril, Col 8 de Septiembre</li>
    </ul>
</div>

</body>
</html>

