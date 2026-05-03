<?php

include 'db.php';

?>

<link rel="stylesheet" href="style.css">

<div class="container">

<h2>Finished Product Stock</h2>

<?php

// ================= DELETE + RESTORE =================

if(isset($_POST['delete'])){

    $product_id = (int)$_POST['product_id'];

    /* ================= GET FINISHED PRODUCT ================= */

    $product = $conn->query("
    SELECT *
    FROM inventoryproduct_stock
    WHERE product_id = $product_id
    ")->fetch_assoc();

    if(!$product){

        echo "
        <p style='color:red; font-weight:bold;'>
        Product not found!
        </p>
        ";

    }else{

        $produced_qty = $product['stock_qty'];

        /* ================= GET PRODUCT NAME ================= */

        $p = $conn->query("
        SELECT *
        FROM products
        WHERE id = $product_id
        ")->fetch_assoc();

        $product_name = $p['product_name'];

        /* ================= RESTORE RAW MATERIAL STOCK ================= */

        $bom = $conn->query("
        SELECT *
        FROM product_bom
        WHERE product_id = $product_id
        ");

        if($bom->num_rows > 0){

            while($row = $bom->fetch_assoc()){

                $raw_id = $row['raw_product_id'];

                $restore_qty = $row['quantity'] * $produced_qty;

                $conn->query("
                UPDATE raw_stock
                SET stock_qty = stock_qty + $restore_qty
                WHERE product_id = $raw_id
                ");
            }
        }

        /* ================= DELETE FROM FACTORY STOCK ================= */

        $conn->query("
        DELETE FROM inventoryproduct_stock
        WHERE product_id = $product_id
        ");

        /* ================= DELETE FROM FURNITURE INVENTORY STOCK ================= */

        $conn->query("
        DELETE FROM inventory_product_stock
        WHERE product_name = '$product_name'
        ");

        /* ================= DELETE FROM MAIN STOCK TABLE ================= */

        $conn->query("
        DELETE FROM stock
        WHERE product_name = '$product_name'
        ");

        echo "
        <p style='color:green; font-weight:bold;'>
        Finished product deleted successfully.<br>
        Raw materials restored successfully.<br>
        Stock updated everywhere.
        </p>
        ";
    }
}

?>

<!-- ================= STOCK TABLE ================= -->

<table border="1" cellpadding="10" width="100%">

<tr style="background:#333; color:#fff;">

<th>Product</th>
<th>Stock Qty</th>
<th>Making Cost</th>
<th>Selling Price</th>
<th>Action</th>

</tr>

<?php

$res = $conn->query("

SELECT 
    i.*,
    p.product_name

FROM inventoryproduct_stock i

LEFT JOIN products p
ON p.id = i.product_id

ORDER BY p.product_name ASC

");

if($res->num_rows == 0){

    echo "
    <tr>
    <td colspan='5' align='center'>
    No Finished Product Stock Available
    </td>
    </tr>
    ";
}

while($row = $res->fetch_assoc()){

?>

<tr>

<td><?php echo $row['product_name']; ?></td>

<td><?php echo $row['stock_qty']; ?></td>

<td>? <?php echo number_format($row['making_cost'],2); ?></td>

<td>? <?php echo number_format($row['selling_price'],2); ?></td>

<td>

<form method="POST"
onsubmit="return confirm('Delete this finished product?\n\nRaw materials will be restored automatically.');">

<input type="hidden"
name="product_id"
value="<?php echo $row['product_id']; ?>">

<button
name="delete"
style="
background:red;
color:white;
border:none;
padding:8px 12px;
cursor:pointer;
border-radius:4px;
">
Delete
</button>

</form>

</td>

</tr>

<?php } ?>

</table>

</div>