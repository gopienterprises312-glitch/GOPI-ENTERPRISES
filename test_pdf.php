<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ?? VERY IMPORTANT: NO SPACE BEFORE <?php

require 'vendor/autoload.php';
use Dompdf\Dompdf;

// CLEAN OUTPUT BUFFER
ob_start();

// SIMPLE HTML
$html = "<h1>PDF Test Working</h1><p>Date: ".date("d-m-Y H:i:s")."</p>";

// CREATE PDF
$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

// CREATE FOLDER
$dir = __DIR__ . "/invoices/";
if (!is_dir($dir)) {
    mkdir($dir, 0777, true);
}

// FILE PATH
$file = $dir . "test.pdf";

// SAVE FILE
file_put_contents($file, $dompdf->output());

// CLEAR BUFFER (VERY IMPORTANT)
ob_end_clean();

// FORCE DOWNLOAD (TEST)
header("Content-Type: application/pdf");
header("Content-Disposition: inline; filename=test.pdf");
echo $dompdf->output();
exit;