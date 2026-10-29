<?php
session_start();
session_destroy(); // Esto borra la sesión de la memoria
header("Location: index.php"); // Te regresa al login en blanco
exit();
?>
