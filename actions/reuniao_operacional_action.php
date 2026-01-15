<?php
session_start();
require_once '../config/database.php';
require_once '../includes/session.php';

verificar_login();
verificar_acesso(['admin', 'Operacional']);

$acao = $_REQUEST['acao'] ?? '';

switch ($acao) {
    case 'cadastrar':
        cadastrarReuniao();
        break;
    case 'excluir':
        excluirReuniao();
        break;
    default:
        header("Location: /cloud/pages/reunioes_operacionais.php?erro=" . urlencode("Ação inválida"));
        exit();
}

function cadastrarReuniao() {
    global $conn;
    
    $regional_id = intval($_POST['regional_id']);
    $data = limpar_entrada($_POST['data']);
    $descricao = limpar_entrada($_POST['descricao']);
    $presencas = $_POST['presenca'] ?? [];
    
    if ($regional_id <= 0 || empty($data) || empty($descricao)) {
        header("Location: /cloud/pages/reunioes_operacionais.php?regional_id=$regional_id&erro=" . urlencode("Preencha todos os campos obrigatórios"));
        exit();
    }
    
    if (is_operacional()) {
        $usuario_atual = obter_usuario_logado();
        if ($regional_id != $usuario_atual['regional_id']) {
            header("Location: /cloud/pages/reunioes_operacionais.php?regional_id=$regional_id&erro=" . urlencode("Você não tem permissão"));
            exit();
        }
    }
    
    $conn->begin_transaction();
    
    try {
        $sql_reuniao = "INSERT INTO reunioes_operacionais (regional_id, data, descricao) VALUES (?, ?, ?)";
        $stmt_reuniao = $conn->prepare($sql_reuniao);
        $stmt_reuniao->bind_param("iss", $regional_id, $data, $descricao);
        $stmt_reuniao->execute();
        
        $reuniao_id = $conn->insert_id;
        
        $sql_presenca = "INSERT INTO presencas_reuniao_operacional (reuniao_id, subdiretor_id, status) VALUES (?, ?, ?)";
        $stmt_presenca = $conn->prepare($sql_presenca);
        
        foreach ($presencas as $subdiretor_id => $status) {
            $subdiretor_id = intval($subdiretor_id);
            $status = limpar_entrada($status);
            
            if ($subdiretor_id > 0 && in_array($status, ['Presente', 'Falta'])) {
                $stmt_presenca->bind_param("iis", $reuniao_id, $subdiretor_id, $status);
                $stmt_presenca->execute();
            }
        }
        
        $conn->commit();
        
        header("Location: /cloud/pages/reunioes_operacionais.php?regional_id=$regional_id&sucesso=" . urlencode("Reunião operacional cadastrada com sucesso"));
        
    } catch (Exception $e) {
        $conn->rollback();
        header("Location: /cloud/pages/reunioes_operacionais.php?regional_id=$regional_id&erro=" . urlencode("Erro ao cadastrar: " . $e->getMessage()));
    }
    
    exit();
}

function excluirReuniao() {
    global $conn;
    
    $codigo = intval($_GET['codigo']);
    $regional_id = intval($_GET['regional_id']);
    
    if ($codigo <= 0) {
        header("Location: /cloud/pages/reunioes_operacionais.php?regional_id=$regional_id&erro=" . urlencode("Código inválido"));
        exit();
    }
    
    if (is_operacional()) {
        $usuario_atual = obter_usuario_logado();
        $sql_check = "SELECT regional_id FROM reunioes_operacionais WHERE codigo = ?";
        $stmt_check = $conn->prepare($sql_check);
        $stmt_check->bind_param("i", $codigo);
        $stmt_check->execute();
        $result = $stmt_check->get_result();
        
        if ($result->num_rows > 0) {
            $reuniao = $result->fetch_assoc();
            if ($reuniao['regional_id'] != $usuario_atual['regional_id']) {
                header("Location: /cloud/pages/reunioes_operacionais.php?regional_id=$regional_id&erro=" . urlencode("Você não tem permissão"));
                exit();
            }
        }
    }
    
    $sql = "DELETE FROM reunioes_operacionais WHERE codigo = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $codigo);
    
    if ($stmt->execute()) {
        header("Location: /cloud/pages/reunioes_operacionais.php?regional_id=$regional_id&sucesso=" . urlencode("Reunião operacional excluída com sucesso"));
    } else {
        header("Location: /cloud/pages/reunioes_operacionais.php?regional_id=$regional_id&erro=" . urlencode("Erro ao excluir"));
    }
    exit();
}
?>