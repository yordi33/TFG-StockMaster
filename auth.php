<?php
include 'db.php';
session_start();

// REGISTRO
if (isset($_POST['register'])) {
    $email = mysqli_real_escape_string($conexion, $_POST['email']);
    $pass = mysqli_real_escape_string($conexion, $_POST['password']);
    $query = "INSERT INTO usuarios (email, password) VALUES ('$email', '$pass')";
    if (mysqli_query($conexion, $query)) {
        echo "<script>alert('Cuenta creada. Ahora inicia sesión.'); window.location='login.html';</script>";
    }
}

// LOGIN
if (isset($_POST['login'])) {
    $email = mysqli_real_escape_string($conexion, $_POST['email']);
    $pass = $_POST['password'];
    $query = "SELECT * FROM usuarios WHERE email='$email' AND password='$pass'";
    $res = mysqli_query($conexion, $query);
    if (mysqli_num_rows($res) > 0) {
        $_SESSION['user'] = $email;
        header("Location: gestion.php");
    } else {
        echo "<script>alert('Error: Datos incorrectos'); window.location='login.html';</script>";
    }
}
?>