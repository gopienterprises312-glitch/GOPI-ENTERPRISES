<?php
$conn = new mysqli("localhost", "root", "", "furniture");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>