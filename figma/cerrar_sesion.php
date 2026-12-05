<?php
session_start();
session_destroy();                    // borra la sesión: el usuario sale de su cuenta
header("Location: login.php?salir=1"); // y regresa al login, donde aparece el renglón de administrador
exit;
?>
