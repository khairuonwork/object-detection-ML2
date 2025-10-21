<?php
$host = "db";
$user = "root";
$pass = "root";
$db  = "objekyolo_db";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}
?>