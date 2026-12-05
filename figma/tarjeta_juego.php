<?php
// Tarjeta de un juego (se incluye dentro de un foreach con la variable $j)
// Columnas usadas: id, nombre, categoria, precio, stock, imagen
$volverTarjeta = isset($volverTarjeta) ? $volverTarjeta : 'index.php';
?>
<article class="card">

    <div class="card__media">
        <img src="../img/<?php echo h($j['imagen']); ?>" alt="<?php echo h($j['nombre']); ?>" loading="lazy">
        <span class="badge"><?php echo h($j['categoria']); ?></span>
        <?php if ((int)$j['stock'] <= 0) { ?>
            <span class="badge badge--out">Agotado</span>
        <?php } ?>
    </div>

    <div class="card__body">
        <h3><?php echo h($j['nombre']); ?></h3>

        <div class="card__row">
            <span class="price">$<?php echo number_format($j['precio'], 2); ?></span>
            <span class="stock"><?php echo (int)$j['stock']; ?> pzs</span>
        </div>

        <?php if ((int)$j['stock'] > 0) { ?>
            <form method="POST" action="carrito.php">
                <input type="hidden" name="agregar" value="<?php echo (int)$j['id']; ?>">
                <input type="hidden" name="volver" value="<?php echo h($volverTarjeta); ?>">
                <button class="btn btn--block" type="submit">Agregar al carrito</button>
            </form>
        <?php } else { ?>
            <button class="btn btn--block" type="button" disabled>Agotado</button>
        <?php } ?>
    </div>

</article>
