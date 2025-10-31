<?php
// gestionar_ventas.php
require 'verificar_sesion.php'; // 1. ¡Guardia de seguridad!
require 'conexion.php';         // 2. Conexión a la BD

$mensaje = $_GET['mensaje'] ?? ''; // Para mostrar mensajes de éxito o error

// 3. Obtener todas las ventas con datos del cliente y vendedor
// Usamos JOIN para cruzar las tablas y obtener nombres legibles
try {
    $sql = "
        SELECT 
            v.id, v.fecha, v.total, v.estado,
            c.nombre AS cliente_nombre,
            u.nombre_completo AS vendedor_nombre
        FROM ventas v
        JOIN clientes c ON v.id_cliente = c.id
        JOIN usuarios u ON v.id_vendedor = u.id
        ORDER BY v.fecha DESC
    ";
    $stmt = $pdo->query($sql);
    $ventas = $stmt->fetchAll();

} catch (\PDOException $e) {
    die("Error al consultar las ventas: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Historial de Ventas</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background-color: #f4f4f4; }
        .container { max-width: 1000px; margin: auto; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        h1 { color: #333; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .mensaje { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; padding: 10px; border-radius: 5px; margin-bottom: 15px; }
        .mensaje-error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .btn-anular { 
            background-color: #dc3545; color: white; padding: 5px 10px; 
            text-decoration: none; border-radius: 4px; font-size: 12px;
        }
        .venta-anulada { background-color: #fdeeee; color: #999; text-decoration: line-through; }
    </style>
</head>
<body>
    <div class="container">
        <a href="index.php">← Volver al Menú Principal</a>
        <h1>Historial de Ventas</h1>

        <?php if ($mensaje && str_contains($mensaje, 'Error')): ?>
            <div class="mensaje mensaje-error"><?php echo htmlspecialchars($mensaje); ?></div>
        <?php elseif ($mensaje): ?>
            <div class="mensaje"><?php echo htmlspecialchars($mensaje); ?></div>
        <?php endif; ?>

        <table>
            <thead>
                <tr>
                    <th>ID Venta</th>
                    <th>Fecha</th>
                    <th>Cliente</th>
                    <th>Vendedor</th>
                    <th>Total</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ventas as $venta): ?>
                    <tr class<?php echo ($venta['estado'] == 'anulada') ? 'venta-anulada' : ''; ?>">
                        <td><?php echo $venta['id']; ?></td>
                        <td><?php echo date('d/m/Y H:i', strtotime($venta['fecha'])); ?></td>
                        <td><?php echo htmlspecialchars($venta['cliente_nombre']); ?></td>
                        <td><?php echo htmlspecialchars($venta['vendedor_nombre']); ?></td>
                        <td>$<?php echo number_format($venta['total'], 2); ?></td>
                        <td><?php echo ucfirst($venta['estado']); // 'Completada' o 'Anulada' ?></td>
                        <td>
                            <?php if ($ROL_USUARIO == 'admin' && $venta['estado'] == 'completada'): ?>
                                <a href="anular_venta.php?id=<?php echo $venta['id']; ?>" 
                                   class="btn-anular" 
                                   onclick="return confirm('¿Está seguro de que desea ANULAR esta venta? Esta acción devolverá el stock y registrará un egreso en la caja.');">
                                    Anular Venta
                                </a>
                            <?php endif; ?>
                            
                            <a href="generar_factura.php?id=<?php echo $venta['id']; ?>" target="_blank">Ver PDF</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>