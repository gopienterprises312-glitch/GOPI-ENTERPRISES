<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

ob_start();

require 'vendor/autoload.php';
use Dompdf\Dompdf;

include("db.php");

/* ========= AMOUNT IN WORDS ========= */
function numberToWords($number) {

    $words = [
        0=>'Zero',1=>'One',2=>'Two',3=>'Three',4=>'Four',5=>'Five',
        6=>'Six',7=>'Seven',8=>'Eight',9=>'Nine',10=>'Ten',
        11=>'Eleven',12=>'Twelve',13=>'Thirteen',14=>'Fourteen',
        15=>'Fifteen',16=>'Sixteen',17=>'Seventeen',18=>'Eighteen',
        19=>'Nineteen',20=>'Twenty',30=>'Thirty',40=>'Forty',
        50=>'Fifty',60=>'Sixty',70=>'Seventy',80=>'Eighty',90=>'Ninety'
    ];

    if ($number < 21) return $words[$number];

    if ($number < 100)
        return $words[intval($number/10)*10] . (($number%10)? " ".$words[$number%10]:"");

    if ($number < 1000)
        return $words[intval($number/100)]." Hundred ".numberToWords($number%100);

    if ($number < 100000)
        return numberToWords(intval($number/1000))." Thousand ".numberToWords($number%1000);

    if ($number < 10000000)
        return numberToWords(intval($number/100000))." Lakh ".numberToWords($number%100000);

    return numberToWords(intval($number/10000000))." Crore ".numberToWords($number%10000000);
}

/* ========= GET ID ========= */
$id = isset($invoice_id_for_pdf) ? $invoice_id_for_pdf : 0;
if ($id == 0) die("Invalid Invoice ID");

/* ========= FETCH DATA ========= */
$company = $conn->query("SELECT * FROM company LIMIT 1")->fetch_assoc();

$invoice = $conn->query("
SELECT i.*, c.firm_name, c.address, c.gst_number
FROM invoices i
JOIN customers c ON i.customer_id = c.id
WHERE i.id = $id
")->fetch_assoc();

if (!$invoice) die("Invoice not found");

$items = $conn->query("
SELECT p.product_name, p.hsn_code, ii.quantity, ii.price
FROM invoice_items ii
JOIN products p ON ii.product_id = p.id
WHERE ii.invoice_id = $id
");

/* ========= CALCULATIONS ========= */
$subtotal = 0;
$rows = "";
$i = 1;

while($r = $items->fetch_assoc()){
    $total = $r['quantity'] * $r['price'];
    $subtotal += $total;

    $rows .= "<tr>
        <td>$i</td>
        <td>{$r['hsn_code']}</td>
        <td>{$r['product_name']}</td>
        <td>{$r['quantity']}</td>
        <td>{$r['price']}</td>
        <td>$total</td>
    </tr>";
    $i++;
}

$cgst = $subtotal * 0.09;
$sgst = $subtotal * 0.09;
$grand = round($subtotal + $cgst + $sgst);

$amount_words = numberToWords($grand) . " Rupees Only";

/* ========= HTML ========= */
$html = "
<style>
body { font-family: DejaVu Sans; font-size:11px; }
table { width:100%; border-collapse: collapse; }
td, th { border:1px solid #000; padding:5px; }
.no-border td { border:none; }
.center{text-align:center;}
.right{text-align:right;}
.bold{font-weight:bold;}
.section-title{font-weight:bold;background:#f2f2f2;}
.blank td{height:18px;}
</style>

<div style='border:2px solid #000; padding:8px;'>

<table class='no-border'>
<tr>
<td width='20%'><img src='/furniture_shop/logo.jpeg' height='70'></td>
<td width='60%' class='center'>
<b style='font-size:16px'>{$company['firm_name']}</b><br>
{$company['address']}<br>
GSTIN: {$company['gst_number']}<br>
<b>Bill of Supply</b>
</td>
<td width='20%' class='right'>State Code: 37</td>
</tr>
</table>

<table>
<tr>
<td width='50%'>
Invoice No: <b>{$invoice['invoice_number']}</b><br>
Invoice Date: {$invoice['invoice_date']}
</td>
<td width='50%'>
Transport Mode:<br>
Date of Supply:
</td>
</tr>
</table>

<table>
<tr>
<td width='50%'>
<div class='section-title'>Details of Receiver (Billed To)</div>
<br>
Name: {$invoice['firm_name']}<br>
Address: {$invoice['address']}<br>
GSTIN: {$invoice['gst_number']}
</td>

<td width='50%'>
<div class='section-title'>Details of Consignee (Shipped To)</div>
<br>
{$invoice['ship_details']}
</td>
</tr>
</table>

<table>
<tr class='center bold'>
<th>S.No</th>
<th>HSN</th>
<th>Particulars</th>
<th>Qty</th>
<th>Rate</th>
<th>Total</th>
</tr>

$rows
";

/* EMPTY ROWS */
for($j=$i; $j<=10; $j++){
    $html .= "<tr class='blank'><td></td><td></td><td></td><td></td><td></td><td></td></tr>";
}

$html .= "

</table>

<table>
<tr>
<td width='60%'>

Vehicle No: {$invoice['vehicle_number']}<br>
Transport Name: {$invoice['transport_type']}<br>
Delivery Date: {$invoice['invoice_date']}

<br><br>

<b>Amount in Words:</b><br>
$amount_words

<br><br>

<b>Bank Details</b><br>
Indian Overseas Bank<br>
A/C: 071402000002970<br>
IFSC: IOBA0000714

</td>

<td width='40%'>
<table>
<tr><td>Total Before Tax</td><td class='right'>$subtotal</td></tr>
<tr><td>CGST</td><td class='right'>$cgst</td></tr>
<tr><td>SGST</td><td class='right'>$sgst</td></tr>
<tr><td>IGST</td><td class='right'>$igst</td></tr>
<tr><td class='bold'>Total After Tax</td><td class='right bold'>$grand</td></tr>
</table>
</td>
</tr>
</table>

<table>
<tr>
<td width='60%'>
<b>Terms & Conditions</b><br>
1. Goods in good condition when dispatched<br>
2. Once sold cannot be taken back
</td>

<td width='40%' class='right'>
For {$company['firm_name']}<br><br><br>
Authorised Signature
</td>
</tr>
</table>

</div>
";

/* ========= PDF ========= */
$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

/* ========= SAVE ========= */
$dir = "C:/xampp/htdocs/furniture_shop/invoices/";
if (!file_exists($dir)) mkdir($dir,0777,true);

$file_name = "invoice_" . $invoice['invoice_number'] . ".pdf";
file_put_contents($dir.$file_name, $dompdf->output());

ob_end_clean();
?>