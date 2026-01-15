<?php
session_start();
require_once '../config/database.php';
require_once '../includes/session.php';

verificar_login();
verificar_acesso(['admin']);

$acao = $_REQUEST['acao'] ?? '';

switch ($acao) {
    case 'cadastrar':
        cadastrarRegional();
        break;
    case 'editar':
        editarRegional();
        break;
    case 'excluir':
        excluirRegional();
        break;
    default:
        header("Location: /cloud/pages/regionais.php?erro=" . urlencode("Ação inválida"));
        exit();
}

function cadastrarRegional() {
    global $conn;
    
    $nome_regional = limpar_entrada($_POST['nome_regional']);
    $comando_id = intval($_POST['comando_id']);
    $diretor = limpar_entrada($_POST['diretor'] ?? '');
    $telefone_diretor = limpar_entrada($_POST['telefone_diretor'] ?? '');
    
    if (empty($nome_regional) || $comando_id <= 0) {
        header("Location: /cloud/pages/regionais.php?erro=" . urlencode("Preencha todos os campos obrigatórios"));
        exit();
    }
    
    $sql_check = "SELECT codigo FROM regionais WHERE nome_regional = ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("s", $nome_regional);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    
    if ($result_check->num_rows > 0) {
        header("Location: /cloud/pages/regionais.php?erro=" . urlencode("Esta regional já está cadastrada"));
        exit();
    }
    
    $sql = "INSERT INTO regionais (nome_regional, comando_id, diretor, telefone_diretor) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("siss", $nome_regional, $comando_id, $diretor, $telefone_diretor);
    
    if ($stmt->execute()) {
        header("Location: /cloud/pages/regionais.php?sucesso=" . urlencode("Regional cadastrada com sucesso"));
    } else {
        header("Location: /cloud/pages/regionais.php?erro=" . urlencode("Erro ao cadastrar regional"));
    }
    exit();
}

function editarRegional() {
    global $conn;
    
    $codigo = intval($_POST['codigo']);
    $nome_regional = limpar_entrada($_POST['nome_regional']);
    $comando_id = intval($_POST['comando_id']);
    $diretor = limpar_entrada($_POST['diretor'] ?? '');
    $telefone_diretor = limpar_entrada($_POST['telefone_diretor'] ?? '');
    
    if (empty($nome_regional) || $comando_id <= 0 || $codigo <= 0) {
        header("Location: /cloud/pages/regionais.php?erro=" . urlencode("Dados inválidos"));
        exit();
    }
    
    $sql_check = "SELECT codigo FROM regionais WHERE nome_regional = ? AND codigo != ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("si", $nome_regional, $codigo);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    
    if ($result_check->num_rows > 0) {
        header("Location: /cloud/pages/regionais.php?erro=" . urlencode("Já existe outra regional com este nome"));
        exit();
    }
    
    $sql = "UPDATE regionais SET nome_regional = ?, comando_id = ?, diretor = ?, telefone_diretor = ? WHERE codigo = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sissi", $nome_regional, $comando_id, $diretor, $telefone_diretor, $codigo);
    
    if ($stmt->execute()) {
        $sql_update_divisoes = "UPDATE divisoes SET comando_id = ? WHERE regional_id = ?";
        $stmt_update = $conn->prepare($sql_update_divisoes);
        $stmt_update->bind_param("ii", $comando_id, $codigo);
        $stmt_update->execute();
        
        header("Location: /cloud/pages/regionais.php?sucesso=" . urlencode("Regional atualizada com sucesso"));
    } else {
        header("Location: /cloud/pages/regionais.php?erro=" . urlencode("Erro ao atualizar regional"));
    }
    exit();
}

function excluirRegional() {
    global $conn;
    
    $codigo = intval($_GET['codigo']);
    
    if ($codigo <= 0) {
        header("Location: /cloud/pages/regionais.php?erro=" . urlencode("Código inválido"));
        exit();
    }
    
    $sql_check = "SELECT codigo FROM divisoes WHERE regional_id = ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("i", $codigo);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    
    if ($result_check->num_rows > 0) {
        header("Location: /cloud/pages/regionais.php?erro=" . urlencode("Não é possível excluir. Existem divisões vinculadas a esta regional"));
        exit();
    }
    
    $sql = "DELETE FROM regionais WHERE codigo = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $codigo);
    
    if ($stmt->execute()) {
        header("Location: /cloud/pages/regionais.php?sucesso=" . urlencode("Regional excluída com sucesso"));
    } else {
        header("Location: /cloud/pages/regionais.php?erro=" . urlencode("Erro ao excluir regional"));
    }
    exit();
}
?>
