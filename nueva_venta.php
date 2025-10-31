<?php
// nueva_venta.php
require 'verificar_sesion.php'; // 1. Seguridad (REEMPLAZA la simulación)
require 'conexion.php';         // 2. Conexión BD

$mensaje = ''; // Para mostrar éxito o error

// --- LÓGICA 2: PROCESAR LA VENTA (CUANDO SE ENVÍA EL FORMULARIO) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Datos del formulario
    $id_cliente = $_POST['cliente'];
    $id_vendedor = $_SESSION['id_usuario']; // Viene de la sesión
    
    // Datos del carrito (vienen como arrays)
    $productos_ids = $_POST['producto_id'];
    $cantidades = $_POST['cantidad'];
    $precios_unitarios = $_POST['precio_unitario'];

    // 1. Calcular el total de la venta
    $total_venta = 0;
    for ($i = 0; $i < count($productos_ids); $i++) {
        $total_venta += $cantidades[$i] * $precios_unitarios[$i];
    }

    // --- INICIO DE LA TRANSACCIÓN ---
    // Esto asegura que los 3 comandos se ejecuten juntos, o ninguno se ejecuta
    try {
        $pdo->beginTransaction();

        // --- Comando 1: INSERT en la tabla 'ventas' ---
        $sql_venta = "INSERT INTO ventas (id_cliente, id_vendedor, total) VALUES (?, ?, ?)";
        $stmt_venta = $pdo->prepare($sql_venta);
        $stmt_venta->execute([$id_cliente, $id_vendedor, $total_venta]);
        
        // Obtener el ID de la venta que acabamos de crear
        $id_nueva_venta = $pdo->lastInsertId();

        // Preparar las consultas para el bucle
        $sql_detalle = "INSERT INTO ventas_detalle (id_venta, id_producto, cantidad, precio_unitario) VALUES (?, ?, ?, ?)";
        $stmt_detalle = $pdo->prepare($sql_detalle);

        $sql_stock = "UPDATE productos SET stock = stock - ? WHERE id = ?";
        $stmt_stock = $pdo->prepare($sql_stock);
        
        // (NUEVO) Preparar consulta para verificar stock
        $sql_check_stock = $pdo->prepare("SELECT nombre, stock FROM productos WHERE id = ?");

        // --- Comandos 2 y 3 (en bucle por cada producto) ---
        for ($i = 0; $i < count($productos_ids); $i++) {
            $id_producto = $productos_ids[$i];
            $cantidad = $cantidades[$i];
            $precio = $precios_unitarios[$i];

            // --- (NUEVO) VERIFICACIÓN DE STOCK EN SERVIDOR ---
            $sql_check_stock->execute([$id_producto]);
            $producto_db = $sql_check_stock->fetch();
            
            if (!$producto_db || $producto_db['stock'] < $cantidad) {
                // Si no hay stock, forzamos un error para detener la transacción
                throw new Exception("Stock insuficiente para el producto: '" . ($producto_db['nombre'] ?? 'ID '.$id_producto) . "'. Stock disponible: " . ($producto_db['stock'] ?? 0));
            }
            // --- Fin de la verificación ---


            // --- Comando 2: INSERT en 'ventas_detalle' ---
            $stmt_detalle->execute([$id_nueva_venta, $id_producto, $cantidad, $precio]);

            // --- Comando 3: UPDATE en 'productos' (reducir stock) ---
            $stmt_stock->execute([$cantidad, $id_producto]);
        }

        // --- FINAL DE LA TRANSACCIÓN ---
        $pdo->commit(); // Confirmar todos los cambios
        
        $mensaje = '¡Venta registrada con éxito! ID de Venta: ' . $id_nueva_venta;

    } catch (Exception $e) {
        // Si algo falló, deshacer TODOS los cambios
        $pdo->rollBack();
        $mensaje = 'Error al registrar la venta: ' . $e->getMessage();
    }
}


