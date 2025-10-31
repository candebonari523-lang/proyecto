<?php
// anular_venta.php
require 'verificar_sesion.php'; // 1. ¡Guardia de seguridad!
require 'conexion.php';         // 2. Conexión a la BD

// 3. **** VERIFICACIÓN DE PERMISOS ****
// Volvemos a chequear que el usuario sea admin.
// Si un 'vendedor' intenta escribir esta URL, el script se detiene.
if ($ROL_USUARIO != 'admin') {
    die('Acceso denegado. Esta acción requiere permisos de administrador.');
}

// 4. Validar el ID de la venta
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: gestionar_ventas.php?mensaje=Error: ID de venta no válido.');
    exit;
}
$id_venta_a_anular = $_GET['id'];

// --- 5. INICIO DE LA TRANSACCIÓN DE ANULACIÓN ---
// Esto es el opuesto a 'nueva_venta.php'. Hacemos 4 cosas:
// 1. Devolver el stock.
// 2. Cambiar el estado de la venta.
// 3. Registrar un egreso en la caja.
// 4. Obtener el total de la venta.

try {
    $pdo->beginTransaction();

    // Primero, buscar la venta y verificar que no esté ya anulada
    $stmt = $pdo->prepare("SELECT * FROM ventas WHERE id = ?");
    $stmt->execute([$id_venta_a_anular]);
    $venta = $stmt->fetch();

    if (!$venta || $venta['estado'] == 'anulada') {
        throw new Exception('La venta no existe o ya ha sido anulada.');
    }
    
    // Segundo, buscar los productos de esa venta
    $stmt_detalle = $pdo->prepare("SELECT id_producto, cantidad FROM ventas_detalle WHERE id_venta = ?");
    $stmt_detalle->execute([$id_venta_a_anular]);
    $detalles = $stmt_detalle->fetchAll();

    // Tercero, devolver el stock (bucle)
    $sql_update_stock = "UPDATE productos SET stock = stock + ? WHERE id = ?";
    $stmt_stock = $pdo->prepare($sql_update_stock);
    foreach ($detalles as $detalle) {
        $stmt_stock->execute([$detalle['cantidad'], $detalle['id_producto']]);
    }

    // Cuarto, marcar la venta como 'anulada'
    $stmt_anular = $pdo->prepare("UPDATE ventas SET estado = 'anulada' WHERE id = ?");
    $stmt_anular->execute([$id_venta_a_anular]);

    // Quinto, registrar el egreso en la caja
    $sql_caja = "INSERT INTO movimientos_caja (id_venta, descripcion, monto, tipo, id_usuario_registra) 
                 VALUES (?, ?, ?, 'egreso', ?)";
    $stmt_caja = $pdo->prepare($sql_caja);
    $stmt_caja->execute([
        $id_venta_a_anular,
        'Anulación de Venta ID: ' . $id_venta_a_anular,
        $venta['total'], // El mismo monto que entró, ahora sale
        $_SESSION['id_usuario'] // El admin que hizo la anulación
    ]);

    // ¡Éxito! Confirmar todos los cambios
    $pdo->commit();
    
    // Redirigir de vuelta al historial con un mensaje de éxito
    header('Location: gestionar_ventas.php?mensaje=Venta ID ' . $id_venta_a_anular . ' anulada con éxito.');
    exit;

} catch (Exception $e) {
    // Si algo falló, deshacer TODOS los cambios
    $pdo->rollBack();
    
    // Redirigir de vuelta con un mensaje de error
    header('Location: gestionar_ventas.php?mensaje=Error al anular la venta: ' . urlencode($e->getMessage()));
    exit;
}
?>