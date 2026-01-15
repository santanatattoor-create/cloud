<?php
session_start();
require_once '../config/database.php';
require_once '../includes/session.php';

verificar_login();

$usuario_logado = obter_usuario_logado();
$tem_permissao = is_admin() || is_operacional() || is_caveira();

if (!$tem_permissao) {
    header("Location: /cloud/dashboard.php?erro=" . urlencode("Acesso negado"));
    exit();
}

$reuniao_id = isset($_POST['reuniao_id']) ? intval($_POST['reuniao_id']) : 0;
$regional_id = isset($_POST['regional_id']) ? intval($_POST['regional_id']) : 0;
$presencas = $_POST['presenca'] ?? [];

if ($reuniao_id <= 0 || $regional_id <= 0) {
    header("Location: /cloud/pages/reunioes_caveira.php?erro=" . urlencode("Dados inválidos"));
    exit();
}

// Verificar permissão
if (is_operacional() && !is_admin()) {
    if ($regional_id != $usuario_logado['regional_id']) {
        header("Location: /cloud/pages/reunioes_caveira.php?erro=" . urlencode("Acesso negado"));
        exit();
    }
}

$salvos = 0;
$erros = 0;

// Processar cada presença
foreach ($presencas as $caveira_id => $status) {
    $caveira_id = intval($caveira_id);
    $status = limpar_entrada($status);
    
    if ($caveira_id <= 0 || !in_array($status, ['Presente', 'Falta'])) {
        continue;
    }
    
    // Verificar se já existe
    $sql_check = "SELECT codigo FROM presencas_caveira WHERE caveira_id = ? AND reuniao_id = ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("ii", $caveira_id, $reuniao_id);
    $stmt_check->execute();
    $existe = $stmt_check->get_result()->fetch_assoc();
    
    if ($existe) {
        // Atualizar
        $sql_update = "UPDATE presencas_caveira SET status = ? WHERE caveira_id = ? AND reuniao_id = ?";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("sii", $status, $caveira_id, $reuniao_id);
        
        if ($stmt_update->execute()) {
            $salvos++;
        } else {
            $erros++;
        }
    } else {
        // Inserir
        $sql_insert = "INSERT INTO presencas_caveira (reuniao_id, caveira_id, status) VALUES (?, ?, ?)";
        $stmt_insert = $conn->prepare($sql_insert);
        $stmt_insert->bind_param("iis", $reuniao_id, $caveira_id, $status);
        
        if ($stmt_insert->execute()) {
            $salvos++;
        } else {
            $erros++;
        }
    }
}

if ($erros > 0) {
    header("Location: /cloud/pages/editar_presencas_reuniao.php?reuniao_id=$reuniao_id&erro=" . urlencode("Algumas presenças não foram salvas. Salvos: $salvos, Erros: $erros"));
} else {
    header("Location: /cloud/pages/editar_presencas_reuniao.php?reuniao_id=$reuniao_id&sucesso=" . urlencode("Presenças salvas com sucesso! ($salvos registro(s))"));
}

exit();
?>
