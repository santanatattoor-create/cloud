<?php
session_start();

// Se já estiver logado, redirecionar para dashboard
if (isset($_SESSION['usuario_logado']) && $_SESSION['usuario_logado'] === true) {
    header("Location: /cloud/dashboard.php");
    exit();
}

require_once 'config/database.php';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Controle Operacional</title>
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
                <h1>Controle Operacional</h1>
                <p>Sistema de Gestão e Controle</p>
            </div>

            <?php if (isset($_GET['erro'])): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($_GET['erro']); ?>
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['timeout'])): ?>
            <div class="alert alert-warning">
                <i class="fas fa-clock"></i>
                Sessão expirada por inatividade. Faça login novamente.
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['logout'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                Logout realizado com sucesso!
            </div>
            <?php endif; ?>

            <form action="/cloud/actions/login_action.php" method="POST" id="loginForm">
                <div class="form-group">
                    <label for="usuario">
                        <i class="fas fa-user"></i> Usuário
                    </label>
                    <input 
                        type="text" 
                        id="usuario" 
                        name="usuario" 
                        class="form-control" 
                        placeholder="Digite seu usuário"
                        required
                        autofocus
                    >
                </div>

                <div class="form-group">
                    <label for="senha">
                        <i class="fas fa-lock"></i> Senha
                    </label>
                    <input 
                        type="password" 
                        id="senha" 
                        name="senha" 
                        class="form-control" 
                        placeholder="Digite sua senha"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-sign-in-alt"></i> Entrar
                </button>

                <div class="login-links">
                    <a href="/cloud/recuperar_senha.php" class="forgot-password">
                        <i class="fas fa-key"></i> Esqueci minha senha
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Remover mensagens após 5 segundos
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            });
        }, 5000);
    </script>
</body>
</html>