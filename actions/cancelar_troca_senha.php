<?php
session_start();

// Limpar dados temporários
unset($_SESSION['temp_usuario_codigo']);
unset($_SESSION['temp_usuario_nome']);
unset($_SESSION['temp_usuario_login']);

// Destruir toda a sessão
session_destroy();

// Redirecionar para login
header("Location: /cloud/login.php");
exit();
?>