<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");
header("Access-Control-Allow-Methods: POST, OPTIONS");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'fpdf/fpdf.php';

$raw = file_get_contents("php://input");
$data = json_decode($raw, true);

if (!$data) {
    http_response_code(400);
    echo "No se recibieron datos.";
    exit();
}

function txt($str) {
    return iconv('UTF-8', 'ISO-8859-1//TRANSLIT', (string)$str);
}

// Datos de la factura (TECNONET)
$empresa_nombre = $data['empresa_nombre'] ?? 'TECNONET';
$empresa_razon  = $data['empresa_razon'] ?? 'TECNONET SOLUCIONES DIGITALES S.A.';
$empresa_dir    = $data['empresa_dir'] ?? 'Av. Daniel León Borja y Pichincha, Riobamba';
$empresa_tel    = $data['empresa_tel'] ?? '032964810';
$empresa_correo = $data['empresa_correo'] ?? 'facturacion@tecnonet.com.ec';
$empresa_contab = $data['empresa_contab'] ?? 'SI';

$ruc_emisor     = $data['ruc_emisor'] ?? '0691748291001';
$num_factura    = $data['num_factura'] ?? '001-002-000000148';
$fecha_emision  = $data['fecha_emision'] ?? date('d/m/Y');
$ambiente       = $data['ambiente'] ?? 'PRUEBAS';
$tipo_emision   = $data['tipo_emision'] ?? 'NORMAL';
$estado         = $data['estado'] ?? 'BORRADOR';

// Datos del cliente
$cliente_nombre = $data['cliente_nombre'] ?? 'Carlos Mendoza';
$cliente_id     = $data['cliente_id'] ?? '0604182935';
$cliente_dir    = $data['cliente_dir'] ?? 'Riobamba';
$cliente_tel    = $data['cliente_tel'] ?? '0987654321';
$cliente_correo = $data['cliente_correo'] ?? 'cmendoza@correo.com';

// Detalle de productos
$items = isset($data['items']) && is_array($data['items']) ? $data['items'] : [];

// Totales y forma de pago
$sub_iva_13     = isset($data['sub_iva_13']) ? floatval($data['sub_iva_13']) : 0.00;
$sub_iva_0      = isset($data['sub_iva_0']) ? floatval($data['sub_iva_0']) : 0.00;
$sub_sin_imp    = isset($data['sub_sin_imp']) ? floatval($data['sub_sin_imp']) : 0.00;
$descuento_tot  = isset($data['descuento_tot']) ? floatval($data['descuento_tot']) : 0.00;
$iva_13         = isset($data['iva_13']) ? floatval($data['iva_13']) : 0.00;
$propina        = isset($data['propina']) ? floatval($data['propina']) : 0.00;
$valor_total    = isset($data['valor_total']) ? floatval($data['valor_total']) : 0.00;

$forma_pago     = $data['forma_pago'] ?? 'Tarjeta de credito';
$valor_pago     = isset($data['valor_pago']) ? floatval($data['valor_pago']) : $valor_total;
$plazo_pago     = $data['plazo_pago'] ?? '0 dias';

class FacturaPDF extends FPDF {
    function __construct() {
        parent::__construct('P', 'mm', 'A4');
        $this->SetMargins(10, 10, 10);
        $this->SetAutoPageBreak(true, 10);
    }
}

$pdf = new FacturaPDF();
$pdf->AddPage();

// --- BLOQUE SUPERIOR: EMPRESA (IZQUIERDA) Y FACTURA (DERECHA) ---
$topY = 10;
$boxH = 44;

// Recuadro izquierdo (Empresa)
$pdf->SetDrawColor(200, 205, 212);
$pdf->SetLineWidth(0.3);
$pdf->Rect(10, $topY, 100, $boxH);

$pdf->SetXY(14, $topY + 4);
$pdf->SetFont('Arial', 'B', 13);
$pdf->SetTextColor(25, 32, 44);
$pdf->Cell(92, 6, txt($empresa_nombre), 0, 1);

$pdf->SetX(14);
$pdf->SetFont('Arial', 'B', 8.5);
$pdf->Cell(92, 5, txt($empresa_razon), 0, 1);

