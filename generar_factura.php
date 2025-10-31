<?php
// generar_factura.php

// --- CORRECCIÓN DE SEGURIDAD ---
// Se agregó la verificación de sesión.
// Esto impide que alguien vea facturas adivinando la URL.
require 'verificar_sesion.php';
require 'conexion.php'; // 1. Conexión a la BD
require 'fpdf/fpdf.php'; // 2. Incluir la biblioteca FPDF

// 3. Validar el ID de la venta
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Error: ID de venta no válido.");
}
$id_venta = $_GET['id'];

// --- 4. OBTENER DATOS DE LA BASE DE DATOS ---
try {
    
    // Consulta 1: Datos de la Venta, Cliente y Vendedor
    $sql_venta = "
        SELECT 
            v.id, v.fecha, v.total,
            c.nombre AS cliente_nombre, c.contacto_email, c.condicion_iva,
            u.nombre_completo AS vendedor_nombre
        FROM ventas v
        JOIN clientes c ON v.id_cliente = c.id
        JOIN usuarios u ON v.id_vendedor = u.id
        WHERE v.id = ?
    ";
    $stmt_venta = $pdo->prepare($sql_venta);
    $stmt_venta->execute([$id_venta]);
    $venta = $stmt_venta->fetch(PDO::FETCH_ASSOC);

    if (!$venta) {
        die("Error: Venta no encontrada.");
    }

    // Consulta 2: Productos/Detalle de la venta
    $sql_detalle = "
        SELECT 
            d.cantidad, d.precio_unitario,
            p.nombre AS producto_nombre
        FROM ventas_detalle d
        JOIN productos p ON d.id_producto = p.id
        WHERE d.id_venta = ?
    ";
    $stmt_detalle = $pdo->prepare($sql_detalle);
    $stmt_detalle->execute([$id_venta]);
    $detalles = $stmt_detalle->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    die("Error al consultar la base de datos: " . $e->getMessage());
}

// ... (El resto del código FPDF está perfecto y no necesita cambios) ...
// --- 5. CREACIÓN DEL PDF CON FPDF ---

class PDF extends FPDF
{
    function Header()
    {
        $this->SetFont('Arial', 'B', 15);
        $this->Cell(80);
        $this->Cell(30, 10, 'FACTURA', 1, 0, 'C');
        $this->Ln(20);
    }
    function Footer()
    {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 10, 'Pagina ' . $this->PageNo() . '/{nb}', 0, 0, 'C');
    }
}

$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetFont('Arial', '', 12);

// --- 6. DIBUJAR LOS DATOS EN EL PDF ---

$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(100, 7, 'Nombre de tu Empresa S.A.', 0, 1, 'L');
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(100, 5, 'CUIT: 30-12345678-9', 0, 1, 'L');
$pdf->Cell(100, 5, 'Direccion: Calle Falsa 123, Ciudad', 0, 1, 'L');
$pdf->Cell(100, 5, 'Email: contacto@tuempresa.com', 0, 1, 'L');

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(130);
$pdf->Cell(60, 7, 'Factura Nro: ' . str_pad($venta['id'], 6, "0", STR_PAD_LEFT), 1, 1, 'C');
$pdf->Cell(130);
$pdf->Cell(60, 7, 'Fecha: ' . date('d/m/Y H:i', strtotime($venta['fecha'])), 1, 1, 'C');
$pdf->Ln(10);

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, 7, 'Datos del Cliente:', 0, 1, 'L');
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 5, 'Nombre: ' . utf8_decode($venta['cliente_nombre']), 0, 1, 'L');
$pdf->Cell(0, 5, 'Condicion IVA: ' . $venta['condicion_iva'], 0, 1, 'L');
$pdf->Cell(0, 5, 'Email: ' . $venta['contacto_email'], 0, 1, 'L');
$pdf->Ln(5);

$pdf->SetFont('Arial', 'B', 11);
$pdf->SetFillColor(230, 230, 230);
$pdf->Cell(80, 7, 'Producto', 1, 0, 'C', true);
$pdf->Cell(30, 7, 'Cantidad', 1, 0, 'C', true);
$pdf->Cell(40, 7, 'Precio Unit.', 1, 0, 'C', true);
$pdf->Cell(40, 7, 'Subtotal', 1, 1, 'C', true);

$pdf->SetFont('Arial', '', 10);
foreach ($detalles as $detalle) {
    $subtotal = $detalle['cantidad'] * $detalle['precio_unitario'];
    $pdf->Cell(80, 7, utf8_decode($detalle['producto_nombre']), 1, 0, 'L');
    $pdf->Cell(30, 7, $detalle['cantidad'], 1, 0, 'C');
    $pdf->Cell(40, 7, '$' . number_format($detalle['precio_unitario'], 2, ',', '.'), 1, 0, 'R');
    $pdf->Cell(40, 7, '$' . number_format($subtotal, 2, ',', '.'), 1, 1, 'R');
}

$pdf->Ln(5);
$pdf->SetFont('Arial', 'B', 14);
$pdf->Cell(130);
$pdf->SetFillColor(210, 210, 210);
$pdf->Cell(60, 10, 'TOTAL: $' . number_format($venta['total'], 2, ',', '.'), 1, 1, 'C', true);

$pdf->Ln(10);
$pdf->SetFont('Arial', 'I', 10);
$pdf->Cell(0, 5, 'Vendido por: ' . utf8_decode($venta['vendedor_nombre']), 0, 1, 'L');

// --- 7. SALIDA DEL PDF ---
$pdf->Output('I', 'Factura_Nro_' . $venta['id'] . '.pdf');

?>