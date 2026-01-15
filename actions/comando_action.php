<?php
session_start();
require_once '../config/database.php';
require_once '../includes/session.php';

verificar_login();
verificar_acesso(['admin']);

$acao = $_REQUEST['acao'] ?? '';

switch ($acao) {
    case 'cadastrar':
        cadastrarComando();
        break;
    case 'editar':
        editarComando();
        break;
    case 'excluir':
        excluirComando();
        break;
    default:
        header("Location: /cloud/pages/comandos.php?erro=" . urlencode("Ação inválida"));
        exit();
}

function cadastrarComando() {
    global $conn;
    
    $comando = strtoupper(limpar_entrada($_POST['comando']));
    
    if (empty($comando)) {
        header("Location: /cloud/pages/comandos.php?erro=" . urlencode("Preencha todos os campos"));
        exit();
    }
    
    $sql_check = "SELECT codigo FROM comandos WHERE comando = ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("s", $comando);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    
    if ($result_check->num_rows > 0) {
        header("Location: /cloud/pages/comandos.php?erro=" . urlencode("Este comando já está cadastrado"));
        exit();
    }
    
    $sql = "INSERT INTO comandos (comando) VALUES (?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $comando);
    
    if ($stmt->execute()) {
        header("Location: /cloud/pages/comandos.php?sucesso=" . urlencode("Comando cadastrado com sucesso"));
    } else {
        header("Location: /cloud/pages/comandos.php?erro=" . urlencode("Erro ao cadastrar comando"));
    }
    exit();
}

function editarComando() {
    global $conn;
    
    $codigo = intval($_POST['codigo']);
    $comando = strtoupper(limpar_entrada($_POST['comando']));
    
    if (empty($comando) || $codigo <= 0) {
        header("Location: /cloud/pages/comandos.php?erro=" . urlencode("Dados inválidos"));
        exit();
    }
    
    $sql_check = "SELECT codigo FROM comandos WHERE comando = ? AND codigo != ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("si", $comando, $codigo);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    
    if ($result_check->num_rows > 0) {
        header("Location: /cloud/pages/comandos.php?erro=" . urlencode("Já existe outro comando com este nome"));
        exit();
    }
    
    $sql = "UPDATE comandos SET comando = ? WHERE codigo = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $comando, $codigo);
    
    if ($stmt->execute()) {
        header("Location: /cloud/pages/comandos.php?sucesso=" . urlencode("Comando atualizado com sucesso"));
    } else {
        header("Location: /cloud/pages/comandos.php?erro=" . urlencode("Erro ao atualizar comando"));
    }
    exit();
}

function excluirComando() {
    global $conn;
    
    $codigo = intval($_GET['codigo']);
    
    if ($codigo <= 0) {
        header("Location: /cloud/pages/comandos.php?erro=" . urlencode("Código inválido"));
        exit();
    }
    
    $sql_check = "SELECT codigo FROM regionais WHERE comando_id = ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("i", $codigo);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    
    if ($result_check->num_rows > 0) {
        header("Location: /cloud/pages/comandos.php?erro=" . urlencode("Não é possível excluir. Existem regionais vinculadas a este comando"));
        exit();
    }
    
    $sql = "DELETE FROM comandos WHERE codigo = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $codigo);
    
    if ($stmt->execute()) {
        header("Location: /cloud/pages/comandos.php?sucesso=" . urlencode("Comando excluído com sucesso"));
    } else {
        header("Location: /cloud/pages/comandos.php?erro=" . urlencode("Erro ao excluir comando"));
    }
    exit();
}
?>