
<?php
session_start();
include("db.php");

// LOGIN CHECK
if (!isset($_SESSION['user'])) {
    header("Location:login.php");
    exit();
}

// COMPANY
$company = $conn->query("SELECT * FROM company LIMIT 1")->fetch_assoc();

// NEXT INVOICE NUMBER
$res = $conn->query("SELECT MAX(invoice_number) as last_no FROM invoices");
$row = $res->fetch_assoc();
$next_invoice = ($row['last_no'] ?? 0) + 1;

// CUSTOMERS
$customers = $conn->query("SELECT * FROM customers");

// PRODUCTS WITH STOCK
$stock_products = [];

$stock_query = $conn->query("
SELECT
p.id,
p.product_name,
p.hsn_code,
p.price,
p.cgst,
p.sgst,
(
    p.stock + IFNULL(i.quantity,0)
) as final_stock

FROM products p

LEFT JOIN inventory_product_stock i
ON p.product_name = i.product_name

ORDER BY p.product_name ASC
");

while($row = $stock_query->fetch_assoc()){
    $stock_products[] = $row;
}

// SAVE INVOICE
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $invoice_no = intval($_POST['invoice_no']);
    $customer_id = intval($_POST['customer_id']);
    $ship_details = $_POST['ship_details'];

    $vehicle_number = $_POST['vehicle_number'];
    $transport_type = $_POST['transport_type'];
    $bill_type = $_POST['bill_type'];

    $product_ids = $_POST['product_id'];
    $qtys = $_POST['quantity'];
    $prices = $_POST['price'];

    $conn->begin_transaction();

    try {

        $stmt = $conn->prepare("
        INSERT INTO invoices
        (
            invoice_number,
            customer_id,
            ship_details,
            vehicle_number,
            transport_type,
            bill_type,
            invoice_date
        )
        VALUES
        (?, ?, ?, ?, ?, ?, CURDATE())
        ");

        $stmt->bind_param(
            "iissss",
            $invoice_no,
            $customer_id,
            $ship_details,
            $vehicle_number,
            $transport_type,
            $bill_type
        );

        $stmt->execute();

        $invoice_id = $conn->insert_id;

        foreach ($product_ids as $i => $pid) {

            $pid = intval($pid);
            $qty = floatval($qtys[$i]);
            $price = floatval($prices[$i]);

            if ($pid == 0 || $qty <= 0) {
                continue;
            }

            $stock_res = $conn->query("
            SELECT
            p.stock,
            IFNULL(i.quantity,0) as inventory_stock,
            p.product_name
            FROM products p
            LEFT JOIN inventory_product_stock i
            ON p.product_name = i.product_name
            WHERE p.id = $pid
            ");

            $p = $stock_res->fetch_assoc();

            $available_stock = $p['stock'] + $p['inventory_stock'];

            if ($available_stock < $qty) {
                throw new Exception("Stock not available for product: ".$p['product_name']);
            }

            // INSERT ITEM
            $stmt2 = $conn->prepare("
            INSERT INTO invoice_items
            (
                invoice_id,
                product_id,
                quantity,
                price
            )
            VALUES
            (?, ?, ?, ?)
            ");

            $stmt2->bind_param(
                "iiid",
                $invoice_id,
                $pid,
                $qty,
                $price
            );

            $stmt2->execute();

            // REDUCE STOCK
            if($p['stock'] >= $qty){

                $stmt3 = $conn->prepare("
                UPDATE products
                SET stock = stock - ?
                WHERE id = ?
                ");

                $stmt3->bind_param("di", $qty, $pid);
                $stmt3->execute();

            } else {

                $remaining = $qty - $p['stock'];

                $stmt3 = $conn->prepare("
                UPDATE products
                SET stock = 0
                WHERE id = ?
                ");

                $stmt3->bind_param("i", $pid);
                $stmt3->execute();

                $product_name = $p['product_name'];

                $stmt4 = $conn->prepare("
                UPDATE inventory_product_stock
                SET quantity = quantity - ?
                WHERE product_name = ?
                ");

                $stmt4->bind_param("ds", $remaining, $product_name);
                $stmt4->execute();
            }
        }

        $conn->commit();

        // PDF GENERATION
        $invoice_id_for_pdf = $invoice_id;
        include("generate_pdf.php");

        header("Location: invoice.php");
        exit();

    } catch (Exception $e) {

        $conn->rollback();
        $error = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Invoice</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
.invoice-header {
    border:2px solid black;
    padding:10px;
    margin-bottom:20px;
}
.low-stock {
    background:#f8d7da;
}
</style>
</head>

<body class="container mt-3">

<div class="invoice-header">
<div class="row align-items-center">

<div class="col-md-2 text-center">
<img src="/furniture_shop/logo.jpeg" width="180">
</div>

<div class="col-md-10 text-center">
<h4><?php echo $company['firm_name']; ?></h4>
<p>
<?php echo $company['address']; ?> - <?php echo $company['pincode']; ?><br>
GSTIN: <?php echo $company['gst_number']; ?>
</p>
</div>

</div>
</div>

<h5>Create Invoice</h5>

<?php if(isset($error)) { ?>
<div class="alert alert-danger"><?php echo $error; ?></div>
<?php } ?>

<form method="post">

<div class="row mb-3">

<div class="col-md-2">
<label>Invoice No</label>
<input type="number" name="invoice_no" class="form-control" value="<?php echo $next_invoice; ?>">
</div>

<div class="col-md-2">
<label>Date</label>
<input type="text" class="form-control" value="<?php echo date('d-m-Y'); ?>" readonly>
</div>

<div class="col-md-2">
<label>Vehicle Number</label>
<input type="text" name="vehicle_number" class="form-control">
</div>

<div class="col-md-3">
<label>Transport Type</label>
<input type="text" name="transport_type" class="form-control">
</div>

<div class="col-md-3">
<label>Type of Bill</label>
<select name="bill_type" class="form-control">
<option value="Regular">Regular</option>
<option value="Bill of Supply">Bill of Supply</option>
</select>
</div>

</div>

<div class="row mb-3">

<div class="col-md-6">
<label>Bill To</label>
<select name="customer_id" id="customer" class="form-control" required>
<option value="">Select</option>
<?php while($c = $customers->fetch_assoc()) { ?>
<option value="<?php echo $c['id']; ?>"
data-name="<?php echo $c['firm_name']; ?>"
data-address="<?php echo $c['address']; ?>"
data-gst="<?php echo $c['gst_number']; ?>">
<?php echo $c['firm_name']; ?>
</option>
<?php } ?>
</select>

<textarea id="bill_details" class="form-control mt-2" rows="4" readonly></textarea>
</div>

<div class="col-md-6">
<label>Ship To</label>
<textarea name="ship_details" class="form-control" rows="6"></textarea>
</div>

</div>

<div id="stockError" class="alert alert-danger" style="display:none;"></div>

<table class="table table-bordered text-center">
<tr>
<th>S.No</th>
<th>Product</th>
<th>HSN</th>
<th>Available Stock</th>
<th>Qty</th>
<th>Price</th>
<th>Total</th>
</tr>

<?php for($i=0;$i<10;$i++) { ?>
<tr>
<td><?php echo $i+1; ?></td>

<td>
<select name="product_id[]" class="form-control product">
<option value="">Select</option>

<?php
foreach($stock_products as $p){

echo "
<option
value='{$p['id']}'
data-price='{$p['price']}'
data-hsn='{$p['hsn_code']}'
data-cgst='{$p['cgst']}'
data-sgst='{$p['sgst']}'
data-stock='{$p['final_stock']}'>
{$p['product_name']} (Stock: {$p['final_stock']})
</option>
";
}
?>

</select>
</td>

<td><input type="text" class="form-control hsn" readonly></td>
<td><input type="text" class="form-control available_stock" readonly></td>
<td><input type="number" name="quantity[]" class="form-control qty"></td>
<td><input type="number" name="price[]" class="form-control price"></td>
<td><input type="text" class="form-control total" readonly></td>

</tr>
<?php } ?>

</table>

<div class="text-end">
<p>Subtotal: Rs.<span id="subtotal">0</span></p>
<p>CGST: Rs.<span id="cgst">0</span></p>
<p>SGST: Rs.<span id="sgst">0</span></p>
<h5>Total: Rs.<span id="grand">0</span></h5>
</div>

<button class="btn btn-success">Generate Invoice</button>

</form>

<script>

document.getElementById("customer").addEventListener("change", function(){
let o = this.selectedOptions[0];

document.getElementById("bill_details").value =
"Name: "+o.dataset.name+
"\nAddress: "+o.dataset.address+
"\nGST: "+o.dataset.gst;
});

// PRODUCT AUTO FILL

document.addEventListener("change", function(e){

if(e.target.classList.contains("product")){

let row = e.target.closest("tr");
let option = e.target.selectedOptions[0];

row.querySelector(".price").value = option.dataset.price;
row.querySelector(".hsn").value = option.dataset.hsn;
row.querySelector(".available_stock").value = option.dataset.stock;
}
});

// CALCULATIONS

document.addEventListener("input", function(){

let subtotal=0, cgst=0, sgst=0, errorMsg="";

document.querySelectorAll("table tr").forEach((row,i)=>{

if(i==0) return;

let qty = parseFloat(row.querySelector(".qty")?.value)||0;
let price = parseFloat(row.querySelector(".price")?.value)||0;
let product = row.querySelector(".product");

if(product && product.value){

let stock = parseFloat(product.selectedOptions[0].dataset.stock);
let cg = parseFloat(product.selectedOptions[0].dataset.cgst);
let sg = parseFloat(product.selectedOptions[0].dataset.sgst);

if(qty > stock){
row.classList.add("low-stock");
errorMsg = "Stock exceeded!";
}else{
row.classList.remove("low-stock");
}

let total = qty * price;

subtotal += total;
cgst += total*(cg/100);
sgst += total*(sg/100);

row.querySelector(".total").value = total.toFixed(2);
}
});

document.getElementById("subtotal").innerText = subtotal.toFixed(2);
document.getElementById("cgst").innerText = cgst.toFixed(2);
document.getElementById("sgst").innerText = sgst.toFixed(2);
document.getElementById("grand").innerText = (subtotal+cgst+sgst).toFixed(2);

let box = document.getElementById("stockError");

if(errorMsg){
box.style.display="block";
box.innerHTML=errorMsg;
}else{
box.style.display="none";
}
});

// BLOCK SUBMIT

document.querySelector("form").addEventListener("submit", function(e){
if(document.getElementById("stockError").style.display==="block"){
e.preventDefault();
alert("Stock not available!");
}
});

</script>

</body>
</html>

