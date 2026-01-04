<?php
require_once 'includes/db.php';

$result = $conn->query("SELECT username, password FROM users WHERE username='admin'");
$row = $result->fetch_assoc();

var_dump($row);