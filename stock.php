<?php

$conn = new mysqli("localhost","root","","furniture");

if($conn->connect_error){
    die("Connection Failed : " . $conn->connect_error);
}

?>

<!DOCTYPE html>
<html>

<head>

<title>Furniture Stock</title>

<link rel="stylesheet" href="style.css">

<style>

body{
    background:#f5f5f5;
    font-family:Arial;
}

.container{
    width:95%;
    margin:auto;
    margin-top:30px;
    background:white;
    padding:20px;
    border-radius:10px;
    box-shadow:0 0 10px rgba(0,0,0,0.1);
}

h2{
    margin-bottom:20px;
}

table{
    width:100%;
    border-collapse:collapse;
}

table th{
    background:#343a40;
    color:white;
    padding:12px;
    text-align:center;
}

table td{
    padding:10px;
    text-align:center;
}

tr:nth-child(even){
    background:#f2f2f2;
}

.search-box{
    width:100%;
    padding:10px;
    margin-bottom:20px;
    border:1px solid #ccc;
    border-radius:5px;
}

.stock{
    color:green;
    font-weight:bold;
}

.purchase{
    color:blue;
    font-weight:bold;
}

.manufacture{
    color:green;
    font-weight:bold;
}

</style>

</head>

<body>

<div class="container">

<h2>Furniture Stock</h2>

<input
type="text"
id="search"
class="search-box"
placeholder="Search Product...">

<table border="1">

<tr>

<th>ID</th>
<th>Product Name</th>
<th>HSN Code</th>
<th>Price</th>
<th>CGST</th>
<th>SGST</th>
<th>Total Amount</th>
<th>Total Stock</th>
<th>Source</th>

</tr>

<?php

// ================= PRODUCTS TABLE =================

$product_result = $conn->query("

SELECT *

FROM products

ORDER BY product_name ASC

");

$shown_products = [];

if($product_result->num_rows > 0){

while($row = $product_result->fetch_assoc()){

$product_name = trim($row['product_name']);

$shown_products[] = strtolower($product_name);


// ================= INVENTORY STOCK =================

$inventory = $conn->query("

SELECT quantity

FROM inventory_product_stock

WHERE product_name = '$product_name'

");

$inventory_qty = 0;

if($inventory->num_rows > 0){

    $inv = $inventory->fetch_assoc();

    $inventory_qty = $inv['quantity'];
}


// ================= FINAL STOCK =================

$total_stock = $row['stock'] + $inventory_qty;


echo "

<tr>

<td>{$row['id']}</td>

<td>{$row['product_name']}</td>

<td>{$row['hsn_code']}</td>

<td>? {$row['price']}</td>

<td>{$row['cgst']}%</td>

<td>{$row['sgst']}%</td>

<td>? {$row['total_amount']}</td>

<td class='stock'>$total_stock</td>

<td class='purchase'>
Purchased + Manufacturing
</td>

</tr>

";

}

}


// ================= INVENTORY ONLY PRODUCTS =================

$inventory_only = $conn->query("

SELECT *

FROM inventory_product_stock

ORDER BY product_name ASC

");

if($inventory_only->num_rows > 0){

while($row = $inventory_only->fetch_assoc()){

$product_name = trim($row['product_name']);


// SKIP DUPLICATES
if(in_array(strtolower($product_name), $shown_products)){
    continue;
}


// ================= FETCH GST + HSN =================

$product_info = $conn->query("

SELECT *

FROM products

WHERE product_name = '$product_name'

");

$hsn = "--";
$cgst = "--";
$sgst = "--";

if($product_info->num_rows > 0){

$p = $product_info->fetch_assoc();

$hsn = $p['hsn_code'];

$cgst = $p['cgst']."%";

$sgst = $p['sgst']."%";

}


echo "

<tr>

<td>{$row['product_id']}</td>

<td>{$row['product_name']}</td>

<td>$hsn</td>

<td>? {$row['price']}</td>

<td>$cgst</td>

<td>$sgst</td>

<td>? {$row['price']}</td>

<td class='stock'>{$row['quantity']}</td>

<td class='manufacture'>
Manufactured Product
</td>

</tr>

";

}

}

?>

</table>

</div>

<script>

// SEARCH FILTER

document.getElementById("search").addEventListener("keyup", function(){

let value = this.value.toLowerCase();

document.querySelectorAll("table tr").forEach((row,index)=>{

if(index === 0) return;

row.style.display = row.innerText.toLowerCase().includes(value)
? ""
: "none";

});

});

</script>

</body>
</html>