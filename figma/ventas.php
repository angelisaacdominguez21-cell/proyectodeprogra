<?php
session_start();
include "conexion.php";

// Solo el administrador puede ver el reporte
if (!isset($_SESSION['id']) || $_SESSION['rol'] != 'administrador') {
    header("Location: login.php");
    exit;
}

// ===============================================
// FECHAS DEL REPORTE (por defecto: el mes actual)
// ===============================================
$desde = $_GET['desde'] ?? date('Y-m-01');
$hasta = $_GET['hasta'] ?? date('Y-m-d');

$fechaValidaDesde = false;
$fechaValidaHasta = false;

if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde)) {
    [$y, $m, $d] = explode('-', $desde);
    $fechaValidaDesde = checkdate((int)$m, (int)$d, (int)$y);
}

if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) {
    [$y, $m, $d] = explode('-', $hasta);
    $fechaValidaHasta = checkdate((int)$m, (int)$d, (int)$y);
}

if (!$fechaValidaDesde || !$fechaValidaHasta || $desde > $hasta) {
    $desde = date('Y-m-01');
    $hasta = date('Y-m-d');
}

$desdeEsc = mysqli_real_escape_string($conexion, $desde);
$hastaEsc = mysqli_real_escape_string($conexion, $hasta);

// Condición que usan todas las consultas
$filtroFecha = "v.fecha >= '$desdeEsc' AND v.fecha < DATE_ADD('$hastaEsc', INTERVAL 1 DAY)";

// Función sencilla para ejecutar consulta directa con mysqli_query
function consultarDirecto($conexion, $sql) {
    return mysqli_query($conexion, $sql);
}

