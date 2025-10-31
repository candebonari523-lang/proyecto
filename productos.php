<?php
// productos.php
require 'conexion.php';

$mensaje = '';
$producto_a_editar = null;
$modo_edicion = false;

// --- LÓGICA 1: MANEJAR FORMULARIOS (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    try {
        // --- ACCIÓN: AGREGAR NUEVO PRODUCTO ---
        if ($accion == 'agregar') {
            $sql = "INSERT INTO productos (codigo_sku, nombre, descripcion, precio_venta, stock) 
                    VALUES (?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $_POST['codigo_sku'],
                $_POST['nombre'],
                $_POST['descripcion'],
                $_POST['precio_venta'],
                $_POST['stock']
            ]);
            $mensaje = 'Producto agregado con éxito.';
        }

        // --- ACCIÓN: ACTUALIZAR PRODUCTO ---
        if ($accion == 'actualizar') {
            $sql = "UPDATE productos SET 
                        codigo_sku = ?, 
                        nombre = ?, 
                        descripcion = ?, 
                        precio_venta = ?, 
                        stock = ? 
                    WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $_POST['codigo_sku'],
                $_POST['nombre'],
                $_POST['descripcion'],
                $_POST['precio_venta'],
                $_POST['stock'],
                $_POST['id_producto'] // ID del producto que se está editando
            ]);
            $mensaje = 'Producto actualizado con éxito.';
        }

        // --- ACCIÓN: CAMBIAR ESTADO (ACTIVAR/DESACTIVAR) ---
        // (Usamos la columna 'estado' que agregamos)
        if ($accion == 'cambiar_estado') {
            $nuevo_estado = $_POST['nuevo_estado'];
            $id_producto = $_POST['id_producto'];

            $sql = "UPDATE productos SET estado = ? WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$nuevo_estado, $id_producto]);
            
            $mensaje = 'Estado del producto actualizado.';
        }

    } catch (\PDOException $e) {
        $mensaje = 'Error: ' . $e->getMessage();
    }
}

// --- LÓGICA 2: MODO EDICIÓN (GET) ---
// Si la URL es "productos.php?editar=5", cargamos los datos de ese producto
if (isset($_GET['editar']) && is_numeric($_GET['editar'])) {
    $id_editar = $_GET['editar'];
    $modo_edicion = true;

    $stmt = $pdo->prepare("SELECT * FROM productos WHERE id = ?");
    $stmt->execute([$id_editar]);
    $producto_a_editar = $stmt->fetch();
}

