<?php
// Iniciar sessão
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Tempo de inatividade em segundos (30 minutos)
define('TEMPO_INATIVIDADE', 1800);

// Verificar se está logado
function verificar_login() {
    if (!isset($_SESSION['usuario_logado']) || $_SESSION['usuario_logado'] !== true) {
        header("Location: login.php");
        exit();
    }
    
    // Verificar tempo de inatividade
    if (isset($_SESSION['ultimo_acesso'])) {
        $tempo_decorrido = time() - $_SESSION['ultimo_acesso'];
        
        if ($tempo_decorrido > TEMPO_INATIVIDADE) {
            session_unset();
            session_destroy();
            header("Location: login.php?timeout=1");
            exit();
        }
    }
    
    // Atualizar último acesso
    $_SESSION['ultimo_acesso'] = time();
}

// Verificar nível de acesso
function verificar_acesso($cargos_permitidos) {
    if (!isset($_SESSION['cargo']) || !in_array($_SESSION['cargo'], $cargos_permitidos)) {
        header("Location: dashboard.php?acesso_negado=1");
        exit();
    }
}

// Obter dados do usuário logado
function obter_usuario_logado() {
    return [
        'codigo' => $_SESSION['usuario_codigo'] ?? null,
        'nome_colete' => $_SESSION['nome_colete'] ?? '',
        'cargo' => $_SESSION['cargo'] ?? '',
        'regional_id' => $_SESSION['regional_id'] ?? null,
        'divisao_id' => $_SESSION['divisao_id'] ?? null,
        'comando_id' => $_SESSION['comando_id'] ?? null
    ];
}

// Verificar se é admin
function is_admin() {
    return isset($_SESSION['cargo']) && $_SESSION['cargo'] === 'admin';
}

// Verificar se é operacional
function is_operacional() {
    return isset($_SESSION['cargo']) && $_SESSION['cargo'] === 'Operacional';
}

// Verificar se é subdiretor
function is_subdiretor() {
    return isset($_SESSION['cargo']) && $_SESSION['cargo'] === 'Subdiretor';
}

// Verificar se é 01 caveira
function is_caveira() {
    return isset($_SESSION['cargo']) && $_SESSION['cargo'] === '01 Caveira';
}

// Verificar se é CMD operacional
function is_cmd_operacional() {
    return isset($_SESSION['cargo']) && $_SESSION['cargo'] === 'CMD Operacional';
}

// Verificar se tem permissão de visualização ampla (admin ou CMD operacional)
function tem_visao_ampla() {
    return is_admin() || is_cmd_operacional();
}

// Obter filtro de comando (para CMD operacional)
function obter_filtro_comando() {
    if (is_admin()) {
        // Admin vê tudo
        return ['tipo' => 'todos', 'comando_id' => null];
    }
    
    if (is_cmd_operacional()) {
        // CMD Operacional vê apenas seu comando
        return ['tipo' => 'comando', 'comando_id' => $_SESSION['comando_id'] ?? null];
    }
    
    if (is_operacional() || is_caveira()) {
        // Operacional e 01 Caveira veem apenas sua regional
        return ['tipo' => 'regional', 'regional_id' => $_SESSION['regional_id'] ?? null];
    }
    
    return ['tipo' => 'nenhum', 'comando_id' => null];
}
?>