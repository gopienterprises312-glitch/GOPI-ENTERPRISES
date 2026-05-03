<?php
session_start();
include("db.php");

// LOGIN CHECK
if (!isset($_SESSION['user'])) {
    header("login.php");
    exit();
}

// DASHBOARD DATA
$total_products = $conn->query("SELECT COUNT(*) as c FROM products")->fetch_assoc()['c'];
$total_customers = $conn->query("SELECT COUNT(*) as c FROM customers")->fetch_assoc()['c'];
$total_suppliers = $conn->query("SELECT COUNT(*) as c FROM suppliers")->fetch_assoc()['c'];
// ================= TOTAL PRODUCT STOCK =================

// Purchased Product Stock
$product_stock = $conn->query("
SELECT SUM(stock) as total_product_stock
FROM products
")->fetch_assoc();

$product_total = $product_stock['total_product_stock'];


// Manufactured Product Stock
$inventory_stock = $conn->query("
SELECT SUM(quantity) as total_inventory_stock
FROM inventory_product_stock
")->fetch_assoc();

$inventory_total = $inventory_stock['total_inventory_stock'];


// FINAL TOTAL STOCK
$total_stock = $product_total + $inventory_total;
?>

<!DOCTYPE html>
<html>
<head>
<title>Furniture ERP Dashboard</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
.card {
    border-radius: 10px;
}
.nav-link {
    font-weight: 500;
}
</style>
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar navbar-dark bg-dark">
<div class="container-fluid">
    <span class="navbar-brand">Furniture Management System</span>
    <a href="auth/logout.php" class="btn btn-danger btn-sm">Logout</a>
</div>
</nav>

<div class="container mt-4">

<!-- DASHBOARD CARDS -->
<div class="row text-center">

<div class="col-md-3">
<div class="card bg-primary text-white p-3">
<h5>Products</h5>
<h3><?php echo $total_products; ?></h3>
</div>
</div>

<div class="col-md-3">
<div class="card bg-success text-white p-3">
<h5>Customers</h5>
<h3><?php echo $total_customers; ?></h3>
</div>
</div>

<div class="col-md-3">
<div class="card bg-warning text-dark p-3">
<h5>Suppliers</h5>
<h3><?php echo $total_suppliers; ?></h3>
</div>
</div>

<div class="col-md-3">
<div class="card bg-danger text-white p-3">
<h5>Total Stock</h5>
<h3><?php echo $total_stock ? $total_stock : 0; ?></h3>
</div>
</div>

</div>

<hr>

<!-- MODULE LINKS -->
<div class="row">

<div class="col-md-4 mb-3">
<a href="company.php" class="btn btn-outline-dark w-100">Company Details</a>
</div>

<div class="col-md-4 mb-3">
<a href="suppliers.php" class="btn btn-outline-primary w-100">Suppliers</a>
</div>

<div class="col-md-4 mb-3">
<a href="customers.php" class="btn btn-outline-success w-100">Customers</a>
</div>

<div class="col-md-4 mb-3">
<a href="products.php" class="btn btn-outline-warning w-100">Products</a>
</div>

<div class="col-md-4 mb-3">
<a href="purchase.php" class="btn btn-outline-info w-100">Purchase</a>
</div>

<div class="col-md-4 mb-3">
<a href="invoice.php" class="btn btn-outline-danger w-100">Create Invoice</a>
</div>

<div class="col-md-4 mb-3">
<a href="stock.php" class="btn btn-outline-secondary w-100">Stock View</a>
</div>
<div class="col-md-4 mb-3">
<a href="shop_inventory.php" class="btn btn-outline-secondary w-100">inventory stock</a>
</div>
<div class="col-md-4 mb-3">
<a href="invoice_list.php" class="btn btn-outline-danger w-100">invoice reports</a>
</div>
</div>

</div>

</body>
</html>