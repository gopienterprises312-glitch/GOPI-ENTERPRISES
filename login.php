<?php
session_start();
include("db.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = md5($_POST['password']);

    $stmt = $conn->prepare("SELECT * FROM users WHERE username=? AND password=?");
    $stmt->bind_param("ss", $username, $password);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $_SESSION['user'] = $username;
        header("Location:index.php");
    } else {
        echo "Invalid login!";
    }
}
?>

<form method="post" class="container mt-5">
    <input type="text" name="username" class="form-control" placeholder="Username" required><br>
    <input type="password" name="password" class="form-control" placeholder="Password" required><br>
    <button class="btn btn-primary">Login</button>
</form>