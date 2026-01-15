<?php
/**
 * Script de Migração de Reuniões Caveira
 * Migra reuniões da tabela antiga (reunioes_caveira) para o novo sistema (eventos_caveira)
 */

require_once 'config/database.php';

echo "<h2>Migração de Reuniões Caveira</h2>";
echo "<p>Iniciando migração...</p>";

// Buscar todas as reuniões antigas
$sql_reunioes = "SELECT codigo, regional_id, tipo, data, descricao FROM reunioes_caveira ORDER BY data";
$result = $conn->query($sql_reunioes);

if (!$result || $result->num_rows == 0) {
    echo "<p style='color: orange;'>Nenhuma reunião antiga encontrada para migrar.</p>";
    exit;
}

$migradas = 0;
$erros = 0;
$detalhes = [];

while ($reuniao = $result->fetch_assoc()) {
    $regional_id = $reuniao['regional_id'];
    $tipo_reuniao = $reuniao['tipo'];
    $data_reuniao = $reuniao['data'];
    $descricao = $reuniao['descricao'];
    
    // Mapear tipo de reunião
    $tipo_evento = ($tipo_reuniao == 'Reunião') ? 'reuniao' : 'missao';
    
    // Buscar ou criar avaliação semestral para esta reunião
    // Determinar o período baseado na data da reunião
    $data_obj = new DateTime($data_reuniao);
    $mes = (int)$data_obj->format('m');
    $ano = (int)$data_obj->format('Y');
    
    // Definir período
    if ($mes >= 1 && $mes <= 7) {
        // Janeiro a Julho
        $periodo_inicio = "$ano-01-01";
        $periodo_fim = "$ano-07-31";
        $semestre = "Jan" . substr($ano, 2) . "-Jul" . substr($ano, 2);
    } else {
        // Agosto a Janeiro (próximo ano)
        $periodo_inicio = "$ano-08-01";
        $ano_seguinte = $ano + 1;
        $periodo_fim = "$ano_seguinte-01-31";
        $semestre = "Ago" . substr($ano, 2) . "-Jan" . substr($ano_seguinte, 2);
    }
    
    // Verificar se já existe uma avaliação para este período e regional
    $sql_check = "SELECT id FROM avaliacoes_semestrais 
                  WHERE regional_codigo = ? 
                  AND periodo_inicio = ? 
                  AND periodo_fim = ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("iss", $regional_id, $periodo_inicio, $periodo_fim);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    
    if ($result_check->num_rows > 0) {
        // Avaliação já existe
        $avaliacao = $result_check->fetch_assoc();
        $avaliacao_id = $avaliacao['id'];
    } else {
        // Criar nova avaliação semestral
        $sql_insert_av = "INSERT INTO avaliacoes_semestrais 
                          (regional_codigo, periodo_inicio, periodo_fim, semestre, status) 
                          VALUES (?, ?, ?, ?, 'em_andamento')";
        $stmt_av = $conn->prepare($sql_insert_av);
        $stmt_av->bind_param("isss", $regional_id, $periodo_inicio, $periodo_fim, $semestre);
        
        if ($stmt_av->execute()) {
            $avaliacao_id = $conn->insert_id;
            $detalhes[] = "✓ Criada avaliação semestral: $semestre para regional ID $regional_id";
        } else {
            $erros++;
            $detalhes[] = "✗ Erro ao criar avaliação: " . $conn->error;
            continue;
        }
    }
    
    // Buscar o número da ordem (próximo número disponível)
    $sql_ordem = "SELECT COALESCE(MAX(ordem), 0) + 1 as proxima_ordem 
                  FROM eventos_caveira 
                  WHERE avaliacao_id = ?";
    $stmt_ordem = $conn->prepare($sql_ordem);
    $stmt_ordem->bind_param("i", $avaliacao_id);
    $stmt_ordem->execute();
    $result_ordem = $stmt_ordem->get_result();
    $ordem_data = $result_ordem->fetch_assoc();
    $ordem = $ordem_data['proxima_ordem'];
    
    // Verificar se este evento já foi migrado
    $sql_verifica = "SELECT id FROM eventos_caveira 
                     WHERE avaliacao_id = ? 
                     AND data_evento = ? 
                     AND tipo = ?";
    $stmt_verifica = $conn->prepare($sql_verifica);
    $stmt_verifica->bind_param("iss", $avaliacao_id, $data_reuniao, $tipo_evento);
    $stmt_verifica->execute();
    $result_verifica = $stmt_verifica->get_result();
    
    if ($result_verifica->num_rows > 0) {
        $detalhes[] = "⊘ Evento já migrado: $tipo_reuniao em $data_reuniao";
        continue;
    }
    
    // Criar título baseado no tipo
    $titulo = $tipo_reuniao . " - " . date('d/m/Y', strtotime($data_reuniao));
    
    // Inserir evento
    $sql_insert_evento = "INSERT INTO eventos_caveira 
                          (avaliacao_id, tipo, data_evento, titulo, descricao, ordem) 
                          VALUES (?, ?, ?, ?, ?, ?)";
    $stmt_evento = $conn->prepare($sql_insert_evento);
    $stmt_evento->bind_param("issssi", $avaliacao_id, $tipo_evento, $data_reuniao, $titulo, $descricao, $ordem);
    
    if ($stmt_evento->execute()) {
        $migradas++;
        $detalhes[] = "✓ Migrada: $titulo (Regional ID: $regional_id)";
    } else {
        $erros++;
        $detalhes[] = "✗ Erro ao migrar reunião ID {$reuniao['codigo']}: " . $conn->error;
    }
}

// Mostrar resultados
echo "<div style='margin: 20px; padding: 20px; background: #f0f0f0; border-radius: 8px;'>";
echo "<h3>Resumo da Migração</h3>";
echo "<p><strong>Total de reuniões migradas:</strong> $migradas</p>";
echo "<p><strong>Total de erros:</strong> $erros</p>";
echo "</div>";

echo "<div style='margin: 20px; padding: 20px; background: white; border-radius: 8px; max-height: 400px; overflow-y: auto;'>";
echo "<h3>Detalhes</h3>";
echo "<ul style='list-style: none; padding: 0;'>";
foreach ($detalhes as $detalhe) {
    $cor = 'black';
    if (strpos($detalhe, '✓') === 0) $cor = 'green';
    if (strpos($detalhe, '✗') === 0) $cor = 'red';
    if (strpos($detalhe, '⊘') === 0) $cor = 'orange';
    
    echo "<li style='color: $cor; padding: 5px 0;'>$detalhe</li>";
}
echo "</ul>";
echo "</div>";

if ($migradas > 0) {
    echo "<div style='margin: 20px; padding: 20px; background: #d4edda; border: 1px solid #c3e6cb; border-radius: 8px;'>";
    echo "<p><strong>✓ Migração concluída com sucesso!</strong></p>";
    echo "<p><a href='pages/avaliacoes_caveira.php' style='color: #155724; text-decoration: underline;'>Ir para Avaliações Caveira</a></p>";
    echo "</div>";
}

$conn->close();
?>
