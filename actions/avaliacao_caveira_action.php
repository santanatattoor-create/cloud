<?php
session_start();
require_once '../config/database.php';
require_once '../includes/session.php';

// Verificar se está logado
verificar_login();

// Verificar se é admin
if (!is_admin()) {
    header("Location: /cloud/pages/dashboard.php?erro=" . urlencode("Acesso negado"));
    exit();
}

$acao = isset($_GET['acao']) ? $_GET['acao'] : (isset($_POST['acao']) ? $_POST['acao'] : '');

switch ($acao) {
    case 'cadastrar':
        cadastrarAvaliacao();
        break;
    case 'excluir':
        excluirAvaliacao();
        break;
    default:
        header("Location: /cloud/pages/avaliacoes_caveira.php?erro=" . urlencode("Ação inválida"));
        exit();
}

function cadastrarAvaliacao() {
    global $conn;
    
    $regional_codigo = intval($_POST['regional_id']); // O form envia como regional_id mas salvamos como codigo
    $periodo_inicio = limpar_entrada($_POST['periodo_inicio']);
    $periodo_fim = limpar_entrada($_POST['periodo_fim']);
    $semestre = limpar_entrada($_POST['semestre']);
    
    // Validar
    if (empty($regional_codigo) || empty($periodo_inicio) || empty($periodo_fim) || empty($semestre)) {
        header("Location: /cloud/pages/avaliacoes_caveira.php?erro=" . urlencode("Preencha todos os campos"));
        exit();
    }
    
    // Verificar se já existe avaliação para esse período
    $sql_check = "SELECT id FROM avaliacoes_semestrais 
                  WHERE regional_codigo = ? 
                  AND ((periodo_inicio BETWEEN ? AND ?) 
                       OR (periodo_fim BETWEEN ? AND ?))";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("issss", $regional_codigo, $periodo_inicio, $periodo_fim, $periodo_inicio, $periodo_fim);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    
    if ($result_check->num_rows > 0) {
        header("Location: /cloud/pages/avaliacoes_caveira.php?erro=" . urlencode("Já existe uma avaliação para este período nesta regional"));
        exit();
    }
    
    // Inserir
    $sql = "INSERT INTO avaliacoes_semestrais (regional_codigo, periodo_inicio, periodo_fim, semestre, status) 
            VALUES (?, ?, ?, ?, 'em_andamento')";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isss", $regional_codigo, $periodo_inicio, $periodo_fim, $semestre);
    
    if ($stmt->execute()) {
        header("Location: /cloud/pages/avaliacoes_caveira.php?sucesso=1");
    } else {
        header("Location: /cloud/pages/avaliacoes_caveira.php?erro=" . urlencode("Erro ao cadastrar avaliação"));
    }
    exit();
}

function excluirAvaliacao() {
    global $conn;
    
    $avaliacao_id = intval($_GET['avaliacao_id']);
    
    if ($avaliacao_id <= 0) {
        header("Location: /cloud/pages/avaliacoes_caveira.php?erro=" . urlencode("ID inválido"));
        exit();
    }
    
    // Excluir (CASCADE vai remover eventos e presenças automaticamente)
    $sql = "DELETE FROM avaliacoes_semestrais WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $avaliacao_id);
    
    if ($stmt->execute()) {
        header("Location: /cloud/pages/avaliacoes_caveira.php?sucesso=3");
    } else {
        header("Location: /cloud/pages/avaliacoes_caveira.php?erro=" . urlencode("Erro ao excluir avaliação"));
    }
    exit();
}
?>
