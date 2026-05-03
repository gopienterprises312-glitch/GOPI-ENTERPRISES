<?php
session_start();
include("db.php");

// LOGIN CHECK
if (!isset($_SESSION['user'])) {
    header("Location:login.php");
    exit();
}

// ================= INSERT PRODUCT =================

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name  = trim($_POST['product_name']);
    $hsn   = trim($_POST['hsn_code']);

    $price = $_POST['price'];

    $cgst  = $_POST['cgst'];
    $sgst  = $_POST['sgst'];

    $total_amount = $_POST['total_amount'];

    $stock = $_POST['stock'];

    // VALIDATION
    if ($name == "" || $price == "") {

        $error = "Product name and price are required!";

    } elseif (!is_numeric($price) || $price <= 0) {

        $error = "Price must be greater than 0!";

    } elseif (!is_numeric($cgst) || $cgst < 0) {

        $error = "Invalid CGST!";

    } elseif (!is_numeric($sgst) || $sgst < 0) {

        $error = "Invalid SGST!";

    } elseif (!is_numeric($stock) || $stock < 0) {

        $error = "Stock cannot be negative!";

    } else {

        // CHECK EXISTING PRODUCT
        $check = $conn->query("
        SELECT *
        FROM products
        WHERE product_name = '$name'
        ");

        // ================= PRODUCT EXISTS =================

        if($check->num_rows > 0){

            // UPDATE EXISTING PRODUCT STOCK
            $conn->query("

            UPDATE products

            SET stock = stock + $stock,
                price = $price,
                cgst = $cgst,
                sgst = $sgst,
                total_amount = $total_amount

            WHERE product_name = '$name'

            ");

            $success = "Existing product stock updated successfully!";

        } else {

            // INSERT NEW PRODUCT
            $stmt = $conn->prepare("

            INSERT INTO products

            (
                product_name,
                hsn_code,
                price,
                cgst,
                sgst,
                total_amount,
                stock
            )

            VALUES

            (?, ?, ?, ?, ?, ?, ?)

            ");

            $stmt->bind_param(
                "ssddddi",
                $name,
                $hsn,
                $price,
                $cgst,
                $sgst,
                $total_amount,
                $stock
            );

            $stmt->execute();

            $success = "New product added successfully!";
        }
    }
}
?>

<!DOCTYPE html>
<html>

<head>

<title>Products</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<style>

body{
    background:#f5f5f5;
}

.container-box{
    background:white;
    padding:25px;
    border-radius:10px;
    margin-top:30px;
    box-shadow:0 0 10px rgba(0,0,0,0.1);
}

table{
    background:white;
}

</style>

</head>

<body class="container mt-4">

<div class="container-box">

<h3>Add Product</h3>

<?php

if(isset($error)){
    echo "<div class='alert alert-danger'>$error</div>";
}

if(isset($success)){
    echo "<div class='alert alert-success'>$success</div>";
}

?>

<form method="post">

<input
name="product_name"
id="product_name"
class="form-control mb-2"
placeholder="Product Name"
required>

<input
name="hsn_code"
id="hsn_code"
class="form-control mb-2"
placeholder="HSN Code"
required>

<input
type="number"
step="0.01"
name="price"
class="form-control mb-2"
placeholder="Price"
required>

<input
type="number"
step="0.01"
name="cgst"
id="cgst"
class="form-control mb-2"
placeholder="CGST (%)">

<input
type="number"
step="0.01"
name="sgst"
id="sgst"
class="form-control mb-2"
placeholder="SGST (%)">

<input
type="number"
step="0.01"
name="total_amount"
id="total_amount"
class="form-control mb-2"
placeholder="Total Amount"
readonly>

<input
type="number"
name="stock"
class="form-control mb-2"
placeholder="Opening Stock"
value="0">

<button class="btn btn-success">
Add Product
</button>

</form>

<hr>

<h4>Product List</h4>

<input
type="text"
id="search"
class="form-control mb-3"
placeholder="Search product...">

<table class="table table-bordered table-hover">

<tr class="table-dark">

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

ORDER BY id DESC

");

$shown_products = [];

while ($row = $product_result->fetch_assoc()) {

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

<td>

<b style='color:green;'>
$total_stock
</b>

</td>

<td>

Purchased + Manufacturing

</td>

</tr>

";

}


// ================= INVENTORY ONLY PRODUCTS =================

$inventory_only = $conn->query("

SELECT *

FROM inventory_product_stock

ORDER BY id DESC

");

while ($row = $inventory_only->fetch_assoc()) {

$product_name = trim($row['product_name']);


// SKIP IF ALREADY EXISTS
if(in_array(strtolower($product_name), $shown_products)){
    continue;
}


// ================= AUTO FETCH GST DETAILS =================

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

<td>

<b style='color:blue;'>
{$row['quantity']}
</b>

</td>

<td>

Manufactured Product

</td>

</tr>

";

}

?>

</table>

</div>

<script>

// SEARCH FILTER
document.getElementById("search").addEventListener("keyup", function() {

    let value = this.value.toLowerCase();

    document.querySelectorAll("table tr").forEach((row, index) => {

        if(index === 0) return;

        row.style.display = row.innerText.toLowerCase().includes(value)
        ? ""
        : "none";

    });

});


// TOTAL CALCULATION
function calculateTotal() {

    let price = parseFloat(document.querySelector("[name='price']").value) || 0;

    let cgst  = parseFloat(document.querySelector("[name='cgst']").value) || 0;

    let sgst  = parseFloat(document.querySelector("[name='sgst']").value) || 0;

    let cgst_amt = price * cgst / 100;

    let sgst_amt = price * sgst / 100;

    let total = price + cgst_amt + sgst_amt;

    document.getElementById("total_amount").value = total.toFixed(2);
}


// AUTO UPDATE TOTAL
document.querySelectorAll(
"[name='price'], [name='cgst'], [name='sgst']"
).forEach(el => {

    el.addEventListener("input", calculateTotal);

});

</script>

</body>
</html>