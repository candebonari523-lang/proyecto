<?php
// nueva_compra.php
require 'verificar_sesion.php'; // 1. Seguridad
require 'conexion.php';         // 2. Conexión BD

$mensaje = ''; // Para mostrar éxito o error

// --- LÓGICA 2: PROCESAR LA COMPRA (CUANDO SE ENVÍA EL FORMULARIO) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Datos del formulario
    $id_proveedor = $_POST['proveedor'];
    $id_usuario = $_SESSION['id_usuario']; // Quién registra la compra
    
    // Datos del carrito (vienen como arrays)
    $productos_ids = $_POST['producto_id'];
    $cantidades = $_POST['cantidad'];
    $precios_costo = $_POST['precio_costo']; // Precio al que compramos

    // 1. Calcular el total de la compra
    $total_compra = 0;
    for ($i = 0; $i < count($productos_ids); $i++) {
        $total_compra += $cantidades[$i] * $precios_costo[$i];
    }

    // --- INICIO DE LA TRANSACCIÓN ---
    try {
        $pdo->beginTransaction();

        // --- Comando 1: INSERT en la tabla 'compras' ---
        $sql_compra = "INSERT INTO compras (id_proveedor, total) VALUES (?, ?)";
        $stmt_compra = $pdo->prepare($sql_compra);
        $stmt_compra->execute([$id_proveedor, $total_compra]);
        
        $id_nueva_compra = $pdo->lastInsertId();

        // Preparar las consultas para el bucle
        $sql_detalle = "INSERT INTO compras_detalle (id_compra, id_producto, cantidad, precio_costo_unitario) VALUES (?, ?, ?, ?)";
        $stmt_detalle = $pdo->prepare($sql_detalle);

        $sql_stock = "UPDATE productos SET stock = stock + ? WHERE id = ?"; // <-- ¡AQUÍ SUMAMOS!
        $stmt_stock = $pdo->prepare($sql_stock);

        // --- Comandos 2 y 3 (en bucle por cada producto) ---
        for ($i = 0; $i < count($productos_ids); $i++) {
            $id_producto = $productos_ids[$i];
            $cantidad = $cantidades[$i];
            $precio = $precios_costo[$i];

            // --- Comando 2: INSERT en 'compras_detalle' ---
            $stmt_detalle->execute([$id_nueva_compra, $id_producto, $cantidad, $precio]);

            // --- Comando 3: UPDATE en 'productos' (AUMENTAR stock) ---
            $stmt_stock->execute([$cantidad, $id_producto]);
        }
        
        // --- Comando 4: INSERT en 'movimientos_caja' (EGRESO) ---
        $sql_caja = "INSERT INTO movimientos_caja (id_usuario_registra, descripcion, monto, tipo) 
                     VALUES (?, ?, ?, 'egreso')";
        $stmt_caja = $pdo->prepare($sql_caja);
        $stmt_caja->execute([$id_usuario, 'Compra a proveedor ID: ' . $id_nueva_compra, $total_compra]);


        // --- FINAL DE LA TRANSACCIÓN ---
        $pdo->commit(); // Confirmar todos los cambios
        
        $mensaje = '¡Compra registrada con éxito! Stock actualizado. ID Compra: ' . $id_nueva_compra;

    } catch (Exception $e) {
        // Si algo falló, deshacer TODOS los cambios
        $pdo->rollBack();
        $mensaje = 'Error al registrar la compra: ' . $e->getMessage();
    }
}