$pdf->SetFont('Arial', '', 8);
$pdf->SetTextColor(75, 85, 99);
$pdf->SetX(14);
$pdf->Cell(92, 4.5, txt("Dirección: " . $empresa_dir), 0, 1);
$pdf->SetX(14);
$pdf->Cell(92, 4.5, txt("Teléfono: " . $empresa_tel), 0, 1);
$pdf->SetX(14);
$pdf->Cell(92, 4.5, txt("Correo: " . $empresa_correo), 0, 1);
$pdf->SetX(14);
$pdf->Cell(92, 4.5, txt("Obligado a llevar contabilidad: " . $empresa_contab), 0, 1);

// Recuadro derecho (FACTURA)
$pdf->Rect(110, $topY, 90, $boxH);

$pdf->SetXY(114, $topY + 4);
$pdf->SetFont('Arial', 'B', 12);
$pdf->SetTextColor(25, 32, 44);
$pdf->Cell(82, 6, txt("FACTURA"), 0, 1);

$metaRows = [
    ["RUC:", $ruc_emisor],
    ["No.:", $num_factura],
    ["Emisión:", $fecha_emision],
    ["Ambiente:", $ambiente],
    ["Tipo emisión:", $tipo_emision],
    ["Estado:", $estado],
];

$curY = $topY + 11.5;
foreach ($metaRows as $mr) {
    $pdf->SetXY(114, $curY);
    $pdf->SetFont('Arial', 'B', 7.8);
    $pdf->SetTextColor(55, 65, 81);
    $pdf->Cell(28, 4.5, txt($mr[0]), 0, 0);

    $pdf->SetFont('Arial', '', 7.8);
    $pdf->SetTextColor(31, 41, 55);
    $pdf->Cell(54, 4.5, txt($mr[1]), 0, 1);
    $curY += 5;
}

// --- DATOS DEL CLIENTE ---
$pdf->SetXY(10, $topY + $boxH + 5);
$pdf->SetFont('Arial', 'B', 9.5);
$pdf->SetTextColor(31, 41, 55);
$pdf->Cell(190, 6, txt("Datos del cliente"), 0, 1);

$rowH = 6.2;
$pdf->SetFont('Arial', 'B', 8);
$pdf->Cell(24, $rowH, txt("Cliente:"), 1, 0, 'L');
$pdf->SetFont('Arial', '', 8);
$pdf->Cell(71, $rowH, txt($cliente_nombre), 1, 0, 'L');
$pdf->SetFont('Arial', 'B', 8);
$pdf->Cell(32, $rowH, txt("Identificación:"), 1, 0, 'L');
$pdf->SetFont('Arial', '', 8);
$pdf->Cell(63, $rowH, txt($cliente_id), 1, 1, 'L');

$pdf->SetFont('Arial', 'B', 8);
$pdf->Cell(24, $rowH, txt("Dirección:"), 1, 0, 'L');
$pdf->SetFont('Arial', '', 8);
$pdf->Cell(71, $rowH, txt($cliente_dir), 1, 0, 'L');
$pdf->SetFont('Arial', 'B', 8);
$pdf->Cell(32, $rowH, txt("Teléfono:"), 1, 0, 'L');
$pdf->SetFont('Arial', '', 8);
$pdf->Cell(63, $rowH, txt($cliente_tel), 1, 1, 'L');

$pdf->SetFont('Arial', 'B', 8);
$pdf->Cell(24, $rowH, txt("Correo:"), 1, 0, 'L');
$pdf->SetFont('Arial', '', 8);
$pdf->Cell(166, $rowH, txt($cliente_correo), 1, 1, 'L');

// --- DETALLE DE FACTURA ---
$pdf->Ln(3.5);
$pdf->SetFont('Arial', 'B', 9.5);
$pdf->SetTextColor(31, 41, 55);
$pdf->Cell(190, 6, txt("Detalle de factura"), 0, 1);

$pdf->SetFillColor(38, 50, 68);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('Arial', 'B', 8);
$pdf->Cell(20, 6.5, txt("Código"), 1, 0, 'C', true);
$pdf->Cell(78, 6.5, txt("Descripción"), 1, 0, 'C', true);
$pdf->Cell(17, 6.5, txt("Cant."), 1, 0, 'C', true);
$pdf->Cell(25, 6.5, txt("P. unitario"), 1, 0, 'C', true);
$pdf->Cell(25, 6.5, txt("Descuento"), 1, 0, 'C', true);
$pdf->Cell(25, 6.5, txt("Subtotal"), 1, 1, 'C', true);