// --- LÓGICA 1: CARGAR DATOS PARA MOSTRAR EL FORMULARIO ---
try {
    // Cargar clientes activos
    $stmt_clientes = $pdo->query("SELECT id, nombre FROM clientes WHERE estado = 1 ORDER BY nombre");
    $clientes = $stmt_clientes->fetchAll();

    // Cargar productos con stock y activos
    $stmt_productos = $pdo->query("SELECT id, nombre, precio_venta, stock FROM productos WHERE stock > 0 AND estado = 1 ORDER BY nombre");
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
    <title>Nueva Venta</title>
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
        #totalVenta { font-size: 1.5em; font-weight: bold; color: #333; text-align: right; }
    </style>
</head>
<body>

    <div class="container">
        <a href="index.php">← Volver al Menú Principal</a>
        <h1>Registrar Nueva Venta</h1>

        <?php if ($mensaje && str_contains($mensaje, 'Error')): ?>
            <div class="mensaje-error"><?php echo htmlspecialchars($mensaje); ?></div>
        <?php elseif ($mensaje): ?>
            <div class="mensaje-exito"><?php echo htmlspecialchars($mensaje); ?></div>
        <?php endif; ?>

        <form action="nueva_venta.php" method="POST" id="formVenta">
            
            <div class="form-section">
                <h2>Datos del Cliente</h2>
                <label for="cliente">Cliente:</label>
                <select id="cliente" name="cliente" required>
                    <option value="">-- Seleccione un cliente --</option>
                    <?php foreach ($clientes as $cliente): ?>
                        <option value="<?php echo $cliente['id']; ?>">
                            <?php echo htmlspecialchars($cliente['nombre']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <p>Vendedor: <strong><?php echo $_SESSION['nombre_usuario']; ?></strong></p>
            </div>

            <div class="form-section">
                <h2>Agregar Productos</h2>
                <label for="productoSelect">Producto:</label>
                <select id="productoSelect">
                    </select>
                <label for="cantidadInput">Cantidad:</label>
                <input type="number" id="cantidadInput" value="1" min="1" style="width: 60px;">
                <button type="button" id="agregarProductoBtn" class="btn-add">Agregar al Carrito</button>
                <span id="stockInfo" style="margin-left: 10px; color: #555;"></span>
            </div>

            <div class="form-section">
                <h2>Carrito de Venta</h2>
                <table id="carritoTabla">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Cantidad</th>
                            <th>Precio Unit.</th>
                            <th>Subtotal</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody id="carritoBody">
                        </tbody>
                </table>
                <h3 id="totalVenta">Total: $0.00</h3>
            </div>

            <div id="hiddenInputsContainer">
                </div>

            <button type="submit" id="confirmarVentaBtn">Confirmar Venta</button>
        </form>
    </div>

    <script>
        // Obtenemos los productos que PHP convirtió a JSON
        const productosDisponibles = <?php echo $productos_json; ?>;

        // --- Referencias a elementos del DOM ---
        const productoSelect = document.getElementById('productoSelect');
        const cantidadInput = document.getElementById('cantidadInput');
        const agregarProductoBtn = document.getElementById('agregarProductoBtn');
        const carritoBody = document.getElementById('carritoBody');
        const totalVenta = document.getElementById('totalVenta');
        const hiddenInputsContainer = document.getElementById('hiddenInputsContainer');
        const formVenta = document.getElementById('formVenta');
        const stockInfo = document.getElementById('stockInfo');

        // --- Lógica de la página ---

        // 1. Cargar productos en el <select>
        function cargarProductos() {
            productoSelect.innerHTML = '<option value="">-- Seleccione un producto --</option>';
            productosDisponibles.forEach(prod => {
                // JS ya solo recibe productos con stock > 0 y estado = 1
                const option = document.createElement('option');
                option.value = prod.id;
                option.textContent = `${prod.nombre} ($${prod.precio_venta}) - Stock: ${prod.stock}`;
                option.dataset.stock = prod.stock;
                option.dataset.precio = prod.precio_venta; // Guardamos el precio
                productoSelect.appendChild(option);
            });
        }

        // 2. Mostrar stock al seleccionar un producto
        productoSelect.addEventListener('change', () => {
            const selectedOption = productoSelect.options[productoSelect.selectedIndex];
            if (selectedOption.value) {
                const stock = selectedOption.dataset.stock;
                stockInfo.textContent = `Stock disponible: ${stock}`;
                cantidadInput.max = stock; // No permitir vender más que el stock
            } else {
                stockInfo.textContent = '';
                cantidadInput.max = null;
            }
        });

        // 3. Botón "Agregar al Carrito"
        agregarProductoBtn.addEventListener('click', () => {
            const selectedOption = productoSelect.options[productoSelect.selectedIndex];
            if (!selectedOption.value) {
                alert('Por favor, seleccione un producto.');
                return;
            }

            const id = selectedOption.value;
            const productoNombre = selectedOption.textContent.split(' (')[0]; // Nombre limpio
            const precio_venta = parseFloat(selectedOption.dataset.precio);
            const stock_disponible = parseInt(selectedOption.dataset.stock);
            const cantidad = parseInt(cantidadInput.value);

            // Validaciones
            if (cantidad <= 0) {
                alert('La cantidad debe ser al menos 1.');
                return;
            }
            if (cantidad > stock_disponible) {
                alert(`No puede agregar ${cantidad} unidades. Stock disponible: ${stock_disponible}`);
                return;
            }
            
            // Validar si ya está en el carrito
            const filaExistente = document.querySelector(`#carritoBody tr[data-id="${id}"]`);
            if (filaExistente) {
                // Si ya existe, actualizamos la cantidad
                let cantidadActual = parseInt(filaExistente.dataset.cantidad);
                let nuevaCantidad = cantidadActual + cantidad;

                if (nuevaCantidad > stock_disponible) {
                    alert(`No puede agregar más. Ya tiene ${cantidadActual} en el carrito y solo hay ${stock_disponible} en stock.`);
                    return;
                }
                
                // Actualizar datos de la fila
                filaExistente.dataset.cantidad = nuevaCantidad;
                let subtotal = nuevaCantidad * precio_venta;
                filaExistente.cells[1].textContent = nuevaCantidad; // Columna Cantidad
                filaExistente.cells[3].textContent = `$${subtotal.toFixed(2)}`; // Columna Subtotal
                
            } else {
                // Si es nuevo, crear la fila
                const subtotal = cantidad * precio_venta;
                const fila = document.createElement('tr');
                fila.dataset.id = id; // Guardamos el ID para referencia
                fila.innerHTML = `
                    <td>${productoNombre}</td>
                    <td>${cantidad}</td>
                    <td>$${precio_venta.toFixed(2)}</td>
                    <td>$${subtotal.toFixed(2)}</td>
                    <td><button type="button" class="btn-danger btn-eliminar">Quitar</button></td>
                `;

                // Guardar datos para el POST
                fila.dataset.precio = precio_venta;
                fila.dataset.cantidad = cantidad;

                carritoBody.appendChild(fila);
            }

            actualizarTodo();
            // Resetear inputs
            productoSelect.selectedIndex = 0;
            cantidadInput.value = 1;
            stockInfo.textContent = '';
        });

        // 4. Delegación de eventos para el botón "Quitar"
        carritoBody.addEventListener('click', (e) => {
            if (e.target.classList.contains('btn-eliminar')) {
                e.target.closest('tr').remove(); // Elimina la fila
                actualizarTodo();
            }
        });

        // 5. Función central para actualizar Total e Inputs ocultos
        function actualizarTodo() {
            actualizarTotal();
            actualizarHiddenInputs();
        }

        // 6. Actualizar el texto del Total
        function actualizarTotal() {
            let total = 0;
            carritoBody.querySelectorAll('tr').forEach(fila => {
                const precio = parseFloat(fila.dataset.precio);
                const cantidad = parseInt(fila.dataset.cantidad);
                total += precio * cantidad;
            });
            totalVenta.textContent = `Total: $${total.toFixed(2)}`;
        }

        // 7. (LA PARTE CLAVE) Actualizar los inputs ocultos que se enviarán a PHP
        function actualizarHiddenInputs() {
            hiddenInputsContainer.innerHTML = ''; // Limpiar
            
            carritoBody.querySelectorAll('tr').forEach(fila => {
                const id = fila.dataset.id;
                const cantidad = fila.dataset.cantidad;
                const precio = fila.dataset.precio;

                hiddenInputsContainer.insertAdjacentHTML('beforeend', `
                    <input type="hidden" name="producto_id[]" value="${id}">
                    <input type="hidden" name="cantidad[]" value="${cantidad}">
                    <input type="hidden" name="precio_unitario[]" value="${precio}">
                `);
            });
        }

        // 8. Validación final antes de enviar
        formVenta.addEventListener('submit', (e) => {
            if (carritoBody.children.length === 0) {
                alert('El carrito está vacío. Agregue al menos un producto.');
                e.preventDefault(); // Detener el envío del formulario
            }
        });

        // --- Inicializar la página ---
        cargarProductos();

    </script>
</body>
</html>