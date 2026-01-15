<?php
session_start();
require_once '../config/database.php';
require_once '../includes/session.php';

verificar_login();

// Verificar permissão
$usuario_logado = obter_usuario_logado();
$tem_permissao = is_admin() || is_operacional() || is_caveira();

if (!$tem_permissao) {
    header("Location: /cloud/dashboard.php?erro=" . urlencode("Acesso negado"));
    exit();
}

$acao = $_REQUEST['acao'] ?? '';
$avaliacao_id = isset($_REQUEST['avaliacao_id']) ? intval($_REQUEST['avaliacao_id']) : 0;

if ($avaliacao_id <= 0) {
    header("Location: /cloud/pages/avaliacoes_caveira.php?erro=" . urlencode("Avaliação inválida"));
    exit();
}

switch ($acao) {
    case 'cadastrar':
        cadastrarEvento();
        break;
    case 'editar':
        editarEvento();
        break;
    case 'excluir':
        excluirEvento();
        break;
    default:
        header("Location: /cloud/pages/eventos_caveira.php?avaliacao_id=$avaliacao_id&erro=" . urlencode("Ação inválida"));
        exit();
}

function cadastrarEvento() {
    global $conn, $avaliacao_id;
    
    $tipo = limpar_entrada($_POST['tipo']);
    $data_evento = limpar_entrada($_POST['data_evento']);
    $titulo = limpar_entrada($_POST['titulo']);
    $descricao = limpar_entrada($_POST['descricao'] ?? '');
    $ordem = intval($_POST['ordem']);
    
    if (empty($tipo) || empty($data_evento) || empty($titulo) || $ordem <= 0) {
        header("Location: /cloud/pages/eventos_caveira.php?avaliacao_id=$avaliacao_id&erro=" . urlencode("Preencha todos os campos obrigatórios"));
        exit();
    }
    
    // Validar tipo
    if (!in_array($tipo, ['reuniao', 'missao'])) {
        header("Location: /cloud/pages/eventos_caveira.php?avaliacao_id=$avaliacao_id&erro=" . urlencode("Tipo inválido"));
        exit();
    }
    
    $sql = "INSERT INTO eventos_caveira (avaliacao_id, tipo, data_evento, titulo, descricao, ordem) 
            VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issssi", $avaliacao_id, $tipo, $data_evento, $titulo, $descricao, $ordem);
    
    if ($stmt->execute()) {
        header("Location: /cloud/pages/eventos_caveira.php?avaliacao_id=$avaliacao_id&sucesso=" . urlencode("Evento cadastrado com sucesso"));
    } else {
        header("Location: /cloud/pages/eventos_caveira.php?avaliacao_id=$avaliacao_id&erro=" . urlencode("Erro ao cadastrar evento"));
    }
    exit();
}

function editarEvento() {
    global $conn, $avaliacao_id;
    
    $evento_id = intval($_POST['evento_id']);
    $tipo = limpar_entrada($_POST['tipo']);
    $data_evento = limpar_entrada($_POST['data_evento']);
    $titulo = limpar_entrada($_POST['titulo']);
    $descricao = limpar_entrada($_POST['descricao'] ?? '');
    $ordem = intval($_POST['ordem']);
    
    if ($evento_id <= 0 || empty($tipo) || empty($data_evento) || empty($titulo) || $ordem <= 0) {
        header("Location: /cloud/pages/eventos_caveira.php?avaliacao_id=$avaliacao_id&erro=" . urlencode("Dados inválidos"));
        exit();
    }
    
    // Validar tipo
    if (!in_array($tipo, ['reuniao', 'missao'])) {
        header("Location: /cloud/pages/eventos_caveira.php?avaliacao_id=$avaliacao_id&erro=" . urlencode("Tipo inválido"));
        exit();
    }
    
    $sql = "UPDATE eventos_caveira 
            SET tipo = ?, data_evento = ?, titulo = ?, descricao = ?, ordem = ? 
            WHERE id = ? AND avaliacao_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssiis", $tipo, $data_evento, $titulo, $descricao, $ordem, $evento_id, $avaliacao_id);
    
    if ($stmt->execute()) {
        header("Location: /cloud/pages/eventos_caveira.php?avaliacao_id=$avaliacao_id&sucesso=" . urlencode("Evento atualizado com sucesso"));
    } else {
        header("Location: /cloud/pages/eventos_caveira.php?avaliacao_id=$avaliacao_id&erro=" . urlencode("Erro ao atualizar evento"));
    }
    exit();
}

function excluirEvento() {
    global $conn, $avaliacao_id;
    
    $evento_id = intval($_GET['evento_id']);
    
    if ($evento_id <= 0) {
        header("Location: /cloud/pages/eventos_caveira.php?avaliacao_id=$avaliacao_id&erro=" . urlencode("Evento inválido"));
        exit();
    }
    
    // As presenças serão deletadas automaticamente por CASCADE
    $sql = "DELETE FROM eventos_caveira WHERE id = ? AND avaliacao_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $evento_id, $avaliacao_id);
    
    if ($stmt->execute()) {
        header("Location: /cloud/pages/eventos_caveira.php?avaliacao_id=$avaliacao_id&sucesso=" . urlencode("Evento excluído com sucesso"));
    } else {
        header("Location: /cloud/pages/eventos_caveira.php?avaliacao_id=$avaliacao_id&erro=" . urlencode("Erro ao excluir evento"));
    }
    exit();
}
?>
