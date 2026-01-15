<?php
session_start();
require_once '../config/database.php';

// Verificar se tem dados temporários
if (!isset($_SESSION['temp_usuario_codigo'])) {
    header("Location: /cloud/login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario_codigo = $_SESSION['temp_usuario_codigo'];
    $senha_atual = $_POST['senha_atual'];
    $senha_nova = $_POST['senha_nova'];
    $senha_confirma = $_POST['senha_confirma'];
    
    // Validar campos
    if (empty($senha_atual) || empty($senha_nova) || empty($senha_confirma)) {
        header("Location: /cloud/trocar_senha.php?erro=" . urlencode("Preencha todos os campos"));
        exit();
    }
    
    // Verificar se as senhas coincidem
    if ($senha_nova !== $senha_confirma) {
        header("Location: /cloud/trocar_senha.php?erro=" . urlencode("A nova senha e a confirmação não coincidem"));
        exit();
    }
    
    // Verificar tamanho mínimo
    if (strlen($senha_nova) < 6) {
        header("Location: /cloud/trocar_senha.php?erro=" . urlencode("A nova senha deve ter no mínimo 6 caracteres"));
        exit();
    }
    
    // Verificar senha atual
    $senha_atual_hash = md5($senha_atual);
    $sql_check = "SELECT * FROM usuarios WHERE codigo = ? AND senha = ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("is", $usuario_codigo, $senha_atual_hash);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    
    if ($result_check->num_rows === 0) {
        header("Location: /cloud/trocar_senha.php?erro=" . urlencode("Senha atual incorreta"));
        exit();
    }
    
    // Atualizar senha e marcar primeira_senha como 0
    $senha_nova_hash = md5($senha_nova);
    $sql_update = "UPDATE usuarios SET senha = ?, primeira_senha = 0 WHERE codigo = ?";
    $stmt_update = $conn->prepare($sql_update);
    $stmt_update->bind_param("si", $senha_nova_hash, $usuario_codigo);
    
    if ($stmt_update->execute()) {
        // Buscar dados completos do usuário para criar sessão
        $sql_user = "SELECT u.*, r.nome_regional, d.nome_divisao, c.comando 
                     FROM usuarios u
                     LEFT JOIN regionais r ON u.regional_id = r.codigo
                     LEFT JOIN divisoes d ON u.divisao_id = d.codigo
                     LEFT JOIN comandos c ON u.comando_id = c.codigo
                     WHERE u.codigo = ?";
        $stmt_user = $conn->prepare($sql_user);
        $stmt_user->bind_param("i", $usuario_codigo);
        $stmt_user->execute();
        $result_user = $stmt_user->get_result();
        $user = $result_user->fetch_assoc();
        
        // Limpar dados temporários
        unset($_SESSION['temp_usuario_codigo']);
        unset($_SESSION['temp_usuario_nome']);
        unset($_SESSION['temp_usuario_login']);
        
        // Criar sessão completa
        $_SESSION['usuario_logado'] = true;
        $_SESSION['usuario_codigo'] = $user['codigo'];
        $_SESSION['nome_colete'] = $user['nome_colete'];
        $_SESSION['cargo'] = $user['cargo'];
        $_SESSION['regional_id'] = $user['regional_id'];
        $_SESSION['divisao_id'] = $user['divisao_id'];
        $_SESSION['comando_id'] = $user['comando_id'];
        $_SESSION['ultimo_acesso'] = time();
        
        // Redirecionar para dashboard com mensagem de sucesso
        header("Location: /cloud/dashboard.php?sucesso=" . urlencode("Senha alterada com sucesso! Bem-vindo ao sistema."));
        exit();
    } else {
        header("Location: /cloud/trocar_senha.php?erro=" . urlencode("Erro ao alterar senha. Tente novamente."));
        exit();
    }
} else {
    header("Location: /cloud/trocar_senha.php");
    exit();
}
?>