<?php
session_start();

// Verificar se tem dados temporários (veio do login)
if (!isset($_SESSION['temp_usuario_codigo'])) {
    header("Location: /cloud/login.php");
    exit();
}

$usuario_nome = $_SESSION['temp_usuario_nome'] ?? 'Usuário';
$usuario_login = $_SESSION['temp_usuario_login'] ?? '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trocar Senha - Controle Operacional</title>
    <link rel="stylesheet" href="/cloud/assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <div class="login-logo">
                    <img src="/cloud/assets/images/logo.jpg" alt="Logo" onerror="this.style.display='none'">
                </div>
                <h1>Trocar Senha</h1>
                <p>Primeiro Acesso</p>
            </div>

            <div class="alert alert-warning" style="margin-bottom: 20px;">
                <i class="fas fa-exclamation-triangle"></i>
                <div>
                    <strong>Olá, <?php echo htmlspecialchars($usuario_nome); ?>!</strong><br>
                    Por segurança, você precisa trocar sua senha no primeiro acesso.
                </div>
            </div>

            <?php if (isset($_GET['erro'])): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($_GET['erro']); ?>
            </div>
            <?php endif; ?>

            <form action="/cloud/actions/trocar_senha_action.php" method="POST" id="formTrocarSenha" onsubmit="return validarSenhas()">
                <div class="form-group">
                    <label for="senha_atual">
                        <i class="fas fa-lock"></i> Senha Atual
                    </label>
                    <input 
                        type="password" 
                        id="senha_atual" 
                        name="senha_atual" 
                        class="form-control" 
                        placeholder="Digite sua senha atual"
                        required
                        autofocus
                    >
                </div>

                <div class="form-group">
                    <label for="senha_nova">
                        <i class="fas fa-key"></i> Nova Senha
                    </label>
                    <input 
                        type="password" 
                        id="senha_nova" 
                        name="senha_nova" 
                        class="form-control" 
                        placeholder="Digite sua nova senha"
                        required
                        minlength="6"
                    >
                    <small style="color: var(--text-secondary);">Mínimo de 6 caracteres</small>
                </div>

                <div class="form-group">
                    <label for="senha_confirma">
                        <i class="fas fa-check-circle"></i> Confirmar Nova Senha
                    </label>
                    <input 
                        type="password" 
                        id="senha_confirma" 
                        name="senha_confirma" 
                        class="form-control" 
                        placeholder="Confirme sua nova senha"
                        required
                        minlength="6"
                    >
                </div>

                <div style="display: flex; gap: 10px; flex-direction: column;">
                    <button type="submit" class="btn btn-success" style="width: 100%;">
                        <i class="fas fa-save"></i> Alterar Senha e Entrar
                    </button>
                    
                    <a href="/cloud/actions/cancelar_troca_senha.php" class="btn btn-secondary" style="width: 100%; justify-content: center; text-decoration: none;">
                        <i class="fas fa-times"></i> Cancelar e Voltar ao Login
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
        function validarSenhas() {
            const senhaNova = document.getElementById('senha_nova').value;
            const senhaConfirma = document.getElementById('senha_confirma').value;
            
            if (senhaNova !== senhaConfirma) {
                alert('A nova senha e a confirmação não coincidem!');
                return false;
            }
            
            if (senhaNova.length < 6) {
                alert('A nova senha deve ter no mínimo 6 caracteres!');
                return false;
            }
            
            return true;
        }

        // Remover mensagens após 5 segundos
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                if (!alert.classList.contains('alert-warning')) {
                    alert.style.opacity = '0';
                    setTimeout(() => alert.remove(), 300);
                }
            });
        }, 5000);
    </script>
</body>
</html>