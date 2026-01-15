<?php
session_start();
require_once '../config/database.php';
require_once '../includes/session.php';

verificar_login();
verificar_acesso(['admin', 'Operacional', '01 Caveira']);

$acao = $_REQUEST['acao'] ?? '';

switch ($acao) {
    case 'cadastrar':
        cadastrarReuniao();
        break;
    case 'editar':
        editarReuniao();
        break;
    case 'buscar':
        buscarReuniao();
        break;
    case 'excluir':
        excluirReuniao();
        break;
    default:
        header("Location: /cloud/pages/reunioes_caveira.php?erro=" . urlencode("Ação inválida"));
        exit();
}

function cadastrarReuniao() {
    global $conn;
    
    $regional_id = intval($_POST['regional_id']);
    $tipo = limpar_entrada($_POST['tipo']);
    $data = limpar_entrada($_POST['data']);
    $descricao = limpar_entrada($_POST['descricao']);
    $presencas = $_POST['presenca'] ?? [];
    
    if ($regional_id <= 0 || empty($tipo) || empty($data)) {
        header("Location: /cloud/pages/reunioes_caveira.php?regional_id=$regional_id&erro=" . urlencode("Preencha todos os campos obrigatórios"));
        exit();
    }
    
    $usuario_atual = obter_usuario_logado();
    if (!is_admin() && $usuario_atual['regional_id'] != $regional_id) {
        header("Location: /cloud/pages/reunioes_caveira.php?regional_id=$regional_id&erro=" . urlencode("Você não tem permissão"));
        exit();
    }
    
    $conn->begin_transaction();
    
    try {
        $sql_reuniao = "INSERT INTO reunioes_caveira (regional_id, tipo, data, descricao) VALUES (?, ?, ?, ?)";
        $stmt_reuniao = $conn->prepare($sql_reuniao);
        $stmt_reuniao->bind_param("isss", $regional_id, $tipo, $data, $descricao);
        $stmt_reuniao->execute();
        
        $reuniao_id = $conn->insert_id;
        
        $sql_presenca = "INSERT INTO presencas_caveira (reuniao_id, caveira_id, status) VALUES (?, ?, ?)";
        $stmt_presenca = $conn->prepare($sql_presenca);
        
        foreach ($presencas as $caveira_id => $status) {
            $caveira_id = intval($caveira_id);
            $status = limpar_entrada($status);
            
            if ($caveira_id > 0 && in_array($status, ['Presente', 'Falta'])) {
                $stmt_presenca->bind_param("iis", $reuniao_id, $caveira_id, $status);
                $stmt_presenca->execute();
            }
        }
        
        $conn->commit();
        
        header("Location: /cloud/pages/reunioes_caveira.php?regional_id=$regional_id&sucesso=" . urlencode("Reunião/Missão cadastrada com sucesso"));
        
    } catch (Exception $e) {
        $conn->rollback();
        header("Location: /cloud/pages/reunioes_caveira.php?regional_id=$regional_id&erro=" . urlencode("Erro ao cadastrar: " . $e->getMessage()));
    }
    
    exit();
}

