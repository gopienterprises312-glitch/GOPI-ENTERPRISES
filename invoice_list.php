<?php
include("db.php");

$res = $conn->query("
SELECT i.id, i.invoice_number, i.invoice_date, c.firm_name
FROM invoices i
JOIN customers c ON i.customer_id=c.id
ORDER BY i.id DESC
");
?>

<h3>Invoices</h3>

<table border="1" width="100%">
<tr>
<th>ID</th><th>No</th><th>Customer</th><th>Date</th><th>Action</th>
</tr>

<?php while($r=$res->fetch_assoc()) { ?>
<tr>
<td><?php echo $r['id']; ?></td>
<td><?php echo $r['invoice_number']; ?></td>
<td><?php echo $r['firm_name']; ?></td>
<td><?php echo $r['invoice_date']; ?></td>

<td>
<a href="invoice_print.php?id=<?php echo $r['id']; ?>">Print</a> |
<a href="delete_invoice.php?id=<?php echo $r['id']; ?>" 
onclick="return confirm('Delete?')">Delete</a>
</td>
</tr>
<?php } ?>
</table>