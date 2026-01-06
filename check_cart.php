<?php
session_start();
header('Content-Type: application/json');

$response = [
    'hasItems' => isset($_SESSION['cart']) && !empty($_SESSION['cart'])
];

echo json_encode($response); 