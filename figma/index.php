<?php
session_start();
include "conexion.php";

// Todos los juegos: alimentan el carrusel y la bóveda
$resultado = mysqli_query($conexion, "SELECT * FROM juegos ORDER BY id");
$juegos = [];
if ($resultado) {
    while ($fila = mysqli_fetch_assoc($resultado)) {
        $juegos[] = $fila;
    }
}

// Categorías distintas para los chips
$categorias = mysqli_query($conexion, "SELECT DISTINCT categoria FROM juegos ORDER BY categoria");

$titulo = "GameStore · Tienda de videojuegos";
$volverTarjeta = 'index.php';
include "header.php";
?>

<!-- ===== LOBBY: carrusel a pantalla completa ===== -->
<section class="hero">
    <div class="hero-track" id="heroTrack">
        <?php foreach ($juegos as $j) { ?>
            <article class="hero-slide" style="background-image:linear-gradient(90deg,rgba(5,5,5,.96) 0%,rgba(5,5,5,.82) 38%,rgba(5,5,5,.18) 100%),url('../img/<?php echo h($j['imagen']); ?>');">
                <div class="hero-slide__content">
                    <span class="kicker"><?php echo h($j['categoria']); ?> · <?php echo (int)$j['stock']; ?> en stock</span>
                    <h1><?php echo h($j['nombre']); ?></h1>
                    <p class="hero-slide__price">$<?php echo number_format($j['precio'], 2); ?> <small>MXN</small></p>
                    <div class="hero-slide__actions">
                        <?php if ((int)$j['stock'] > 0) { ?>
                            <form method="POST" action="carrito.php">
                                <input type="hidden" name="agregar" value="<?php echo (int)$j['id']; ?>">
                                <input type="hidden" name="volver" value="index.php">
                                <button class="btn" type="submit">Añadir al carrito</button>
                            </form>
                        <?php } else { ?>
                            <span class="btn" aria-disabled="true">Agotado</span>
                        <?php } ?>
                        <a class="btn btn--ghost" href="demjuegos.php?categoria=<?php echo urlencode($j['categoria']); ?>">Ver categoría</a>
                    </div>
                </div>
            </article>
        <?php } ?>
    </div>

    <div class="hero-nav">
        <button class="hero-arrow" id="heroPrev" type="button" aria-label="Juego anterior">‹</button>
        <span class="hero-count" id="heroCount">01 / <?php echo sprintf('%02d', max(count($juegos), 1)); ?></span>
        <button class="hero-arrow" id="heroNext" type="button" aria-label="Juego siguiente">›</button>
    </div>
</section>

<!-- ===== Chips de categoría ===== -->
<div class="chips">
    <a class="chip is-active" href="demjuegos.php?categoria=inicio">Todos</a>
    <?php if ($categorias) { while ($cat = mysqli_fetch_assoc($categorias)) { ?>
        <a class="chip" href="demjuegos.php?categoria=<?php echo urlencode($cat['categoria']); ?>"><?php echo h($cat['categoria']); ?></a>
    <?php } } ?>
    <a class="chip" href="demjuegos.php?categoria=descargas">Más vendidos</a>
</div>

<!-- ===== LA BÓVEDA ===== -->
<section class="section">
    <div class="section__head">
        <div>
            <span class="kicker">La bóveda</span>
            <h2>Juegos disponibles</h2>
        </div>
        <a class="link-more" href="demjuegos.php?categoria=inicio">Ver catálogo completo →</a>
    </div>

    <?php if (empty($juegos)) { ?>
        <div class="panel empty">Todavía no hay juegos registrados en la base de datos.</div>
    <?php } else { ?>
        <div class="vault">
            <?php foreach ($juegos as $j) { include "tarjeta_juego.php"; } ?>
        </div>
    <?php } ?>
</section>

<script>
(function () {
    var track = document.getElementById('heroTrack');
    if (!track) return;

    var slides = track.querySelectorAll('.hero-slide');
    var count = document.getElementById('heroCount');
    var actual = 0;

    function pintarContador(n) {
        if (!count) return;
        var total = String(slides.length).padStart(2, '0');
        count.textContent = String(n + 1).padStart(2, '0') + ' / ' + total;
    }

    function ir(n) {
        if (slides.length === 0) return;
        actual = (n + slides.length) % slides.length;
        track.scrollTo({ left: track.clientWidth * actual, behavior: 'smooth' });
        pintarContador(actual);
    }

    var prev = document.getElementById('heroPrev');
    var next = document.getElementById('heroNext');
    var hero = document.querySelector('.hero');
    var auto = null;
    var intervalo = 6000;
    var sinMovimiento = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // El carrusel avanza solo cada 6 segundos y se detiene al pasar el mouse
    function detenerAuto() {
        if (auto) {
            clearInterval(auto);
            auto = null;
        }
    }

    function iniciarAuto() {
        detenerAuto();
        if (sinMovimiento || slides.length < 2) return;
        auto = setInterval(function () { ir(actual + 1); }, intervalo);
    }

    if (prev) prev.addEventListener('click', function () { ir(actual - 1); iniciarAuto(); });
    if (next) next.addEventListener('click', function () { ir(actual + 1); iniciarAuto(); });

    track.addEventListener('scroll', function () {
        var n = Math.round(track.scrollLeft / track.clientWidth);
        if (n !== actual) {
            actual = n;
            pintarContador(n);
        }
    });

    if (hero) {
        hero.addEventListener('mouseenter', detenerAuto);
        hero.addEventListener('mouseleave', iniciarAuto);
        hero.addEventListener('focusin', detenerAuto);
        hero.addEventListener('focusout', iniciarAuto);
        hero.addEventListener('touchstart', detenerAuto, { passive: true });
        hero.addEventListener('touchend', iniciarAuto);
    }

    document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
            detenerAuto();
        } else {
            iniciarAuto();
        }
    });

    iniciarAuto();
})();
</script>

<?php include "footer.php"; ?>
