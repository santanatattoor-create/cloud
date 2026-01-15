<?php
session_start();
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = limpar_entrada($_POST['usuario']);
    $senha = $_POST['senha'];
    
    // Validar campos
    if (empty($usuario) || empty($senha)) {
        header("Location: /cloud/login.php?erro=" . urlencode("Preencha todos os campos"));
        exit();
    }
    
    // Gerar hash MD5 da senha
    $senha_hash = md5($senha);
    
    // Buscar usuário no banco (incluindo campo primeira_senha)
    $sql = "SELECT u.*, r.nome_regional, d.nome_divisao, c.comando 
            FROM usuarios u
            LEFT JOIN regionais r ON u.regional_id = r.codigo
            LEFT JOIN divisoes d ON u.divisao_id = d.codigo
            LEFT JOIN comandos c ON u.comando_id = c.codigo
            WHERE u.usuario = ? AND u.senha = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $usuario, $senha_hash);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        // Verificar se é primeira senha (precisa trocar)
        if ($user['primeira_senha'] == 1) {
            // Guardar dados temporários na sessão
            $_SESSION['temp_usuario_codigo'] = $user['codigo'];
            $_SESSION['temp_usuario_nome'] = $user['nome_colete'];
            $_SESSION['temp_usuario_login'] = $user['usuario'];
            
            // Redirecionar para página de troca de senha
            header("Location: /cloud/trocar_senha.php");
            exit();
        }
        
        // Login normal - criar sessão completa
        $_SESSION['usuario_logado'] = true;
        $_SESSION['usuario_codigo'] = $user['codigo'];
        $_SESSION['nome_colete'] = $user['nome_colete'];
        $_SESSION['cargo'] = $user['cargo'];
        $_SESSION['regional_id'] = $user['regional_id'];
        $_SESSION['divisao_id'] = $user['divisao_id'];
        $_SESSION['comando_id'] = $user['comando_id'];
        $_SESSION['ultimo_acesso'] = time();
        
        // Redirecionar para dashboard
        header("Location: /cloud/dashboard.php");
        exit();
    } else {
        header("Location: /cloud/login.php?erro=" . urlencode("Usuário ou senha incorretos"));
        exit();
    }
} else {
    header("Location: /cloud/login.php");
    exit();
}
?>