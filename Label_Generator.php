<?php
error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors', 1);

require('fpdf.php');
require('phpqrcode/qrlib.php');

// Leer links
$links = [];
$file = fopen("links.txt", "r");
while (($line = fgets($file)) !== false) {
    $line = trim($line);
    if (!empty($line)) {
        $links[] = $line;
    }
}
fclose($file);

// Completar links faltantes
$pattern = '';
$lastNum = 0;
if (!empty($links) && preg_match('/(.+r83b062bec2f64ad3822a8aacc8ce441a=)(\d+)$/', end($links), $matches)) {
    $pattern = $matches[1];
    $lastNum = (int)$matches[2];
    for ($i = $lastNum + 1; $i <= 146; $i++) {
        if ($i == 7) continue; // omitir el 7
        $links[] = $pattern . $i;
    }
}

// PDF setup
$pdf = new FPDF('P', 'mm', 'Letter');
$pdf->AddPage();
$pdf->SetFont('Arial', '', 12);

// Etiqueta config
$labelWidth = 63;
$labelHeight = 32;
$qrSize = 20;
$marginX = 10;
$marginY = 10;
$col = 0;
$row = 0;
$maxCols = 3;
$maxRows = 7;

foreach ($links as $link) {
    if (!preg_match('/r83b062bec2f64ad3822a8aacc8ce441a=(\d+)$/', $link, $m)) {
        die("Error: Link no tiene un PlaceID válido: '$link'\n");
    }
    $n = (int)$m[1];

    if ($n >= 1 && $n <= 6) {
        $tipo = "Sala de Reunion";
    } elseif ($n == 8) {
        $tipo = "Cocineta";
    } elseif ($n >= 9 && $n <= 16) {
        $tipo = "Think Tank";
    } else {
        $tipo = "Escritorio";
    }

    // Salto de página si no hay espacio
    if ($row >= $maxRows) {
        $pdf->AddPage();
        $row = 0;
        $col = 0;
    }

    $x = $marginX + ($col * $labelWidth);
    $y = $marginY + ($row * $labelHeight);

    // Dibujar contorno de la etiqueta
    $pdf->Rect($x, $y, $labelWidth, $labelHeight);

    // Título centrado arriba de la etiqueta
    $pdf->SetXY($x, $y);
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell($labelWidth, 5, '5s Audits', 0, 2, 'C');

    // Generar QR
    ob_start();
    QRcode::png($link, null, QR_ECLEVEL_L, 5, 0);
    $qrImage = ob_get_clean();

    if (empty($qrImage)) {
        die("Error procesando QR: No se generó el código QR\n");
    }

    $tempFile = tempnam(sys_get_temp_dir(), 'qr_') . '.png';
    file_put_contents($tempFile, $qrImage);

    // Imagen QR a la izquierda, un poco más abajo del título
    $pdf->Image(
        $tempFile,
        $x + 2,
        $y + 6,
        $qrSize,
        $qrSize,
        'PNG'
    );

    unlink($tempFile);

    // Texto a la derecha del QR, alineado verticalmente al centro del QR
    $textX = $x + 2 + $qrSize + 4;
    $blockHeight = 8; // ~4 mm por línea, puedes ajustar si deseas
    $textY = $y + 6 + ($qrSize / 2) - ($blockHeight / 2);

    $pdf->SetXY($textX, $textY);
    $pdf->SetFont('Arial', '', 12);
    $pdf->Cell($labelWidth - ($qrSize + 6), 4, "PlaceID: $n", 0, 2, 'L');
    $pdf->Cell($labelWidth - ($qrSize + 6), 4, $tipo, 0, 0, 'L');

    // Avanzar posición
    $col++;
    if ($col >= $maxCols) {
        $col = 0;
        $row++;
    }
}

// Guardar PDF
$pdf->Output('F', 'etiquetas_qr2.pdf');
echo "PDF generado correctamente: etiquetas_qr2.pdf\n";
?>
