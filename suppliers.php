<?php

session_start();

include("db.php");


// LOGIN CHECK

if (!isset($_SESSION['user'])) {
    
	header("Location:login.php");
    
	exit();
}


if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $firm = trim($_POST['firm_name']);
    $gst  = trim($_POST['gst_number']);
    $addr = trim($_POST['address']);
    $pin  = trim($_POST['pincode']);

    if ($firm == "" || $gst == "" || $addr == "" || $pin == "") {
        $error = "All fields are required!";
    } elseif (!preg_match("/^[0-9]{6}$/", $pin)) {
        $error = "Pincode must be 6 digits!";
    } elseif (!preg_match("/^[0-9A-Z]{15}$/", $gst)) {
        $error = "Invalid GST number!";
    } else {
        $stmt = $conn->prepare("INSERT INTO suppliers (firm_name, gst_number, address, pincode) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $firm, $gst, $addr, $pin);
        $stmt->execute();
        $success = "Supplier added successfully!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>add Suppliers</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="container mt-4">

<h3>Add Supplier</h3>

<?php if(isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>
<?php if(isset($success)) echo "<div class='alert alert-success'>$success</div>"; ?>

<form method="post">
    <input name="firm_name" class="form-control mb-2" placeholder="Firm Name" required>
    <input name="gst_number" class="form-control mb-2" placeholder="GST Number" required>
    <textarea name="address" class="form-control mb-2" placeholder="Address" required></textarea>
    <input name="pincode" class="form-control mb-2" placeholder="Pincode" required>
    <button class="btn btn-primary">Add Supplier</button>
</form>

<hr>

<h4>Supplier List</h4>

<input type="text" id="search" class="form-control mb-3" placeholder="Search Supplier...">

<table class="table table-bordered">
<tr>
    <th>ID</th>
    <th>Firm</th>
    <th>GST</th>
    <th>Address</th>
    <th>Pincode</th>
</tr>

<?php
$result = $conn->query("SELECT * FROM suppliers ORDER BY id DESC");

while ($row = $result->fetch_assoc()) {
    echo "<tr>
        <td>{$row['id']}</td>
        <td>{$row['firm_name']}</td>
        <td>{$row['gst_number']}</td>
        <td>{$row['address']}</td>
        <td>{$row['pincode']}</td>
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