<?php
require_once __DIR__ . '/../includes/session.php';
verificar_login();
$usuario = obter_usuario_logado();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Controle Operacional</title>
    <link rel="stylesheet" href="/cloud/assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="wrapper">
        <!-- Menu Lateral -->
        <nav id="sidebar" class="sidebar">
            <div class="sidebar-header">
                <img src="/cloud/assets/images/logo.jpg" alt="Logo" class="logo">
                <h3>Controle Operacional</h3>
                <div class="user-info">
                    <i class="fas fa-user-circle"></i>
                    <div>
                        <strong><?php echo htmlspecialchars($usuario['nome_colete']); ?></strong>
                        <small><?php echo htmlspecialchars($usuario['cargo']); ?></small>
                    </div>
                </div>
            </div>

            <ul class="menu-list">
                <li>
                    <a href="/cloud/dashboard.php">
                        <i class="fas fa-home"></i> Dashboard
                    </a>
                </li>

                <?php if (is_admin() || is_cmd_operacional() || is_operacional()): ?>
                <li>
                    <a href="/cloud/pages/usuarios.php">
                        <i class="fas fa-users"></i> Usuários
                    </a>
                </li>
                <?php endif; ?>

                <?php if (is_admin()): ?>
                <li>
                    <a href="/cloud/pages/comandos.php">
                        <i class="fas fa-shield-alt"></i> Comandos
                    </a>
                </li>
                <?php endif; ?>

                <?php if (is_admin() || is_cmd_operacional()): ?>
                <li>
                    <a href="/cloud/pages/regionais.php">
                        <i class="fas fa-map-marked-alt"></i> Regionais
                    </a>
                </li>
                <?php endif; ?>

                <?php if (is_admin() || is_cmd_operacional() || is_operacional()): ?>
                <li>
                    <a href="/cloud/pages/divisoes.php">
                        <i class="fas fa-sitemap"></i> Divisões
                    </a>
                </li>
                <?php endif; ?>

                <?php if (is_admin() || is_cmd_operacional() || is_operacional() || is_caveira()): ?>
                <li>
                    <a href="/cloud/pages/caveiras.php">
                        <i class="fas fa-user-secret"></i> Equipe Caveira
                    </a>
                </li>
                <li>
                    <a href="/cloud/pages/avaliacoes_caveira.php">
                        <i class="fas fa-skull"></i> Avaliação Caveiras
                    </a>
                </li>
                <?php endif; ?>

                <?php if (is_admin() || is_cmd_operacional() || is_operacional() || is_subdiretor()): ?>
                <li>
                    <a href="/cloud/pages/insights.php">
                        <i class="fas fa-chart-line"></i> Insights
                    </a>
                </li>
                <?php endif; ?>

                <?php if (is_admin() || is_cmd_operacional() || is_operacional()): ?>
                <li>
                    <a href="/cloud/pages/reunioes_operacionais.php">
                        <i class="fas fa-handshake"></i> Reuniões Operacionais
                    </a>
                </li>
                <?php endif; ?>

                <li>
                    <a href="/cloud/pages/relatorios.php">
                        <i class="fas fa-file-alt"></i> Relatórios
                    </a>
                </li>

                <li>
                    <a href="/cloud/actions/logout_action.php" class="logout-link">
                        <i class="fas fa-sign-out-alt"></i> Sair
                    </a>
                </li>
            </ul>
        </nav>

        <!-- Conteúdo Principal -->
        <div id="content">
            <!-- Barra Superior -->
            <nav class="navbar">
                <button type="button" id="sidebarCollapse" class="btn-menu">
                    <i class="fas fa-bars"></i>
                </button>
                <h2 class="page-title"><?php echo isset($page_title) ? $page_title : 'Sistema'; ?></h2>
            </nav>

            <div class="container-fluid">
                <?php if (isset($_GET['sucesso'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($_GET['sucesso']); ?>
                </div>
                <?php endif; ?>

                <?php if (isset($_GET['erro'])): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($_GET['erro']); ?>
                </div>
                <?php endif; ?>

                <?php if (isset($_GET['acesso_negado'])): ?>
                <div class="alert alert-error">
                    <i class="fas fa-ban"></i> Você não tem permissão para acessar esta página.
                </div>
                <?php endif; ?>

                <?php if (isset($_GET['timeout'])): ?>
                <div class="alert alert-error">
                    <i class="fas fa-clock"></i> Sessão expirada por inatividade.
                </div>
                <?php endif; ?>
