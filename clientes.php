<?php
// clientes.php

// --- CORRECCIÓN DE SEGURIDAD ---
// Se agregó la verificación de sesión.
// Esto protege la página contra accesos no autorizados.
require 'verificar_sesion.php'; 
require 'conexion.php';

$mensaje = ''; // Variable para mostrar mensajes al usuario

// Lógica para manejar el formulario (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // --- ACCIÓN: AGREGAR NUEVO CLIENTE ---
    if (isset($_POST['accion']) && $_POST['accion'] == 'agregar') {
        try {
            $nombre = $_POST['nombre'];
            $email = $_POST['email'];
            $telefono = $_POST['telefono'];
            $categoria = $_POST['categoria'];
            $iva = $_POST['condicion_iva'];

            // Preparar la consulta SQL para evitar inyección SQL
            $sql = "INSERT INTO clientes (nombre, contacto_email, contacto_telefono, categoria_rubro, condicion_iva) 
                    VALUES (?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            
            // Ejecutar la consulta
            $stmt->execute([$nombre, $email, $telefono, $categoria, $iva]);
            
            $mensaje = 'Cliente agregado con éxito.';

        } catch (\PDOException $e) {
            $mensaje = 'Error al agregar cliente: ' . $e->getMessage();
        }
    }

    // --- ACCIÓN: DAR DE BAJA (DESACTIVAR) ---
    if (isset($_POST['accion']) && $_POST['accion'] == 'baja') {
        try {
            $id_cliente = $_POST['id_cliente'];

            // Usamos UPDATE, no DELETE, como pediste
            $sql = "UPDATE clientes SET estado = 0 WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$id_cliente]);

            $mensaje = 'Cliente dado de baja (inactivo).';

        } catch (\PDOException $e) {
            $mensaje = 'Error al dar de baja: ' . $e->getMessage();
        }
    }
}

// Lógica para OBTENER todos los clientes activos para la tabla
$clientes_activos = [];
try {
    // Requerimiento: "Total de clientes activos"
    $stmt = $pdo->query("SELECT * FROM clientes WHERE estado = 1 ORDER BY nombre ASC");
    $clientes_activos = $stmt->fetchAll();
} catch (\PDOException $e) {
    $mensaje = 'Error al cargar clientes: ' . $e->getMessage();
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Clientes</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background-color: #f4f4f4; }
        h1, h2 { color: #333; }
        .container { max-width: 1000px; margin: auto; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .form-container { margin-bottom: 20px; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
        .form-container input[type="text"],
        .form-container input[type="email"],
        .form-container select { width: 95%; padding: 8px; margin-bottom: 10px; border: 1px solid #ccc; border-radius: 4px; }
        .form-container button { background-color: #007bff; color: white; padding: 10px 15px; border: none; border-radius: 4px; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .mensaje { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; padding: 10px; border-radius: 5px; margin-bottom: 15px; }
        .btn-baja { background-color: #dc3545; color: white; padding: 5px 10px; border: none; border-radius: 4px; cursor: pointer; }
    </style>
</head>
<body>

    <div class="container">
        <a href="index.php">← Volver al Menú Principal</a>
        <h1>Gestión de Clientes</h1>
        
        <?php if ($mensaje): ?>
            <div class="mensaje"><?php echo htmlspecialchars($mensaje); ?></div>
        <?php endif; ?>

        <div class="form-container">
            <h2>Agregar Nuevo Cliente</h2>
            <form action="clientes.php" method="POST">
                <input type="hidden" name="accion" value="agregar">
                
                <label for="nombre">Nombre:</label>
                <input type="text" id="nombre" name="nombre" required>
                
                <label for="email">Email:</label>
                <input type="email" id="email" name="email">

                <label for="telefono">Teléfono:</label>
                <input type="text" id="telefono" name="telefono">

                <label for="categoria">Categoría/Rubro:</label>
                <input type="text" id="categoria" name="categoria">

                <label for="condicion_iva">Condición IVA:</label>
                <select id="condicion_iva" name="condicion_iva" required>
                    <option value="Consumidor Final">Consumidor Final</option>
                    <option value="Responsable Inscripto">Responsable Inscripto</option>
                    <option value="Monotributista">Monotributista</option>
                    <option value="Exento">Exento</option>
                </select>

                <button type="submit">Agregar Cliente</button>
            </form>
        </div>

        <h2>Clientes Activos (Total: <?php echo count($clientes_activos); ?>)</h2>
        
        <table>
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Email</th>
                    <th>Teléfono</th>
                    <th>Condición IVA</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($clientes_activos as $cliente): ?>
                <tr>
                    <td><?php echo htmlspecialchars($cliente['nombre']); ?></td>
                    <td><?php echo htmlspecialchars($cliente['contacto_email']); ?></td>
                    <td><?php echo htmlspecialchars($cliente['contacto_telefono']); ?></td>
                    <td><?php echo htmlspecialchars($cliente['condicion_iva']); ?></td>
                    <td>
                        <form action="clientes.php" method="POST" style="display:inline;">
                            <input type="hidden" name="accion" value="baja">
                            <input type="hidden" name="id_cliente" value="<?php echo $cliente['id']; ?>">
                            <button type="submit" class="btn-baja" onclick="return confirm('¿Está seguro de que desea dar de baja a este cliente?');">Dar de Baja</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    </div>

</body>
</html>