// --- LÓGICA 1: CARGAR DATOS PARA MOSTRAR EL FORMULARIO ---
try {
    // Cargar proveedores activos
    $stmt_proveedores = $pdo->query("SELECT id, nombre FROM proveedores WHERE estado = 1 ORDER BY nombre");
    $proveedores = $stmt_proveedores->fetchAll();

    // Cargar TODOS los productos (incluso sin stock, porque queremos comprarles)
    $stmt_productos = $pdo->query("SELECT id, nombre, precio_venta, stock FROM productos WHERE estado = 1 ORDER BY nombre");
    $productos = $stmt_productos->fetchAll();

    // Convertir los productos a JSON para que JavaScript los pueda usar
    $productos_json = json_encode($productos);

} catch (Exception $e) {
    die("Error al cargar datos iniciales: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Nueva Compra</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background-color: #f9f9f9; }
        .container { max-width: 1000px; margin: auto; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .mensaje-exito { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; padding: 10px; border-radius: 5px; margin-bottom: 15px; }
        .mensaje-error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; padding: 10px; border-radius: 5px; margin-bottom: 15px; }
        .form-section { border: 1px solid #ddd; border-radius: 5px; padding: 15px; margin-bottom: 20px; }
        select, input[type="number"], button { padding: 8px; margin: 5px; border-radius: 4px; border: 1px solid #ccc; }
        button { background-color: #007bff; color: white; cursor: pointer; border: none; }
        button.btn-add { background-color: #28a745; }
        button.btn-danger { background-color: #dc3545; font-size: 12px; padding: 3px 8px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        #totalCompra { font-size: 1.5em; font-weight: bold; color: #333; text-align: right; }
    </style>
</head>
<body>

    <div class="container">
        <a href="index.php">← Volver al Menú Principal</a>
        <h1>Registrar Nueva Compra</h1>

        <?php if ($mensaje && str_contains($mensaje, 'Error')): ?>
            <div class="mensaje-error"><?php echo htmlspecialchars($mensaje); ?></div>
        <?php elseif ($mensaje): ?>
            <div class="mensaje-exito"><?php echo htmlspecialchars($mensaje); ?></div>
        <?php endif; ?>

        <form action="nueva_compra.php" method="POST" id="formCompra">
            
            <div class="form-section">
                <h2>Datos del Proveedor</h2>
                <label for="proveedor">Proveedor:</label>
                <select id="proveedor" name="proveedor" required>
                    <option value="">-- Seleccione un proveedor --</option>
                    <?php foreach ($proveedores as $prov): ?>
                        <option value="<?php echo $prov['id']; ?>">
                            <?php echo htmlspecialchars($prov['nombre']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <p>Usuario que registra: <strong><?php echo $_SESSION['nombre_usuario']; ?></strong></p>
            </div>

            <div class="form-section">
                <h2>Agregar Productos a la Compra</h2>
                <label for="productoSelect">Producto:</label>
                <select id="productoSelect">
                    </select>
                <br>
                <label for="cantidadInput">Cantidad:</label>
                <input type="number" id="cantidadInput" value="1" min="1" style="width: 80px;">
                
                <label for="precioCostoInput">Precio Costo ($ c/u):</label>
                <input type="number" id="precioCostoInput" value="0.00" min="0" step="0.01" style="width: 100px;">
                
                <button type="button" id="agregarProductoBtn" class="btn-add">Agregar</button>
                <span id="stockInfo" style="margin-left: 10px; color: #555;"></span>
            </div>

            <div class="form-section">
                <h2>Detalle de la Compra</h2>
                <table id="carritoTabla">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Cantidad</th>
                            <th>Precio Costo</th>
                            <th>Subtotal</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody id="carritoBody">
                        </tbody>
                </table>
                <h3 id="totalCompra">Total: $0.00</h3>
            </div>

            <div id="hiddenInputsContainer">
                </div>

            <button type="submit" id="confirmarCompraBtn">Confirmar Compra y Cargar Stock</button>
        </form>
    </div>

    <script>
        // Obtenemos los productos que PHP convirtió a JSON
        const productosDisponibles = <?php echo $productos_json; ?>;

        // --- Referencias a elementos del DOM ---
        const productoSelect = document.getElementById('productoSelect');
        const cantidadInput = document.getElementById('cantidadInput');
        const precioCostoInput = document.getElementById('precioCostoInput'); // <-- Nuevo Input
        const agregarProductoBtn = document.getElementById('agregarProductoBtn');
        const carritoBody = document.getElementById('carritoBody');
        const totalCompra = document.getElementById('totalCompra');
        const hiddenInputsContainer = document.getElementById('hiddenInputsContainer');
        const formCompra = document.getElementById('formCompra');
        const stockInfo = document.getElementById('stockInfo');

        // 1. Cargar productos en el <select>
        function cargarProductos() {
            productoSelect.innerHTML = '<option value="">-- Seleccione un producto --</option>';
            productosDisponibles.forEach(prod => {
                const option = document.createElement('option');
                option.value = prod.id;
                // Mostramos el stock actual para referencia
                option.textContent = `${prod.nombre} (Stock actual: ${prod.stock})`;
                option.dataset.stock = prod.stock;
                productoSelect.appendChild(option);
            });
        }

        // 2. Mostrar stock al seleccionar un producto
        productoSelect.addEventListener('change', () => {
            const selectedOption = productoSelect.options[productoSelect.selectedIndex];
            if (selectedOption.value) {
                stockInfo.textContent = `Stock actual: ${selectedOption.dataset.stock}`;
            } else {
                stockInfo.textContent = '';
            }
        });

        // 3. Botón "Agregar al Carrito" (Modificado)
        agregarProductoBtn.addEventListener('click', () => {
            const selectedOption = productoSelect.options[productoSelect.selectedIndex];
            if (!selectedOption.value) {
                alert('Por favor, seleccione un producto.');
                return;
            }

            const id = selectedOption.value;
            const producto = productosDisponibles.find(p => p.id == id);
            const cantidad = parseInt(cantidadInput.value);
            const precio_costo = parseFloat(precioCostoInput.value); // <-- Nuevo dato

            // Validaciones
            if (cantidad <= 0) {
                alert('La cantidad debe ser al menos 1.');
                return;
            }
            if (precio_costo <= 0) {
                alert('El precio de costo debe ser mayor a 0.');
                return;
            }
            if (document.querySelector(`#carritoBody tr[data-id="${id}"]`)) {
                alert('El producto ya está en el detalle. Puede quitarlo y volver a agregarlo.');
                return;
            }

            // Crear la fila en la tabla del carrito
            const subtotal = cantidad * precio_costo;
            const fila = document.createElement('tr');
            fila.dataset.id = producto.id; // Guardamos el ID para referencia
            fila.innerHTML = `
                <td>${producto.nombre}</td>
                <td>${cantidad}</td>
                <td>$${precio_costo.toFixed(2)}</td>
                <td>$${subtotal.toFixed(2)}</td>
                <td><button type="button" class="btn-danger btn-eliminar">Quitar</button></td>
            `;

            // Guardar datos para el POST
            fila.dataset.precio = precio_costo; // <-- Usamos el precio de costo
            fila.dataset.cantidad = cantidad;

            carritoBody.appendChild(fila);
            actualizarTodo();
        });

        // 4. Delegación de eventos para el botón "Quitar" (Sin cambios)
        carritoBody.addEventListener('click', (e) => {
            if (e.target.classList.contains('btn-eliminar')) {
                e.target.closest('tr').remove();
                actualizarTodo();
            }
        });

        // 5. Función central (Sin cambios)
        function actualizarTodo() {
            actualizarTotal();
            actualizarHiddenInputs();
        }

        // 6. Actualizar el texto del Total (Modificado)
        function actualizarTotal() {
            let total = 0;
            carritoBody.querySelectorAll('tr').forEach(fila => {
                const precio = parseFloat(fila.dataset.precio); // (precio de costo)
                const cantidad = parseInt(fila.dataset.cantidad);
                total += precio * cantidad;
            });
            totalCompra.textContent = `Total: $${total.toFixed(2)}`;
        }

        // 7. Actualizar los inputs ocultos (Modificado)
        function actualizarHiddenInputs() {
            hiddenInputsContainer.innerHTML = '';
            
            carritoBody.querySelectorAll('tr').forEach(fila => {
                const id = fila.dataset.id;
                const cantidad = fila.dataset.cantidad;
                const precio = fila.dataset.precio; // (precio de costo)

                hiddenInputsContainer.insertAdjacentHTML('beforeend', `
                    <input type="hidden" name="producto_id[]" value="${id}">
                    <input type="hidden" name="cantidad[]" value="${cantidad}">
                    <input type="hidden" name="precio_costo[]" value="${precio}">
                `);
            });
        }

        // 8. Validación final antes de enviar (Modificado)
        formCompra.addEventListener('submit', (e) => {
            if (carritoBody.children.length === 0) {
                alert('El detalle de compra está vacío. Agregue al menos un producto.');
                e.preventDefault(); // Detener el envío del formulario
            }
        });

        // --- Inicializar la página ---
        cargarProductos();
    </script>
</body>
</html>