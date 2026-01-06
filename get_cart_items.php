<?php
session_start();
header('Content-Type: application/json');

$response = [
    'items' => isset($_SESSION['cart']) ? $_SESSION['cart'] : []
];

echo json_encode($response); 