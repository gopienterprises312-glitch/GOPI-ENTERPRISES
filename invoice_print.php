<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include("db.php");

// ? CHECK ID PROPERLY
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid Invoice ID");
}

$invoice_id = intval($_GET['id']);

// ? FETCH INVOICE NUMBER
$stmt = $conn->prepare("SELECT id, invoice_number FROM invoices WHERE id=?");
$stmt->bind_param("i", $invoice_id);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();

// ? IF NOT FOUND
if (!$data) {
    die("? Invoice not found in database! ID: " . $invoice_id);
}

$invoice_number = $data['invoice_number'];

// ? CORRECT ABSOLUTE PATH
$file = __DIR__ . "/invoices/invoice_" . $invoice_number . ".pdf";

// ?? DEBUG (OPTIONAL – REMOVE LATER)
// echo "Looking for file: " . $file; exit;

// ? FILE NOT FOUND
if (!file_exists($file)) {
    die("? PDF not found at: " . $file);
}

// ? OUTPUT PDF
header("Content-Type: application/pdf");
header("Content-Disposition: inline; filename=invoice_$invoice_number.pdf");
readfile($file);
exit();
?>