// --- LÓGICA 3: OBTENER LISTA DE PRODUCTOS ---
// Siempre cargamos todos los productos para mostrarlos en la tabla de abajo
$lista_productos = [];
try {
    $stmt = $pdo->query("SELECT * FROM productos ORDER BY nombre ASC");
    $lista_productos = $stmt->fetchAll();
} catch (\PDOException $e) {
    $mensaje = 'Error al cargar productos: ' . $e->getMessage();
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Productos</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background-color: #f4f4f4; }
        h1, h2 { color: #333; }
        .container { max-width: 1000px; margin: auto; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .form-container { margin-bottom: 20px; padding: 15px; border: 1px solid #ddd; border-radius: 5px; background-color: #f9f9f9; }
        .form-container input[type="text"],
        .form-container input[type="number"],
        .form-container textarea { width: 95%; padding: 8px; margin-bottom: 10px; border: 1px solid #ccc; border-radius: 4px; }
        .form-container button { background-color: #007bff; color: white; padding: 10px 15px; border: none; border-radius: 4px; cursor: pointer; }
        .form-container button.btn-guardar { background-color: #28a745; }
        .form-container a { text-decoration: none; color: #555; margin-left: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .mensaje { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; padding: 10px; border-radius: 5px; margin-bottom: 15px; }
        .mensaje-error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .btn-accion { padding: 5px 10px; border: none; border-radius: 4px; cursor: pointer; color: white; }
        .btn-editar { background-color: #ffc107; color: #333; text-decoration: none; }
        .btn-desactivar { background-color: #dc3545; }
        .btn-activar { background-color: #28a745; }
        .estado-inactivo { background-color: #eee; color: #777; }
    </style>
</head>
<body>

    <div class="container">
        <a href="index.php">← Volver al Menú Principal</a>
        <h1>Gestión de Productos</h1>
        
        <?php if ($mensaje && str_contains($mensaje, 'Error')): ?>
            <div class="mensaje mensaje-error"><?php echo htmlspecialchars($mensaje); ?></div>
        <?php elseif ($mensaje): ?>
            <div class="mensaje"><?php echo htmlspecialchars($mensaje); ?></div>
        <?php endif; ?>

        <div class="form-container">
            <h2><?php echo $modo_edicion ? '✏️ Editando Producto' : '➕ Agregar Nuevo Producto'; ?></h2>
            
            <form action="productos.php" method="POST">
                
                <?php if ($modo_edicion): ?>
                    <input type="hidden" name="accion" value="actualizar">
                    <input type="hidden" name="id_producto" value="<?php echo $producto_a_editar['id']; ?>">
                <?php else: ?>
                    <input type="hidden" name="accion" value="agregar">
                <?php endif; ?>

                <label for="nombre">Nombre del Producto:</label>
                <input type="text" id="nombre" name="nombre" value="<?php echo htmlspecialchars($producto_a_editar['nombre'] ?? ''); ?>" required>
                
                <label for="codigo_sku">Código (SKU):</label>
                <input type="text" id="codigo_sku" name="codigo_sku" value="<?php echo htmlspecialchars($producto_a_editar['codigo_sku'] ?? ''); ?>">

                <label for="descripcion">Descripción:</label>
                <textarea id="descripcion" name="descripcion" rows="3"><?php echo htmlspecialchars($producto_a_editar['descripcion'] ?? ''); ?></textarea>

                <label for="precio_venta">Precio de Venta ($):</label>
                <input type="number" id="precio_venta" name="precio_venta" step="0.01" min="0" value="<?php echo htmlspecialchars($producto_a_editar['precio_venta'] ?? '0.00'); ?>" required>

                <label for="stock">Stock Actual:</label>
                <input type="number" id="stock" name="stock" step="1" min="0" value="<?php echo htmlspecialchars($producto_a_editar['stock'] ?? '0'); ?>" required>

                <button type="submit" class="<?php echo $modo_edicion ? 'btn-guardar' : ''; ?>">
                    <?php echo $modo_edicion ? 'Guardar Cambios' : 'Agregar Producto'; ?>
                </button>
                
                <?php if ($modo_edicion): ?>
                    <a href="productos.php">Cancelar Edición</a>
                <?php endif; ?>
            </form>
        </div>

        <h2>Inventario Actual</h2>
        <table>
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>SKU</th>
                    <th>Precio</th>
                    <th>Stock</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lista_productos as $prod): ?>
                    <tr class="<?php echo $prod['estado'] == 0 ? 'estado-inactivo' : ''; ?>">
                        <td><?php echo htmlspecialchars($prod['nombre']); ?></td>
                        <td><?php echo htmlspecialchars($prod['codigo_sku']); ?></td>
                        <td>$<?php echo number_format($prod['precio_venta'], 2); ?></td>
                        <td><?php echo $prod['stock']; ?></td>
                        <td><?php echo $prod['estado'] == 1 ? 'Activo' : 'Inactivo'; ?></td>
                        <td>
                            <a href="productos.php?editar=<?php echo $prod['id']; ?>" class="btn-accion btn-editar">Editar</a>
                            
                            <form action="productos.php" method="POST" style="display:inline;">
                                <input type="hidden" name="accion" value="cambiar_estado">
                                <input type="hidden" name="id_producto" value="<?php echo $prod['id']; ?>">
                                
                                <?php if ($prod['estado'] == 1): ?>
                                    <input type="hidden" name="nuevo_estado" value="0">
                                    <button type="submit" class="btn-accion btn-desactivar" onclick="return confirm('¿Desactivar este producto? No aparecerá en nuevas ventas.');">Desactivar</button>
                                <?php else: ?>
                                    <input type="hidden" name="nuevo_estado" value="1">
                                    <button type="submit" class="btn-accion btn-activar">Activar</button>
                                <?php endif; ?>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    </div>

</body>
</html>