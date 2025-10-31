<?php
// index.php (Corregido)

// --- CORRECCIÓN DE SEGURIDAD ---
// Se agregó la verificación de sesión.
// El menú principal no debe ser accesible sin login.
require 'verificar_sesion.php';
include 'conexion.php'; // Esto nos da la variable $pdo

$error_db = '';
$total_productos = 0;
$total_clientes = 0;

// Lógica para contar productos y clientes usando PDO
try {
    // fetchColumn() es perfecto para obtener un solo valor (como un COUNT)
    $total_productos = $pdo->query("SELECT COUNT(*) FROM productos")->fetchColumn();
    $total_clientes = $pdo->query("SELECT COUNT(*) FROM clientes WHERE estado = 1")->fetchColumn();

} catch (\PDOException $e) {
    // Si hay un error (ej. las tablas no existen), lo mostramos
    $error_db = "Error al conectar o consultar la base de datos: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Sistema de Gestión Comercial</title>
  <style>
    body { font-family: Arial, sans-serif; margin: 20px; background-color: #f4f4f4; }
    .container { max-width: 800px; margin: auto; background: #fff; padding: 20px 40px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
    h1 { color: #333; text-align: center; }
    .menu { display: flex; justify-content: center; gap: 20px; margin: 30px 0; }
    .menu a { 
        background-color: #007bff; 
        color: white; 
        padding: 12px 20px; 
        text-decoration: none; 
        border-radius: 5px; 
        font-weight: bold;
        font-size: 1.1em;
        transition: transform 0.2s;
    }
    .menu a:hover { transform: scale(1.05); }
    .menu a.gestion { background-color: #28a745; }
    .stats { display: flex; justify-content: space-around; margin-top: 40px; padding-top: 20px; border-top: 1px solid #eee; }
    .stat-box { background-color: #f9f9f9; border: 1px solid #ddd; padding: 20px; border-radius: 8px; text-align: center; width: 200px; }
    .stat-box h2 { margin: 0; font-size: 2.5em; color: #0056b3; }
    .stat-box p { margin: 5px 0 0 0; color: #555; font-size: 1.1em; }
    .error { color: #dc3545; background-color: #f8d7da; border: 1px solid #f5c6cb; padding: 10px; border-radius: 5px; }
  </style>
</head>
<body>
  <div class="container">
    <h1>Sistema de Gestión Comercial</h1>
    
    <?php if ($error_db): ?>
        <div class="error"><?php echo $error_db; ?></div>
    <?php else: ?>
        <div class="menu">
          <a href="clientes.php" class="gestion">Gestionar Clientes</a>
          
          <a href="nueva_venta.php">Registrar Nueva Venta</a>
        </div>

        <div class="stats">
          <div class="stat-box">
            <h2><?php echo $total_clientes; ?></h2>
            <p>Clientes Activos</p>
          </div>
          <div class="stat-box">
            <h2><?php echo $total_productos; ?></h2>
            <p>Productos Registrados</p>
          </div>
        </div> 

        <?php endif; ?>

  </div>
</body>
</html>