<?php
$host = "localhost";
$user = "root";
$pwd = "";
$schema = "fraude_fiscal";


try {
    $mysqli = new mysqli($host, $user, $pwd, $schema);
    $mysqli->set_charset("utf8mb4");
} catch (mysqli_sql_exception $e) {
    die("Erreur de connexion MySQLi : " . $e->getMessage());
}