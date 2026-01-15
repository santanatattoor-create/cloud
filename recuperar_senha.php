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
    <title>Recuperar Senha - Controle Operacional</title>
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
                <h1>Recuperar Senha</h1>
                <p>Digite seu usuário e email cadastrado</p>
            </div>

            <?php if (isset($_GET['erro'])): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($_GET['erro']); ?>
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['sucesso'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                Senha enviada com sucesso para seu email!
            </div>
            <?php endif; ?>

            <form action="/cloud/actions/recuperar_senha_action.php" method="POST" id="recuperarForm">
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
                    <label for="email">
                        <i class="fas fa-envelope"></i> Email
                    </label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        class="form-control" 
                        placeholder="Digite seu email cadastrado"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-paper-plane"></i> Enviar Senha
                </button>

                <div class="login-links">
                    <a href="/cloud/login.php" class="back-to-login">
                        <i class="fas fa-arrow-left"></i> Voltar ao Login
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
