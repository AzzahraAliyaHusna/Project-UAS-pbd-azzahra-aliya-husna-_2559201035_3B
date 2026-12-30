<?php
$host = "localhost";
$user = "root";
$pass ="";
$db   = "db_ecooil_2559201035";

$koneksi = mysqli_connect($host, $user, $pass, $db);

if (!$koneksi) {
    die("Koneksi gagal: " . mysqli_connect_eror());
}