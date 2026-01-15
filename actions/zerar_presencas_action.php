<?php
session_start();
require_once '../config/database.php';
require_once '../includes/session.php';

verificar_login();

// Verificar permissão: Admin ou Operacional
$usuario_logado = obter_usuario_logado();
$tem_permissao = is_admin() || is_operacional();

if (!$tem_permissao) {
    header("Location: /cloud/pages/avaliacoes_caveira.php?erro=" . urlencode("Acesso negado"));
    exit();
}

$avaliacao_id = isset($_GET['avaliacao_id']) ? intval($_GET['avaliacao_id']) : 0;

if ($avaliacao_id <= 0) {
    header("Location: /cloud/pages/avaliacoes_caveira.php?erro=" . urlencode("Avaliação inválida"));
    exit();
}

// Buscar dados da avaliação para validar regional
$sql_avaliacao = "SELECT regional_codigo FROM avaliacoes_semestrais WHERE id = ?";
$stmt_av = $conn->prepare($sql_avaliacao);
$stmt_av->bind_param("i", $avaliacao_id);
$stmt_av->execute();
$avaliacao = $stmt_av->get_result()->fetch_assoc();

if (!$avaliacao) {
    header("Location: /cloud/pages/avaliacoes_caveira.php?erro=" . urlencode("Avaliação não encontrada"));
    exit();
}

// Se for Operacional (não admin), verificar se a regional corresponde
if (is_operacional() && !is_admin()) {
    if ($avaliacao['regional_codigo'] != $usuario_logado['regional_id']) {
        header("Location: /cloud/pages/avaliacoes_caveira.php?erro=" . urlencode("Acesso negado"));
        exit();
    }
}

// Buscar todos os eventos desta avaliação
$sql_eventos = "SELECT id FROM eventos_caveira WHERE avaliacao_id = ?";
$stmt_eventos = $conn->prepare($sql_eventos);
$stmt_eventos->bind_param("i", $avaliacao_id);
$stmt_eventos->execute();
$result_eventos = $stmt_eventos->get_result();

$eventos_ids = [];
while ($evt = $result_eventos->fetch_assoc()) {
    $eventos_ids[] = $evt['id'];
}

$total_excluidos = 0;

// Se houver eventos, deletar as presenças primeiro
if (!empty($eventos_ids)) {
    // Criar placeholders para a query IN
    $placeholders = implode(',', array_fill(0, count($eventos_ids), '?'));
    
    // Deletar todas as presenças relacionadas aos eventos desta avaliação
    $sql_delete_presencas = "DELETE FROM presencas_eventos_caveira WHERE evento_id IN ($placeholders)";
    $stmt_delete_presencas = $conn->prepare($sql_delete_presencas);
    
    // Bind dos parâmetros dinamicamente
    $types = str_repeat('i', count($eventos_ids));
    $stmt_delete_presencas->bind_param($types, ...$eventos_ids);
    $stmt_delete_presencas->execute();
    $total_excluidos += $stmt_delete_presencas->affected_rows;
}

// Deletar todos os eventos desta avaliação (CASCADE vai deletar as presenças automaticamente se ainda existirem)
$sql_delete_eventos = "DELETE FROM eventos_caveira WHERE avaliacao_id = ?";
$stmt_delete_eventos = $conn->prepare($sql_delete_eventos);
$stmt_delete_eventos->bind_param("i", $avaliacao_id);
$stmt_delete_eventos->execute();
$total_excluidos += $stmt_delete_eventos->affected_rows;

// Deletar a avaliação semestral
$sql_delete_avaliacao = "DELETE FROM avaliacoes_semestrais WHERE id = ?";
$stmt_delete_avaliacao = $conn->prepare($sql_delete_avaliacao);
$stmt_delete_avaliacao->bind_param("i", $avaliacao_id);

if ($stmt_delete_avaliacao->execute()) {
    header("Location: /cloud/pages/avaliacoes_caveira.php?sucesso=" . urlencode("Avaliação e todos os dados relacionados foram excluídos com sucesso! ($total_excluidos registro(s))"));
} else {
    header("Location: /cloud/pages/avaliacoes_caveira.php?erro=" . urlencode("Erro ao excluir avaliação: " . $conn->error));
}

exit();
?>