$pdf->SetTextColor(31, 41, 55);
$pdf->SetFont('Arial', '', 8);
foreach ($items as $it) {
    $cod  = $it['codigo'] ?? '';
    $desc = $it['descripcion'] ?? '';
    $cant = isset($it['cantidad']) ? floatval($it['cantidad']) : 0;
    $pu   = isset($it['precio_unitario']) ? floatval($it['precio_unitario']) : 0;
    $desc_val = isset($it['descuento']) ? floatval($it['descuento']) : 0;
    $sub_val  = max(0, ($cant * $pu) - $desc_val);

    $cant_str = (floor($cant) == $cant) ? (string)intval($cant) : number_format($cant, 2);

    $pdf->Cell(20, 6.2, txt($cod), 1, 0, 'L');
    $pdf->Cell(78, 6.2, txt($desc), 1, 0, 'L');
    $pdf->Cell(17, 6.2, txt($cant_str), 1, 0, 'C');
    $pdf->Cell(25, 6.2, txt("$" . number_format($pu, 2)), 1, 0, 'R');
    $pdf->Cell(25, 6.2, txt("$" . number_format($desc_val, 2)), 1, 0, 'R');
    $pdf->Cell(25, 6.2, txt("$" . number_format($sub_val, 2)), 1, 1, 'R');
}

// --- RESUMEN DE TOTALES (DERECHA) ---
$pdf->Ln(3.5);
$totX = 104;
$totLabelW = 66;
$totValW = 30;
$totRowH = 6;

$totRows = [
    ["Subtotal IVA 13%", $sub_iva_13, false],
    ["Subtotal IVA 0%", $sub_iva_0, false],
    ["Subtotal sin impuestos", $sub_sin_imp, false],
    ["Descuento", $descuento_tot, false],
    ["IVA 13%", $iva_13, false],
    ["Propina", $propina, false],
    ["VALOR TOTAL", $valor_total, true],
];

foreach ($totRows as $tr) {
    $pdf->SetX($totX);
    if ($tr[2]) {
        $pdf->SetFillColor(38, 50, 68);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Arial', 'B', 8.5);
        $pdf->Cell($totLabelW, 6.8, txt($tr[0]), 1, 0, 'L', true);
        $pdf->Cell($totValW, 6.8, txt("$" . number_format($tr[1], 2)), 1, 1, 'R', true);
    } else {
        $pdf->SetFillColor(255, 255, 255);
        $pdf->SetTextColor(31, 41, 55);
        $pdf->SetFont('Arial', '', 8);
        $pdf->Cell($totLabelW, $totRowH, txt($tr[0]), 1, 0, 'L');
        $pdf->Cell($totValW, $totRowH, txt("$" . number_format($tr[1], 2)), 1, 1, 'R');
    }
}

// --- FORMA DE PAGO ---
$pdf->Ln(4);
$pdf->SetFont('Arial', 'B', 9.5);
$pdf->SetTextColor(31, 41, 55);
$pdf->Cell(190, 6, txt("Forma de pago"), 0, 1);

$pdf->SetFillColor(38, 50, 68);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('Arial', 'B', 8);
$pdf->Cell(110, 6.5, txt("Forma de pago"), 1, 0, 'C', true);
$pdf->Cell(45, 6.5, txt("Valor"), 1, 0, 'C', true);
$pdf->Cell(35, 6.5, txt("Plazo"), 1, 1, 'C', true);

$pdf->SetTextColor(31, 41, 55);
$pdf->SetFont('Arial', '', 8);
$pdf->Cell(110, 6.5, txt($forma_pago), 1, 0, 'L');
$pdf->Cell(45, 6.5, txt("$" . number_format($valor_pago, 2)), 1, 0, 'R');
$pdf->Cell(35, 6.5, txt($plazo_pago), 1, 1, 'C');

$nombreArchivo = "Factura_TECNONET_" . preg_replace('/[^A-Za-z0-9_-]/', '_', $num_factura) . ".pdf";
$pdf->Output('D', $nombreArchivo);
?>
