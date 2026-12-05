<?php
session_start();
session_destroy();               // borra la sesión: el usuario sale de su cuenta
header("Location: login.php");   // y regresa al login
?>