// Lista de ventas del periodo
$ventas = consultarDirecto($conexion,
    "SELECT v.id, v.fecha, v.total, u.usuario
     FROM ventas v LEFT JOIN usuarios u ON u.id = v.usuario_id
     WHERE $filtroFecha ORDER BY v.fecha DESC");

// ===============================================
// EXPORTAR A EXCEL (archivo CSV)
// ===============================================
if (isset($_GET['exportar'])) {
    header("Content-Type: text/csv; charset=UTF-8");
    header("Content-Disposition: attachment; filename=reporte_ventas_{$desde}_a_{$hasta}.csv");

    $archivo = fopen("php://output", "w");
    fwrite($archivo, "\xEF\xBB\xBF");   // para que Excel muestre bien los acentos
    // ",", '"', "" = separador, comillas y sin carácter de escape
    // (en PHP 8.4+ hay que indicarlo, si no sale un aviso "Deprecated" dentro del archivo)
    fputcsv($archivo, ["Pedido", "Fecha", "Cliente", "Total"], ",", '"', "");

    $suma = 0;
    while ($v = mysqli_fetch_assoc($ventas)) {
        fputcsv($archivo, [$v['id'], $v['fecha'], $v['usuario'] ?? 'Usuario eliminado', $v['total']], ",", '"', "");
        $suma += $v['total'];
    }
    fputcsv($archivo, ["", "", "TOTAL", $suma], ",", '"', "");
    fclose($archivo);
    exit;
}

// ===============================================
// RESÚMENES
// ===============================================
$resumen = mysqli_fetch_assoc(consultarDirecto($conexion,
    "SELECT COUNT(*) AS cantidad, COALESCE(SUM(total),0) AS dinero FROM ventas v WHERE $filtroFecha"));

$porDia = consultarDirecto($conexion,
    "SELECT DATE(v.fecha) AS dia, COUNT(*) AS cantidad, SUM(v.total) AS dinero
     FROM ventas v WHERE $filtroFecha GROUP BY DATE(v.fecha) ORDER BY dia DESC");

$porMes = consultarDirecto($conexion,
    "SELECT DATE_FORMAT(v.fecha, '%m/%Y') AS mes, COUNT(*) AS cantidad, SUM(v.total) AS dinero
     FROM ventas v WHERE $filtroFecha GROUP BY DATE_FORMAT(v.fecha, '%m/%Y') ORDER BY MIN(v.fecha) DESC");

$porJuego = consultarDirecto($conexion,
    "SELECT d.nombre_juego, SUM(d.cantidad) AS piezas, SUM(d.subtotal) AS dinero
     FROM detalle_ventas d INNER JOIN ventas v ON v.id = d.venta_id
     WHERE $filtroFecha GROUP BY d.nombre_juego ORDER BY dinero DESC");
?>
<!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Reporte de Ventas - GameStore</title>
<style>
*{box-sizing:border-box}body{margin:0;padding:25px;background:#071426;font-family:Arial,sans-serif;color:white}.contenedor{max-width:1200px;margin:auto}h1{color:#00ff99}.panel{background:#0b1f3b;padding:25px;border-radius:15px;margin-bottom:20px}.btn{display:inline-block;padding:11px 18px;background:#203f78;color:white;text-decoration:none;border:none;border-radius:8px;cursor:pointer;font-weight:bold;font-size:14px}.btn:hover{background:#4c53ff}.btn-buscar{background:#00a878}.filtros{display:flex;flex-wrap:wrap;gap:15px;align-items:end}.filtros label{display:block;margin-bottom:8px}input{padding:11px;background:#10203d;border:1px solid #29456c;border-radius:8px;color:white}.tarjetas{display:grid;grid-template-columns:repeat(2,1fr);gap:20px}.tarjeta{background:#12294d;padding:22px;border-radius:12px}.tarjeta p{color:#aaa;margin-bottom:8px}.numero{font-size:28px;color:#00ff99;font-weight:bold}.tabla-contenedor{overflow-x:auto}table{width:100%;border-collapse:collapse;min-width:650px}th,td{padding:14px;border-bottom:1px solid #29456c;text-align:left}th{color:#00ff99;background:#12294d}.sin-ventas{text-align:center;padding:25px;color:#aaa}.ganancia{color:#00ff99;font-weight:bold}.botones{display:flex;flex-wrap:wrap;gap:10px;margin-top:15px}.btn-imprimir{background:#4c53ff}.btn-excel{background:#00a878}@media(max-width:650px){body{padding:12px}.tarjetas{grid-template-columns:1fr}}
/* Al imprimir: fondo blanco y sin botones */
@media print{body{background:white;color:black;padding:0}.no-imprimir{display:none}.panel,.tarjeta{background:white;color:black;border:1px solid #999}h1,th,.numero,.ganancia{color:black}th{background:#eee}}
</style></head><body><div class="contenedor">

<div class="panel"><a href="admin.php" class="btn no-imprimir">← Regresar a administración</a><h1>📊 Reporte de Ventas</h1><p>Consulta las ventas por día, por mes y el dinero generado.</p><p>Periodo: <?php echo htmlspecialchars($desde); ?> al <?php echo htmlspecialchars($hasta); ?></p></div>

<div class="panel no-imprimir"><h2>📅 Buscar ventas por fecha</h2><form method="GET" class="filtros"><div><label>Desde:</label><input type="date" name="desde" value="<?php echo htmlspecialchars($desde); ?>" required></div><div><label>Hasta:</label><input type="date" name="hasta" value="<?php echo htmlspecialchars($hasta); ?>" required></div><button type="submit" class="btn btn-buscar">Buscar reporte</button></form>
<div class="botones"><button onclick="window.print()" class="btn btn-imprimir">🖨️ Imprimir / Guardar PDF</button><a href="ventas.php?desde=<?php echo urlencode($desde); ?>&hasta=<?php echo urlencode($hasta); ?>&exportar=1" class="btn btn-excel">📥 Exportar a Excel</a></div></div>

<div class="tarjetas"><div class="tarjeta"><p>VENTAS REALIZADAS EN EL PERIODO</p><div class="numero"><?php echo $resumen['cantidad']; ?></div></div><div class="tarjeta"><p>DINERO TOTAL VENDIDO EN EL PERIODO</p><div class="numero">$<?php echo number_format($resumen['dinero'], 2); ?> MXN</div></div></div>

<div class="panel" style="margin-top:20px"><h2>📆 Ganancias por día</h2><div class="tabla-contenedor"><table><thead><tr><th>Día</th><th>Número de ventas</th><th>Dinero generado</th></tr></thead><tbody><?php if (mysqli_num_rows($porDia) > 0) { while ($dia = mysqli_fetch_assoc($porDia)) { ?><tr><td><?php echo htmlspecialchars($dia['dia']); ?></td><td><?php echo $dia['cantidad']; ?></td><td class="ganancia">$<?php echo number_format($dia['dinero'], 2); ?> MXN</td></tr><?php } } else { ?><tr><td colspan="3" class="sin-ventas">No hay ventas registradas en este periodo.</td></tr><?php } ?></tbody></table></div></div>

<div class="panel"><h2>🗓️ Ganancias por mes</h2><div class="tabla-contenedor"><table><thead><tr><th>Mes</th><th>Número de ventas</th><th>Dinero generado</th></tr></thead><tbody><?php if (mysqli_num_rows($porMes) > 0) { while ($mes = mysqli_fetch_assoc($porMes)) { ?><tr><td><?php echo htmlspecialchars($mes['mes']); ?></td><td><?php echo $mes['cantidad']; ?></td><td class="ganancia">$<?php echo number_format($mes['dinero'], 2); ?> MXN</td></tr><?php } } else { ?><tr><td colspan="3" class="sin-ventas">No hay ventas registradas en este periodo.</td></tr><?php } ?></tbody></table></div></div>

<div class="panel"><h2>🎮 Ganancias por videojuego</h2><div class="tabla-contenedor"><table><thead><tr><th>Videojuego</th><th>Piezas vendidas</th><th>Dinero generado</th></tr></thead><tbody><?php if (mysqli_num_rows($porJuego) > 0) { while ($j = mysqli_fetch_assoc($porJuego)) { ?><tr><td><?php echo htmlspecialchars($j['nombre_juego']); ?></td><td><?php echo $j['piezas']; ?></td><td class="ganancia">$<?php echo number_format($j['dinero'], 2); ?> MXN</td></tr><?php } } else { ?><tr><td colspan="3" class="sin-ventas">No hay ventas registradas en este periodo.</td></tr><?php } ?></tbody></table></div></div>

<div class="panel"><h2>🧾 Historial de ventas</h2><div class="tabla-contenedor"><table><thead><tr><th>Número de venta</th><th>Cliente</th><th>Fecha y hora</th><th>Total</th><th class="no-imprimir"></th></tr></thead><tbody><?php if (mysqli_num_rows($ventas) > 0) { while ($venta = mysqli_fetch_assoc($ventas)) { ?><tr><td>#<?php echo $venta['id']; ?></td><td><?php echo htmlspecialchars($venta['usuario'] ?? 'Usuario eliminado'); ?></td><td><?php echo htmlspecialchars($venta['fecha']); ?></td><td class="ganancia">$<?php echo number_format($venta['total'], 2); ?> MXN</td><td class="no-imprimir"><a href="carrito.php?pedido=<?php echo $venta['id']; ?>" class="btn">Ver</a></td></tr><?php } ?><tr><th colspan="3">TOTAL DEL PERIODO</th><th>$<?php echo number_format($resumen['dinero'], 2); ?> MXN</th><th class="no-imprimir"></th></tr><?php } else { ?><tr><td colspan="5" class="sin-ventas">No hay ventas registradas en este periodo.</td></tr><?php } ?></tbody></table></div></div>

</div></body></html>
<?php mysqli_close($conexion); ?>