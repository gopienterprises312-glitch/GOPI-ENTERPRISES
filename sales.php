<?php
include("db.php");

$id = $_GET['id'];

// FETCH DATA
$invoice = $conn->query("SELECT * FROM invoices WHERE id=$id")->fetch_assoc();
$company = $conn->query("SELECT * FROM company LIMIT 1")->fetch_assoc();
$customer = $conn->query("SELECT * FROM customers WHERE id=".$invoice['customer_id'])->fetch_assoc();

$items = $conn->query("SELECT ii.*, p.product_name, p.hsn_code 
                       FROM invoice_items ii
                       JOIN products p ON ii.product_id=p.id
                       WHERE ii.invoice_id=$id");

$subtotal = 0;
?>

<!DOCTYPE html>
<html>
<head>
<title>Invoice Print</title>

<style>
body { font-family: Arial; }
.invoice-box {
    width: 800px;
    margin: auto;
    border: 2px solid #000;
    padding: 10px;
}
table { width: 100%; border-collapse: collapse; }
td, th { border: 1px solid #000; padding: 5px; font-size: 12px; }
.no-border td { border: none; }
.center { text-align: center; }
.right { text-align: right; }
</style>
</head>

<body onload="window.print()">

<div class="invoice-box">

<!-- HEADER -->
<table class="no-border">
<tr>
<td width="20%">
<img src="../assets/logo.png" width="80">
</td>
<td class="center">
<h2><?php echo $company['firm_name']; ?></h2>
<?php echo $company['address']; ?> - <?php echo $company['pincode']; ?><br>
GSTIN: <?php echo $company['gst_number']; ?>
</td>
<td class="right">
Invoice No: <?php echo $invoice['invoice_number']; ?><br>
Date: <?php echo $invoice['invoice_date']; ?>
</td>
</tr>
</table>

<hr>

<!-- BILL TO / SHIP TO -->
<table>
<tr>
<td width="50%">
<b>Bill To</b><br>
<?php echo $customer['firm_name']; ?><br>
<?php echo $customer['address']; ?><br>
GST: <?php echo $customer['gst_number']; ?>
</td>

<td width="50%">
<b>Ship To</b><br>
<?php echo $customer['firm_name']; ?><br>
<?php echo $customer['address']; ?>
</td>
</tr>
</table>

<br>

<!-- ITEMS -->
<table>
<tr>
<th>S.No</th>
<th>Product</th>
<th>HSN</th>
<th>Qty</th>
<th>Rate</th>
<th>Total</th>
</tr>

<?php
$i=1;
while($row = $items->fetch_assoc()) {
    $total = $row['quantity'] * $row['price'];
    $subtotal += $total;

    echo "<tr>
        <td>$i</td>
        <td>{$row['product_name']}</td>
        <td>{$row['hsn_code']}</td>
        <td>{$row['quantity']}</td>
        <td>{$row['price']}</td>
        <td>$total</td>
    </tr>";
    $i++;
}

// EMPTY ROWS UP TO 10
for($j=$i; $j<=10; $j++) {
    echo "<tr>
        <td>$j</td><td></td><td></td><td></td><td></td><td></td>
    </tr>";
}
?>

</table>

<?php
$cgst = $subtotal * 0.09;
$sgst = $subtotal * 0.09;
$total = $subtotal + $cgst + $sgst;
?>

<br>

<!-- TOTALS -->
<table>
<tr><td class="right">Total Before Tax</td><td class="right"><?php echo $subtotal; ?></td></tr>
<tr><td class="right">CGST (9%)</td><td class="right"><?php echo $cgst; ?></td></tr>
<tr><td class="right">SGST (9%)</td><td class="right"><?php echo $sgst; ?></td></tr>
<tr><td class="right"><b>Total</b></td><td class="right"><b><?php echo $total; ?></b></td></tr>
</table>

<br>

<!-- BANK + SIGNATURE -->
<table>
<tr>
<td width="50%">
Bank: Indian Overseas Bank<br>
A/C: 071402000002970<br>
IFSC: IOBA0000714
</td>

<td class="right">
For <?php echo $company['firm_name']; ?><br><br><br>
Authorized Signature
</td>
</tr>
</table>

<br>

<!-- TERMS -->
<small>
1. Goods once sold cannot be returned.<br>
2. Subject to jurisdiction.
</small>

</div>

</body>
</html>