<?php
session_start();

// Verificar si el usuario está logueado
if (!isset($_SESSION['user_id'])) {
    header("Location: dashboard/login_adm.php");
    exit();
}

// Verificar si el usuario tiene rol de administrador
if ($_SESSION['rol'] !== 'admin') {
    header("Location: dashboard/index.php");
    exit();
}
?> 