function editarReuniao() {
    global $conn;
    
    $codigo = intval($_POST['codigo']);
    $regional_id = intval($_POST['regional_id']);
    $tipo = limpar_entrada($_POST['tipo']);
    $data = limpar_entrada($_POST['data']);
    $descricao = limpar_entrada($_POST['descricao']);
    $presencas = $_POST['presenca'] ?? [];
    
    if ($codigo <= 0 || $regional_id <= 0 || empty($tipo) || empty($data)) {
        header("Location: /cloud/pages/reunioes_caveira.php?regional_id=$regional_id&erro=" . urlencode("Dados inválidos"));
        exit();
    }
    
    $usuario_atual = obter_usuario_logado();
    if (!is_admin() && $usuario_atual['regional_id'] != $regional_id) {
        header("Location: /cloud/pages/reunioes_caveira.php?regional_id=$regional_id&erro=" . urlencode("Você não tem permissão"));
        exit();
    }
    
    $conn->begin_transaction();
    
    try {
        // Atualizar dados da reunião
        $sql_update = "UPDATE reunioes_caveira SET tipo = ?, data = ?, descricao = ? WHERE codigo = ? AND regional_id = ?";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("sssii", $tipo, $data, $descricao, $codigo, $regional_id);
        $stmt_update->execute();
        
        // Deletar presenças antigas
        $sql_delete = "DELETE FROM presencas_caveira WHERE reuniao_id = ?";
        $stmt_delete = $conn->prepare($sql_delete);
        $stmt_delete->bind_param("i", $codigo);
        $stmt_delete->execute();
        
        // Inserir novas presenças
        $sql_presenca = "INSERT INTO presencas_caveira (reuniao_id, caveira_id, status) VALUES (?, ?, ?)";
        $stmt_presenca = $conn->prepare($sql_presenca);
        
        foreach ($presencas as $caveira_id => $status) {
            $caveira_id = intval($caveira_id);
            $status = limpar_entrada($status);
            
            if ($caveira_id > 0 && in_array($status, ['Presente', 'Falta'])) {
                $stmt_presenca->bind_param("iis", $codigo, $caveira_id, $status);
                $stmt_presenca->execute();
            }
        }
        
        $conn->commit();
        
        header("Location: /cloud/pages/reunioes_caveira.php?regional_id=$regional_id&sucesso=" . urlencode("Reunião/Missão atualizada com sucesso"));
        
    } catch (Exception $e) {
        $conn->rollback();
        header("Location: /cloud/pages/reunioes_caveira.php?regional_id=$regional_id&erro=" . urlencode("Erro ao atualizar: " . $e->getMessage()));
    }
    
    exit();
}

function buscarReuniao() {
    global $conn;
    
    header('Content-Type: application/json');
    
    $codigo = intval($_GET['codigo']);
    
    if ($codigo <= 0) {
        echo json_encode(['erro' => 'Código inválido']);
        exit();
    }
    
    // Buscar dados da reunião
    $sql_reuniao = "SELECT * FROM reunioes_caveira WHERE codigo = ?";
    $stmt_reuniao = $conn->prepare($sql_reuniao);
    $stmt_reuniao->bind_param("i", $codigo);
    $stmt_reuniao->execute();
    $reuniao = $stmt_reuniao->get_result()->fetch_assoc();
    
    if (!$reuniao) {
        echo json_encode(['erro' => 'Reunião não encontrada']);
        exit();
    }
    
    // Buscar presenças
    $sql_presencas = "SELECT caveira_id, status FROM presencas_caveira WHERE reuniao_id = ?";
    $stmt_presencas = $conn->prepare($sql_presencas);
    $stmt_presencas->bind_param("i", $codigo);
    $stmt_presencas->execute();
    $result_presencas = $stmt_presencas->get_result();
    
    $presencas = [];
    while ($p = $result_presencas->fetch_assoc()) {
        $presencas[] = $p;
    }
    
    $reuniao['presencas'] = $presencas;
    
    echo json_encode($reuniao);
    exit();
}

function excluirReuniao() {
    global $conn;
    
    $codigo = intval($_GET['codigo']);
    $regional_id = intval($_GET['regional_id']);
    
    if ($codigo <= 0) {
        header("Location: /cloud/pages/reunioes_caveira.php?regional_id=$regional_id&erro=" . urlencode("Código inválido"));
        exit();
    }
    
    $usuario_atual = obter_usuario_logado();
    if (!is_admin()) {
        $sql_check = "SELECT regional_id FROM reunioes_caveira WHERE codigo = ?";
        $stmt_check = $conn->prepare($sql_check);
        $stmt_check->bind_param("i", $codigo);
        $stmt_check->execute();
        $result = $stmt_check->get_result();
        
        if ($result->num_rows > 0) {
            $reuniao = $result->fetch_assoc();
            if ($reuniao['regional_id'] != $usuario_atual['regional_id']) {
                header("Location: /cloud/pages/reunioes_caveira.php?regional_id=$regional_id&erro=" . urlencode("Você não tem permissão"));
                exit();
            }
        }
    }
    
    $sql = "DELETE FROM reunioes_caveira WHERE codigo = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $codigo);
    
    if ($stmt->execute()) {
        header("Location: /cloud/pages/reunioes_caveira.php?regional_id=$regional_id&sucesso=" . urlencode("Reunião/Missão excluída com sucesso"));
    } else {
        header("Location: /cloud/pages/reunioes_caveira.php?regional_id=$regional_id&erro=" . urlencode("Erro ao excluir"));
    }
    exit();
}
?>
