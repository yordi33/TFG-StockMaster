<?php
$conexion = mysqli_connect("localhost", "root", "", "stockmaster_db");
if (!$conexion) { die("Error de conexión: " . mysqli_connect_error()); }
?>