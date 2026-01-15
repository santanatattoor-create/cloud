<?php
session_start();
require_once '../config/database.php';

// Verificar se o formulário foi enviado
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: /cloud/recuperar_senha.php");
    exit();
}

// Obter dados do formulário
$usuario = limpar_entrada($_POST['usuario']);
$email = limpar_entrada($_POST['email']);

// Validar campos
if (empty($usuario) || empty($email)) {
    header("Location: /cloud/recuperar_senha.php?erro=" . urlencode("Todos os campos são obrigatórios"));
    exit();
}

// Buscar usuário no banco de dados
$sql = "SELECT * FROM usuarios WHERE usuario = ? AND email = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $usuario, $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: /cloud/recuperar_senha.php?erro=" . urlencode("Usuário ou email não encontrado"));
    exit();
}

$usuario_data = $result->fetch_assoc();

// Gerar uma nova senha temporária de 8 caracteres
$nova_senha = substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 8);

// Atualizar senha no banco (usando usuario como chave única)
$senha_hash = gerar_hash_md5($nova_senha);
$sql_update = "UPDATE usuarios SET senha = ? WHERE usuario = ?";
$stmt_update = $conn->prepare($sql_update);
$stmt_update->bind_param("ss", $senha_hash, $usuario);
$stmt_update->execute();

// Enviar email com a nova senha
$enviado = @enviar_email_recuperacao($email, $usuario_data['nome_colete'], $usuario_data['usuario'], $nova_senha);

if ($enviado) {
    header("Location: /cloud/recuperar_senha.php?sucesso=1");
} else {
    // Reverter senha se o email não foi enviado (usando usuario como chave)
    $senha_antiga = $usuario_data['senha'];
    $sql_reverter = "UPDATE usuarios SET senha = ? WHERE usuario = ?";
    $stmt_reverter = $conn->prepare($sql_reverter);
    $stmt_reverter->bind_param("ss", $senha_antiga, $usuario);
    $stmt_reverter->execute();
    
    header("Location: /cloud/recuperar_senha.php?erro=" . urlencode("Erro ao enviar email. Configure o servidor SMTP no php.ini"));
}
exit();

/**
 * Função para enviar email de recuperação de senha
 */
function enviar_email_recuperacao($destinatario, $nome, $usuario_login, $senha) {
    // Configurações do email
    $remetente = "santanabassro@gmail.com";
    $assunto = "Recuperação de Senha - Controle Operacional";
    
    // Corpo do email em HTML
    $mensagem = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f4f4f4; }
            .header { background-color: #1a1f2e; color: white; padding: 20px; text-align: center; }
            .content { background-color: white; padding: 30px; margin-top: 20px; border-radius: 5px; }
            .senha-box { background-color: #e8f4f8; border-left: 4px solid #0066cc; padding: 15px; margin: 20px 0; }
            .senha { font-size: 24px; font-weight: bold; color: #0066cc; letter-spacing: 2px; }
            .footer { text-align: center; margin-top: 20px; font-size: 12px; color: #666; }
            .warning { background-color: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>🔐 Recuperação de Senha</h1>
                <p>Controle Operacional</p>
            </div>
            <div class='content'>
                <h2>Olá, {$nome}!</h2>
                <p>Você solicitou a recuperação de senha para o sistema Controle Operacional.</p>
                
                <div class='senha-box'>
                    <p style='margin: 0; font-size: 14px;'>Sua nova senha temporária é:</p>
                    <p class='senha'>{$senha}</p>
                </div>
                
                <div class='warning'>
                    <p style='margin: 0;'><strong>⚠️ Importante:</strong></p>
                    <ul style='margin: 10px 0;'>
                        <li>Esta é uma senha temporária gerada automaticamente</li>
                        <li>Recomendamos que você altere esta senha após o login</li>
                        <li>Acesse: Sistema → Trocar Senha</li>
                        <li>Se você não solicitou esta recuperação, entre em contato com o administrador</li>
                    </ul>
                </div>
                
                <p>Para acessar o sistema, utilize:</p>
                <ul>
                    <li><strong>Usuário:</strong> {$usuario_login}</li>
                    <li><strong>Senha:</strong> {$senha}</li>
                </ul>
                
                <p style='margin-top: 30px;'>
                    <a href='http://seudominio.com/cloud/login.php' style='background-color: #0066cc; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block;'>
                        Acessar Sistema
                    </a>
                </p>
            </div>
            <div class='footer'>
                <p>Este é um email automático, não responda.</p>
                <p>Controle Operacional © " . date('Y') . "</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    // Headers do email
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8" . "\r\n";
    $headers .= "From: Controle Operacional <{$remetente}>" . "\r\n";
    $headers .= "Reply-To: {$remetente}" . "\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();
    
    // Tentar enviar email (suprimir warnings)
    return @mail($destinatario, $assunto, $mensagem, $headers);
}
?>
