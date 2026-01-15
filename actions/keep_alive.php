<?php
session_start();

// Atualizar timestamp de último acesso
if (isset($_SESSION['usuario_logado']) && $_SESSION['usuario_logado'] === true) {
    $_SESSION['ultimo_acesso'] = time();
    echo json_encode(['status' => 'success']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Não autenticado']);
}
?>