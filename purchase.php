<?php
session_start();
include("db.php");

// LOGIN CHECK
if (!isset($_SESSION['user'])) {
    header("Location:login.php");
    exit();
}

// INSERT PURCHASE
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $product_id  = $_POST['product_id'];
    $supplier_id = $_POST['supplier_id'];
    $quantity    = $_POST['quantity'];
    $price       = $_POST['price'];
    $date        = $_POST['purchase_date'];

    // VALIDATION
    if ($product_id == "" || $supplier_id == "" || $quantity == "" || $price == "" || $date == "") {
        $error = "All fields are required!";
    } elseif (!is_numeric($quantity) || $quantity <= 0) {
        $error = "Quantity must be positive!";
    } elseif (!is_numeric($price) || $price <= 0) {
        $error = "Price must be positive!";
    } else {

        // TRANSACTION START
        $conn->begin_transaction();

        try {
            // INSERT PURCHASE
            $stmt = $conn->prepare("INSERT INTO purchases (product_id, supplier_id, quantity, price, purchase_date)
                                   VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("iiids", $product_id, $supplier_id, $quantity, $price, $date);
            $stmt->execute();

            // UPDATE STOCK
            $stmt2 = $conn->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
            $stmt2->bind_param("ii", $quantity, $product_id);
            $stmt2->execute();

            $conn->commit();
            $success = "Purchase added & stock updated successfully!";

        } catch (Exception $e) {
            $conn->rollback();
            $error = "Transaction failed!";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Purchase</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="container mt-4">

<h3>Add Purchase</h3>

<?php if(isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>
<?php if(isset($success)) echo "<div class='alert alert-success'>$success</div>"; ?>

<form method="post">

    <!-- PRODUCT DROPDOWN -->
    <label>Product</label>
    <select name="product_id" class="form-control mb-2" required>
        <option value="">Select Product</option>
        <?php
        $products = $conn->query("SELECT * FROM products");
        while($row = $products->fetch_assoc()) {
            echo "<option value='{$row['id']}'>
                    {$row['product_name']} (Stock: {$row['stock']})
                  </option>";
        }
        ?>
    </select>

    <!-- SUPPLIER DROPDOWN -->
    <label>Supplier</label>
    <select name="supplier_id" class="form-control mb-2" required>
        <option value="">Select Supplier</option>
        <?php
        $suppliers = $conn->query("SELECT * FROM suppliers");
        while($row = $suppliers->fetch_assoc()) {
            echo "<option value='{$row['id']}'>
                    {$row['firm_name']}
                  </option>";
        }
        ?>
    </select>

    <input type="number" name="quantity" class="form-control mb-2" placeholder="Quantity" required>
    <input type="number" step="0.01" name="price" class="form-control mb-2" placeholder="Price" required>
    <input type="date" name="purchase_date" class="form-control mb-2" required>

    <button class="btn btn-primary">Add Purchase</button>
</form>

<hr>

<h4>Purchase History</h4>

<input type="text" id="search" class="form-control mb-3" placeholder="Search...">

<table class="table table-bordered">
<tr>
    <th>ID</th>
    <th>Product</th>
    <th>Supplier</th>
    <th>Qty</th>
    <th>Price</th>
    <th>Date</th>
</tr>

<?php
$query = "SELECT p.id, pr.product_name, s.firm_name, p.quantity, p.price, p.purchase_date
          FROM purchases p
          JOIN products pr ON p.product_id = pr.id
          JOIN suppliers s ON p.supplier_id = s.id
          ORDER BY p.id DESC";

$result = $conn->query($query);

while ($row = $result->fetch_assoc()) {
    echo "<tr>
        <td>{$row['id']}</td>
        <td>{$row['product_name']}</td>
        <td>{$row['firm_name']}</td>
        <td>{$row['quantity']}</td>
        <td>{$row['price']}</td>
        <td>{$row['purchase_date']}</td>
    </tr>";
}
?>
</table>

<script>
document.getElementById("search").addEventListener("keyup", function() {
    let value = this.value.toLowerCase();
    document.querySelectorAll("table tr").forEach((row, index) => {
        if(index === 0) return;
        row.style.display = row.innerText.toLowerCase().includes(value) ? "" : "none";
    });
});
</script>

</body>
</html>