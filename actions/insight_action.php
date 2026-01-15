<?php
session_start();
require_once '../config/database.php';
require_once '../includes/session.php';

verificar_login();
verificar_acesso(['admin', 'Operacional', 'Subdiretor']);

$acao = $_REQUEST['acao'] ?? '';

switch ($acao) {
    case 'cadastrar':
        cadastrarInsight();
        break;
    case 'editar':
        editarInsight();
        break;
    case 'excluir':
        excluirInsight();
        break;
    default:
        header("Location: /cloud/pages/insights.php?erro=" . urlencode("Ação inválida"));
        exit();
}

function cadastrarInsight() {
    global $conn;
    
    $divisao_id = intval($_POST['divisao_id']);
    $numero_insight = limpar_entrada($_POST['numero_insight']);
    $total_integrantes = intval($_POST['total_integrantes']);
    $total_respostas = intval($_POST['total_respostas']);
    
    if ($divisao_id <= 0 || empty($numero_insight) || $total_integrantes < 0 || $total_respostas < 0) {
        header("Location: /cloud/pages/insights.php?erro=" . urlencode("Preencha todos os campos corretamente"));
        exit();
    }
    
    if (is_subdiretor()) {
        $usuario_atual = obter_usuario_logado();
        if ($divisao_id != $usuario_atual['divisao_id']) {
            header("Location: /cloud/pages/insights.php?erro=" . urlencode("Você só pode cadastrar insights para sua divisão"));
            exit();
        }
    }
    
    if (is_operacional()) {
        $usuario_atual = obter_usuario_logado();
        $sql_check = "SELECT regional_id FROM divisoes WHERE codigo = ?";
        $stmt_check = $conn->prepare($sql_check);
        $stmt_check->bind_param("i", $divisao_id);
        $stmt_check->execute();
        $result = $stmt_check->get_result();
        
        if ($result->num_rows > 0) {
            $divisao = $result->fetch_assoc();
            if ($divisao['regional_id'] != $usuario_atual['regional_id']) {
                header("Location: /cloud/pages/insights.php?erro=" . urlencode("Você só pode cadastrar insights para divisões da sua regional"));
                exit();
            }
        }
    }
    
    $sql = "INSERT INTO insights (divisao_id, numero_insight, total_integrantes, total_respostas) 
            VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isii", $divisao_id, $numero_insight, $total_integrantes, $total_respostas);
    
    if ($stmt->execute()) {
        header("Location: /cloud/pages/insights.php?sucesso=" . urlencode("Insight cadastrado com sucesso"));
    } else {
        header("Location: /cloud/pages/insights.php?erro=" . urlencode("Erro ao cadastrar insight"));
    }
    exit();
}

function editarInsight() {
    global $conn;
    
    $codigo = intval($_POST['codigo']);
    $divisao_id = intval($_POST['divisao_id']);
    $numero_insight = limpar_entrada($_POST['numero_insight']);
    $total_integrantes = intval($_POST['total_integrantes']);
    $total_respostas = intval($_POST['total_respostas']);
    
    if ($codigo <= 0 || $divisao_id <= 0 || empty($numero_insight) || $total_integrantes < 0 || $total_respostas < 0) {
        header("Location: /cloud/pages/insights.php?erro=" . urlencode("Dados inválidos"));
        exit();
    }
    
    if (is_subdiretor()) {
        $usuario_atual = obter_usuario_logado();
        if ($divisao_id != $usuario_atual['divisao_id']) {
            header("Location: /cloud/pages/insights.php?erro=" . urlencode("Você só pode editar insights da sua divisão"));
            exit();
        }
    }
    
    if (is_operacional()) {
        $usuario_atual = obter_usuario_logado();
        $sql_check = "SELECT regional_id FROM divisoes WHERE codigo = ?";
        $stmt_check = $conn->prepare($sql_check);
        $stmt_check->bind_param("i", $divisao_id);
$stmt_check->execute();
$result = $stmt_check->get_result();
    if ($result->num_rows > 0) {
        $divisao = $result->fetch_assoc();
        if ($divisao['regional_id'] != $usuario_atual['regional_id']) {
            header("Location: /cloud/pages/insights.php?erro=" . urlencode("Você só pode editar insights de divisões da sua regional"));
            exit();
        }
    }
}

$sql = "UPDATE insights SET divisao_id = ?, numero_insight = ?, total_integrantes = ?, total_respostas = ? 
        WHERE codigo = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("isiii", $divisao_id, $numero_insight, $total_integrantes, $total_respostas, $codigo);

if ($stmt->execute()) {
    header("Location: /cloud/pages/insights.php?sucesso=" . urlencode("Insight atualizado com sucesso"));
} else {
    header("Location: /cloud/pages/insights.php?erro=" . urlencode("Erro ao atualizar insight"));
}
exit();
}
function excluirInsight() {
global $conn;
$codigo = intval($_GET['codigo']);

if ($codigo <= 0) {
    header("Location: /cloud/pages/insights.php?erro=" . urlencode("Código inválido"));
    exit();
}

if (!is_admin()) {
    $sql_check = "SELECT i.divisao_id, d.regional_id 
                  FROM insights i
                  INNER JOIN divisoes d ON i.divisao_id = d.codigo
                  WHERE i.codigo = ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("i", $codigo);
    $stmt_check->execute();
    $result = $stmt_check->get_result();
    
    if ($result->num_rows > 0) {
        $insight = $result->fetch_assoc();
        $usuario_atual = obter_usuario_logado();
        
        if (is_subdiretor() && $insight['divisao_id'] != $usuario_atual['divisao_id']) {
            header("Location: /cloud/pages/insights.php?erro=" . urlencode("Você só pode excluir insights da sua divisão"));
            exit();
        }
        
        if (is_operacional() && $insight['regional_id'] != $usuario_atual['regional_id']) {
            header("Location: /cloud/pages/insights.php?erro=" . urlencode("Você só pode excluir insights da sua regional"));
            exit();
        }
    }
}

$sql = "DELETE FROM insights WHERE codigo = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $codigo);

if ($stmt->execute()) {
    header("Location: /cloud/pages/insights.php?sucesso=" . urlencode("Insight excluído com sucesso"));
} else {
    header("Location: /cloud/pages/insights.php?erro=" . urlencode("Erro ao excluir insight"));
}
exit();
}
?>