<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "assignment_system";

$conn = mysqli_connect($host, $user, $pass, $db);
if (!$conn) {
    die("<h3 style='color:red'>Database connection failed: " . mysqli_connect_error() . "</h3>");
}
?>
