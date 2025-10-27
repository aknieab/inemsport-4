<?php
session_start();

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html"); // Redirigir al login si no hay sesión
    exit();
}

// El usuario está autenticado
echo "Bienvenido, " . htmlspecialchars($_SESSION['username']);
?>