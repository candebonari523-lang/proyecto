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
    // La variable 'productosDisponibles' la lee desde el <script> del HTML
    productosDisponibles.forEach(prod => {
        if (prod.stock > 0) { 
            const option = document.createElement('option');
            option.value = prod.id;
            option.textContent = `${prod.nombre} ($${prod.precio_venta}) - Stock: ${prod.stock}`;
            option.dataset.stock = prod.stock;
            productoSelect.appendChild(option);
        }
    });
}

// 2. Mostrar stock al seleccionar un producto
productoSelect.addEventListener('change', () => {
    const selectedOption = productoSelect.options[productoSelect.selectedIndex];
    if (selectedOption.value) {
        const stock = selectedOption.dataset.stock;
        stockInfo.textContent = `Stock disponible: ${stock}`;
        cantidadInput.max = stock;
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
    const producto = productosDisponibles.find(p => p.id == id);
    const cantidad = parseInt(cantidadInput.value);

    // Validaciones
    if (cantidad <= 0) {
        alert('La cantidad debe ser al menos 1.');
        return;
    }
    if (cantidad > producto.stock) {
        alert(`No puede agregar ${cantidad} unidades. Stock disponible: ${producto.stock}`);
        return;
    }
    
    if (document.querySelector(`#carritoBody tr[data-id="${id}"]`)) {
        alert('El producto ya está en el carrito. Puede quitarlo y volver a agregarlo con la nueva cantidad.');
        return;
    }

    // Crear la fila en la tabla del carrito
    const subtotal = cantidad * producto.precio_venta;
    const fila = document.createElement('tr');
    fila.dataset.id = producto.id;
    fila.innerHTML = `
        <td>${producto.nombre}</td>
        <td>${cantidad}</td>
        <td>$${producto.precio_venta}</td>
        <td>$${subtotal.toFixed(2)}</td>
        <td><button type="button" class="btn-danger btn-eliminar">Quitar</button></td>
    `;

    fila.dataset.precio = producto.precio_venta;
    fila.dataset.cantidad = cantidad;

    carritoBody.appendChild(fila);

    actualizarTodo();
});

// 4. Delegación de eventos para el botón "Quitar"
carritoBody.addEventListener('click', (e) => {
    if (e.target.classList.contains('btn-eliminar')) {
        e.target.closest('tr').remove();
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
    hiddenInputsContainer.innerHTML = '';
    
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
        e.preventDefault();
    }
});

// --- Inicializar la página ---
// Finalmente, llamamos a la función para que cargue los productos
cargarProductos();

// --- AQUÍ ESTABA EL ERROR ---
// Se eliminó una llave '}' extra que sobraba al final.