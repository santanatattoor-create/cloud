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
$nova_senha = substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%'), 0, 10);

// Atualizar senha no banco
$senha_hash = gerar_hash_md5($nova_senha);
$sql_update = "UPDATE usuarios SET senha = ? WHERE codigo = ?";
$stmt_update = $conn->prepare($sql_update);
$stmt_update->bind_param("si", $senha_hash, $usuario_data['codigo']);
$stmt_update->execute();

// Enviar email com a nova senha
$enviado = enviar_email_smtp($email, $usuario_data['nome_colete'], $usuario, $nova_senha);

if ($enviado) {
    header("Location: /cloud/recuperar_senha.php?sucesso=1");
} else {
    // Reverter senha se o email não foi enviado
    $senha_antiga = $usuario_data['senha'];
    $sql_reverter = "UPDATE usuarios SET senha = ? WHERE codigo = ?";
    $stmt_reverter = $conn->prepare($sql_reverter);
    $stmt_reverter->bind_param("si", $senha_antiga, $usuario_data['codigo']);
    $stmt_reverter->execute();
    
    header("Location: /cloud/recuperar_senha.php?erro=" . urlencode("Erro ao enviar email. Verifique as configurações SMTP."));
}
exit();

/**
 * Função para enviar email via SMTP (Gmail)
 */
function enviar_email_smtp($destinatario, $nome, $usuario_login, $senha) {
    // Configurações SMTP do Gmail
    $smtp_host = 'smtp.gmail.com';
    $smtp_port = 587; // ou 465 para SSL
    $smtp_user = 'santanabassro@gmail.com';
    $smtp_pass = 'SUA_SENHA_DE_APP_AQUI'; // Usar senha de app do Gmail
    $smtp_from = 'santanabassro@gmail.com';
    $smtp_from_name = 'Controle Operacional';
    
    // Corpo do email em HTML
    $assunto = "Recuperacao de Senha - Controle Operacional";
    $mensagem = construir_mensagem_html($nome, $usuario_login, $senha);
    
    // Tentar enviar via SMTP usando sockets
    try {
        $boundary = md5(time());
        
        // Cabeçalhos do email
        $headers = "From: {$smtp_from_name} <{$smtp_from}>\r\n";
        $headers .= "Reply-To: {$smtp_from}\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: multipart/alternative; boundary=\"{$boundary}\"\r\n";
        $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
        
        // Corpo do email com fallback de texto
        $body = "--{$boundary}\r\n";
        $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $body .= "Content-Transfer-Encoding: 7bit\r\n\r\n";
        $body .= "Olá {$nome},\n\n";
        $body .= "Sua nova senha temporária é: {$senha}\n\n";
        $body .= "Usuário: {$usuario_login}\n";
        $body .= "Recomendamos que você altere esta senha após o login.\n\n";
        $body .= "Controle Operacional\n";
        $body .= "--{$boundary}\r\n";
        $body .= "Content-Type: text/html; charset=UTF-8\r\n";
        $body .= "Content-Transfer-Encoding: 7bit\r\n\r\n";
        $body .= $mensagem . "\r\n";
        $body .= "--{$boundary}--";
        
        // Usar função mail() do PHP com configurações SMTP do php.ini
        return mail($destinatario, $assunto, $body, $headers);
        
    } catch (Exception $e) {
        error_log("Erro ao enviar email: " . $e->getMessage());
        return false;
    }
}

/**
 * Construir mensagem HTML do email
 */
function construir_mensagem_html($nome, $usuario, $senha) {
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <style>
            body { 
                font-family: Arial, sans-serif; 
                line-height: 1.6; 
                color: #333; 
                margin: 0;
                padding: 0;
                background-color: #f4f4f4;
            }
            .container { 
                max-width: 600px; 
                margin: 20px auto; 
                background-color: #ffffff;
            }
            .header { 
                background: linear-gradient(135deg, #1a1f2e 0%, #2d3748 100%);
                color: white; 
                padding: 30px 20px; 
                text-align: center;
            }
            .header h1 {
                margin: 0;
                font-size: 28px;
            }
            .content { 
                padding: 30px; 
            }
            .senha-box { 
                background-color: #e8f4f8; 
                border-left: 4px solid #0066cc; 
                padding: 20px; 
                margin: 20px 0;
                border-radius: 4px;
            }
            .senha { 
                font-size: 32px; 
                font-weight: bold; 
                color: #0066cc; 
                letter-spacing: 3px;
                text-align: center;
                margin: 10px 0;
                font-family: 'Courier New', monospace;
            }
            .warning { 
                background-color: #fff3cd; 
                border-left: 4px solid #ffc107; 
                padding: 15px; 
                margin: 20px 0;
                border-radius: 4px;
            }
            .warning ul {
                margin: 10px 0;
                padding-left: 20px;
            }
            .credentials {
                background-color: #f8f9fa;
                padding: 15px;
                border-radius: 4px;
                margin: 20px 0;
            }
            .credentials p {
                margin: 5px 0;
            }
            .btn {
                display: inline-block;
                background-color: #0066cc;
                color: white !important;
                padding: 15px 40px;
                text-decoration: none;
                border-radius: 5px;
                margin: 20px 0;
                font-weight: bold;
            }
            .footer { 
                text-align: center; 
                padding: 20px;
                font-size: 12px; 
                color: #666;
                border-top: 1px solid #e0e0e0;
            }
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
                    <p style='margin: 0; font-size: 14px; text-align: center;'>Sua nova senha temporária é:</p>
                    <p class='senha'>{$senha}</p>
                </div>
                
                <div class='credentials'>
                    <p><strong>📋 Dados de Acesso:</strong></p>
                    <p><strong>Usuário:</strong> {$usuario}</p>
                    <p><strong>Senha:</strong> {$senha}</p>
                </div>
                
                <div class='warning'>
                    <p style='margin: 0;'><strong>⚠️ Importante:</strong></p>
                    <ul>
                        <li>Esta é uma senha temporária gerada automaticamente</li>
                        <li><strong>Recomendamos fortemente</strong> que você altere esta senha após o primeiro login</li>
                        <li>Para alterar: acesse Sistema → Trocar Senha</li>
                        <li>Se você não solicitou esta recuperação, entre em contato com o administrador imediatamente</li>
                    </ul>
                </div>
                
                <div style='text-align: center;'>
                    <a href='http://localhost/cloud/login.php' class='btn'>
                        Acessar Sistema
                    </a>
                </div>
            </div>
            <div class='footer'>
                <p>Este é um email automático, não responda.</p>
                <p><strong>Controle Operacional</strong> © " . date('Y') . "</p>
                <p style='margin-top: 10px; font-size: 11px;'>
                    Em caso de dúvidas, entre em contato com o administrador do sistema.
                </p>
            </div>
        </div>
    </body>
    </html>
    ";
}
?>
