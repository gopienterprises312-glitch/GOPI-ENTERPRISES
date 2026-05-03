<?php
include("db.php");

$id = intval($_GET['id']);

$conn->begin_transaction();

try {

    $items = $conn->query("SELECT product_id, quantity FROM invoice_items WHERE invoice_id=$id");

    while($row = $items->fetch_assoc()){
        $conn->query("UPDATE products SET stock = stock + {$row['quantity']} WHERE id={$row['product_id']}");
    }

    $conn->query("DELETE FROM invoice_items WHERE invoice_id=$id");
    $conn->query("DELETE FROM invoices WHERE id=$id");

    $conn->commit();

    echo "<script>alert('Deleted & Stock Restored'); window.location='invoice_list.php';</script>";

} catch(Exception $e){
    $conn->rollback();
    echo "Error";
}
?>