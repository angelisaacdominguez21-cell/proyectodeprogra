<?php
session_start();
include "conexion.php";

// Solo el administrador puede ver el reporte
if (!esAdmin()) {
    header("Location: login.php");
    exit;
}

// ===============================================
// FECHAS DEL REPORTE (por defecto: el mes actual)
// ===============================================
$desde = isset($_GET['desde']) ? $_GET['desde'] : date('Y-m-01');
$hasta = isset($_GET['hasta']) ? $_GET['hasta'] : date('Y-m-d');

function fechaValida($fecha) {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
        return false;
    }
    return checkdate((int)substr($fecha, 5, 2), (int)substr($fecha, 8, 2), (int)substr($fecha, 0, 4));
}

if (!fechaValida($desde) || !fechaValida($hasta) || $desde > $hasta) {
    $desde = date('Y-m-01');
    $hasta = date('Y-m-d');
}

$sqlPedidos = "SELECT p.*, u.usuario AS cliente,
                      (SELECT COALESCE(SUM(cantidad),0) FROM detalle_ventas d WHERE d.venta_id = p.id) AS piezas
               FROM pedidos p LEFT JOIN usuarios u ON u.id = p.usuario_id
               WHERE p.fecha >= ? AND p.fecha < DATE_ADD(?, INTERVAL 1 DAY)
               ORDER BY p.fecha DESC";

// ===============================================
// EXPORTAR A EXCEL (archivo CSV)
// ===============================================
if (isset($_GET['exportar'])) {
    header("Content-Type: text/csv; charset=UTF-8");
    header("Content-Disposition: attachment; filename=reporte_ventas_{$desde}_a_{$hasta}.csv");

    $archivo = fopen("php://output", "w");
    fwrite($archivo, "\xEF\xBB\xBF");   // para que Excel muestre bien los acentos
    fputcsv($archivo, ["Pedido", "Fecha", "Cliente", "Piezas", "Total"], ",", '"', "");

    $suma = 0;
    $exportar = filas(consulta($conexion, $sqlPedidos, "ss", [$desde, $hasta]));
    foreach ($exportar as $p) {
        fputcsv($archivo, [$p['id'], $p['fecha'], $p['cliente'], $p['piezas'], $p['total']], ",", '"', "");
        $suma = $suma + $p['total'];
    }
    fputcsv($archivo, ["", "", "", "TOTAL", $suma], ",", '"', "");
    fclose($archivo);
    exit;
}

// ===============================================
// RESÚMENES Y LISTA
// ===============================================
$resumen = filas(consulta($conexion,
    "SELECT COUNT(*) AS cantidad, COALESCE(SUM(total),0) AS dinero FROM pedidos p
     WHERE p.fecha >= ? AND p.fecha < DATE_ADD(?, INTERVAL 1 DAY)", "ss", [$desde, $hasta]));
$resumenFila = count($resumen) > 0 ? $resumen[0] : ['cantidad' => 0, 'dinero' => 0];

$pedidos = filas(consulta($conexion, $sqlPedidos, "ss", [$desde, $hasta]));

$titulo = "Reporte de ventas · GameStore";
include "header.php";
?>

<div class="section__head">
    <div>
        <span class="kicker">Reporte</span>
        <h1>Ventas por fecha</h1>
    </div>
    <div class="no-imprimir" style="display:flex;gap:.6rem;flex-wrap:wrap">
        <button class="btn btn--sm" type="button" onclick="window.print()">Imprimir reporte</button>
        <a class="btn btn--ghost btn--sm" href="admin.php?seccion=inicio">Volver al panel</a>
    </div>
</div>

<form class="panel filters no-imprimir" method="GET" action="ventas.php">
    <div class="field">
        <label for="desde">Desde</label>
        <input type="date" id="desde" name="desde" value="<?php echo h($desde); ?>" required>
    </div>
    <div class="field">
        <label for="hasta">Hasta</label>
        <input type="date" id="hasta" name="hasta" value="<?php echo h($hasta); ?>" required>
    </div>
    <button class="btn" type="submit">Filtrar</button>
    <a class="btn btn--ghost" href="ventas.php?desde=<?php echo urlencode($desde); ?>&hasta=<?php echo urlencode($hasta); ?>&exportar=1">Exportar CSV</a>
</form>

<div class="reporte">
<div class="reporte__print-head">
    <h1>GameStore · Reporte de ventas</h1>
    <p>Del <?php echo h($desde); ?> al <?php echo h($hasta); ?></p>
</div>
<div class="stats" style="margin-top:1.4rem">
    <div class="stat"><span>Pedidos en el periodo</span><strong><?php echo (int)$resumenFila['cantidad']; ?></strong></div>
    <div class="stat"><span>Dinero del periodo</span><strong>$<?php echo number_format($resumenFila['dinero'], 2); ?></strong></div>
</div>

<div class="panel" style="margin-top:1.4rem">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>Folio</th><th>Fecha</th><th>Cliente</th><th>Piezas</th><th>Total</th><th></th></tr>
            </thead>
            <tbody>
                <?php if (count($pedidos) > 0) { foreach ($pedidos as $p) { ?>
                    <tr>
                        <td>#<?php echo str_pad((string)$p['id'], 6, '0', STR_PAD_LEFT); ?></td>
                        <td><?php echo h($p['fecha']); ?></td>
                        <td><?php echo h($p['cliente'] !== null ? $p['cliente'] : 'Cliente eliminado'); ?></td>
                        <td><?php echo (int)$p['piezas']; ?></td>
                        <td class="price">$<?php echo number_format($p['total'], 2); ?></td>
                        <td><a class="btn btn--sm btn--ghost" href="finalizar_compra.php?pedido=<?php echo (int)$p['id']; ?>">Ver</a></td>
                    </tr>
                <?php } } else { ?>
                    <tr><td colspan="6" class="empty">No hay ventas registradas en este periodo.</td></tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>
</div>

<?php include "footer.php"; ?>
