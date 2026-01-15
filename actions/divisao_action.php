<?php
session_start();
require_once '../config/database.php';
require_once '../includes/session.php';

verificar_login();
verificar_acesso(['admin', 'Operacional']);

$acao = $_REQUEST['acao'] ?? '';

switch ($acao) {
    case 'cadastrar':
        cadastrarDivisao();
        break;
    case 'editar':
        editarDivisao();
        break;
    case 'excluir':
        excluirDivisao();
        break;
    default:
        header("Location: /cloud/pages/divisoes.php?erro=" . urlencode("Ação inválida"));
        exit();
}

function cadastrarDivisao() {
    global $conn;
    
    $nome_divisao = limpar_entrada($_POST['nome_divisao']);
    $regional_id = intval($_POST['regional_id']);
    $comando_id = intval($_POST['comando_id']);
    
    if (empty($nome_divisao) || $regional_id <= 0 || $comando_id <= 0) {
        header("Location: /cloud/pages/divisoes.php?erro=" . urlencode("Preencha todos os campos"));
        exit();
    }
    
    if (is_operacional()) {
        $usuario = obter_usuario_logado();
        if ($regional_id != $usuario['regional_id']) {
            header("Location: /cloud/pages/divisoes.php?erro=" . urlencode("Você só pode cadastrar divisões para sua regional"));
            exit();
        }
    }
    
    $sql_check = "SELECT codigo FROM divisoes WHERE nome_divisao = ? AND regional_id = ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("si", $nome_divisao, $regional_id);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    
    if ($result_check->num_rows > 0) {
        header("Location: /cloud/pages/divisoes.php?erro=" . urlencode("Esta divisão já está cadastrada nesta regional"));
        exit();
    }
    
    $sql = "INSERT INTO divisoes (nome_divisao, regional_id, comando_id) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sii", $nome_divisao, $regional_id, $comando_id);
    
    if ($stmt->execute()) {
        header("Location: /cloud/pages/divisoes.php?sucesso=" . urlencode("Divisão cadastrada com sucesso"));
    } else {
        header("Location: /cloud/pages/divisoes.php?erro=" . urlencode("Erro ao cadastrar divisão"));
    }
    exit();
}

function editarDivisao() {
    global $conn;
    
    $codigo = intval($_POST['codigo']);
    $nome_divisao = limpar_entrada($_POST['nome_divisao']);
    $regional_id = intval($_POST['regional_id']);
    $comando_id = intval($_POST['comando_id']);
    
    if (empty($nome_divisao) || $regional_id <= 0 || $comando_id <= 0 || $codigo <= 0) {
        header("Location: /cloud/pages/divisoes.php?erro=" . urlencode("Dados inválidos"));
        exit();
    }
    
    if (is_operacional()) {
        $usuario = obter_usuario_logado();
        if ($regional_id != $usuario['regional_id']) {
            header("Location: /cloud/pages/divisoes.php?erro=" . urlencode("Você só pode editar divisões da sua regional"));
            exit();
        }
    }
    
    $sql_check = "SELECT codigo FROM divisoes WHERE nome_divisao = ? AND regional_id = ? AND codigo != ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("sii", $nome_divisao, $regional_id, $codigo);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    
    if ($result_check->num_rows > 0) {
        header("Location: /cloud/pages/divisoes.php?erro=" . urlencode("Já existe outra divisão com este nome nesta regional"));
        exit();
    }
    
    $sql = "UPDATE divisoes SET nome_divisao = ?, regional_id = ?, comando_id = ? WHERE codigo = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("siii", $nome_divisao, $regional_id, $comando_id, $codigo);
    
    if ($stmt->execute()) {
        header("Location: /cloud/pages/divisoes.php?sucesso=" . urlencode("Divisão atualizada com sucesso"));
    } else {
        header("Location: /cloud/pages/divisoes.php?erro=" . urlencode("Erro ao atualizar divisão"));
    }
    exit();
}

function excluirDivisao() {
    global $conn;
    
    $codigo = intval($_GET['codigo']);
    
    if ($codigo <= 0) {
        header("Location: /cloud/pages/divisoes.php?erro=" . urlencode("Código inválido"));
        exit();
    }
    
    if (is_operacional()) {
        $usuario = obter_usuario_logado();
        $sql_check_perm = "SELECT regional_id FROM divisoes WHERE codigo = ?";
        $stmt_check = $conn->prepare($sql_check_perm);
        $stmt_check->bind_param("i", $codigo);
        $stmt_check->execute();
        $result = $stmt_check->get_result();
        
        if ($result->num_rows > 0) {
            $divisao = $result->fetch_assoc();
            if ($divisao['regional_id'] != $usuario['regional_id']) {
                header("Location: /cloud/pages/divisoes.php?erro=" . urlencode("Você só pode excluir divisões da sua regional"));
                exit();
            }
        }
    }
    
    $sql_check = "SELECT codigo FROM usuarios WHERE divisao_id = ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("i", $codigo);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    
    if ($result_check->num_rows > 0) {
        header("Location: /cloud/pages/divisoes.php?erro=" . urlencode("Não é possível excluir. Existem usuários vinculados a esta divisão"));
        exit();
    }
    
    $sql = "DELETE FROM divisoes WHERE codigo = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $codigo);
    
    if ($stmt->execute()) {
        header("Location: /cloud/pages/divisoes.php?sucesso=" . urlencode("Divisão excluída com sucesso"));
    } else {
        header("Location: /cloud/pages/divisoes.php?erro=" . urlencode("Erro ao excluir divisão"));
    }
    exit();
}
?>