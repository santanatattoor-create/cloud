<?php
session_start();
require_once '../config/database.php';
require_once '../includes/session.php';

verificar_login();

// Verificar permissão: Admin, Operacional ou 01 Caveira
$usuario_logado = obter_usuario_logado();
$tem_permissao = is_admin() || is_operacional() || is_caveira();

if (!$tem_permissao) {
    header("Location: /cloud/dashboard.php?erro=" . urlencode("Acesso negado"));
    exit();
}

$avaliacao_id = isset($_GET['avaliacao_id']) ? intval($_GET['avaliacao_id']) : 0;

if ($avaliacao_id <= 0) {
    header("Location: /cloud/pages/avaliacoes_caveira.php?erro=" . urlencode("Avaliação inválida"));
    exit();
}

// Buscar dados da avaliação
$sql_avaliacao = "
    SELECT a.*, r.nome_regional, r.codigo as regional_codigo, r.diretor, r.telefone_diretor
    FROM avaliacoes_semestrais a
    INNER JOIN regionais r ON a.regional_codigo = r.codigo
    WHERE a.id = ?
";
$stmt_av = $conn->prepare($sql_avaliacao);
$stmt_av->bind_param("i", $avaliacao_id);
$stmt_av->execute();
$avaliacao = $stmt_av->get_result()->fetch_assoc();

if (!$avaliacao) {
    header("Location: /cloud/pages/avaliacoes_caveira.php?erro=" . urlencode("Avaliação não encontrada"));
    exit();
}

// Definir valores padrão caso não estejam cadastrados
if (empty($avaliacao['diretor'])) {
    $avaliacao['diretor'] = 'Não definido';
}

// Buscar Operacional da regional (da tabela usuarios)
$sql_operacional = "SELECT nome_colete FROM usuarios WHERE cargo = 'Operacional' AND regional_id = ? LIMIT 1";
$stmt_oper = $conn->prepare($sql_operacional);
$stmt_oper->bind_param("i", $avaliacao['regional_codigo']);
$stmt_oper->execute();
$result_oper = $stmt_oper->get_result();
$operacional_data = $result_oper->fetch_assoc();
$avaliacao['operacional'] = $operacional_data['nome_colete'] ?? 'Não definido';

// Se for Operacional, verificar regional
if (is_operacional() && !is_admin()) {
    if ($avaliacao['regional_codigo'] != $usuario_logado['regional_id']) {
        header("Location: /cloud/pages/avaliacoes_caveira.php?erro=" . urlencode("Acesso negado"));
        exit();
    }
}

// Buscar eventos - unificando eventos_caveira E reunioes_caveira
$eventos = [];

// 1. Buscar da tabela eventos_caveira (sistema novo)
$sql_eventos_novos = "SELECT id, tipo, data_evento, titulo, ordem FROM eventos_caveira WHERE avaliacao_id = ?";
$stmt_eventos = $conn->prepare($sql_eventos_novos);
$stmt_eventos->bind_param("i", $avaliacao_id);
$stmt_eventos->execute();
$eventos_novos = $stmt_eventos->get_result()->fetch_all(MYSQLI_ASSOC);

foreach ($eventos_novos as $evt) {
    $eventos[] = [
        'id' => $evt['id'],
        'tipo' => $evt['tipo'],
        'data_evento' => $evt['data_evento'],
        'titulo' => $evt['titulo'],
        'ordem' => $evt['ordem'],
        'origem' => 'novo' // Marca origem
    ];
}

// 2. Buscar da tabela reunioes_caveira (sistema antigo) que estejam no período da avaliação
$sql_eventos_antigos = "SELECT codigo, tipo, data, descricao 
                        FROM reunioes_caveira 
                        WHERE regional_id = ? 
                        AND data BETWEEN ? AND ?
                        ORDER BY data";
$stmt_antigos = $conn->prepare($sql_eventos_antigos);
$stmt_antigos->bind_param("iss", $avaliacao['regional_codigo'], $avaliacao['periodo_inicio'], $avaliacao['periodo_fim']);
$stmt_antigos->execute();
$eventos_antigos = $stmt_antigos->get_result()->fetch_all(MYSQLI_ASSOC);

foreach ($eventos_antigos as $index => $evt) {
    $eventos[] = [
        'id' => 'antigo_' . $evt['codigo'], // Prefixo para diferenciar
        'tipo' => strtolower($evt['tipo']) == 'reunião' ? 'reuniao' : 'missao',
        'data_evento' => $evt['data'],
        'titulo' => $evt['tipo'] . ' - ' . date('d/m/Y', strtotime($evt['data'])),
        'ordem' => 1000 + $index, // Ordem alta para aparecer depois
        'origem' => 'antigo', // Marca origem
        'codigo_reuniao' => $evt['codigo'] // Guardar código original
    ];
}

// Ordenar eventos por data
usort($eventos, function($a, $b) {
    return strtotime($a['data_evento']) - strtotime($b['data_evento']);
});

// Buscar caveiras ativos
$sql_caveiras = "
    SELECT codigo as id, nome_colete, tipo as tipo_caveira, posicao as numero_caveira
    FROM caveiras
    WHERE regional_id = ? AND status = 'ativo'
    ORDER BY CASE WHEN tipo = 'Titular' THEN 1 ELSE 2 END, posicao
";
$stmt_cav = $conn->prepare($sql_caveiras);
$stmt_cav->bind_param("i", $avaliacao['regional_codigo']);
$stmt_cav->execute();
$caveiras = $stmt_cav->get_result()->fetch_all(MYSQLI_ASSOC);

// Buscar presenças
$presencas = [];
foreach ($caveiras as $caveira) {
    foreach ($eventos as $evento) {
        if ($evento['origem'] == 'novo') {
            // Buscar na tabela presencas_eventos_caveira
            $sql_pres = "SELECT presente FROM presencas_eventos_caveira WHERE caveira_id = ? AND evento_id = ?";
            $stmt_pres = $conn->prepare($sql_pres);
            $stmt_pres->bind_param("ii", $caveira['id'], $evento['id']);
            $stmt_pres->execute();
            $result_pres = $stmt_pres->get_result();
            
            if ($row = $result_pres->fetch_assoc()) {
                $presencas[$caveira['id']][$evento['id']] = $row['presente'];
            } else {
                $presencas[$caveira['id']][$evento['id']] = null;
            }
        } else {
            // Buscar na tabela presencas_caveira (sistema antigo)
            $sql_pres_antigo = "SELECT status FROM presencas_caveira WHERE caveira_id = ? AND reuniao_id = ?";
            $stmt_pres_antigo = $conn->prepare($sql_pres_antigo);
            $stmt_pres_antigo->bind_param("ii", $caveira['id'], $evento['codigo_reuniao']);
            $stmt_pres_antigo->execute();
            $result_pres_antigo = $stmt_pres_antigo->get_result();
            
            if ($row = $result_pres_antigo->fetch_assoc()) {
                // Tem presença registrada - mostrar normal
                $presencas[$caveira['id']][$evento['id']] = ($row['status'] == 'Presente') ? 1 : 0;
            } else {
                // Não tem presença registrada - verificar se a reunião é mais antiga que hoje
                // Se for reunião no passado sem registro = não estava na equipe
                if (strtotime($evento['data_evento']) < strtotime('today')) {
                    $presencas[$caveira['id']][$evento['id']] = -1; // ➖
                } else {
                    $presencas[$caveira['id']][$evento['id']] = null; // Reunião futura
                }
            }
        }
    }
}

$total_eventos = count($eventos);
$total_caveiras = count($caveiras);

$titulo_pagina = "Relatório - " . $avaliacao['semestre'];
require_once '../includes/header.php';
?>

<div class="main-content">
    <div class="content-header">
        <div class="header-title">
            <h1><i class="fas fa-file-alt"></i> <?php echo $titulo_pagina; ?></h1>
            <p class="subtitle">Regional: <?php echo htmlspecialchars($avaliacao['nome_regional']); ?></p>
        </div>
    </div>

    <?php if (isset($_GET['sucesso'])): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <?php echo htmlspecialchars($_GET['sucesso']); ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['erro'])): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo htmlspecialchars($_GET['erro']); ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-whatsapp"></i> Relatório para WhatsApp</h2>
        </div>
        <div class="card-body">
            <?php if ($total_eventos == 0 || $total_caveiras == 0): ?>
                <div style="padding: 40px; text-align: center;">
                    <h3>Não é possível gerar o relatório</h3>
                    <p><?php echo $total_eventos == 0 ? 'Cadastre eventos primeiro.' : 'Nenhum caveira configurado.'; ?></p>
                </div>
            <?php else: ?>
                <div style="background: #f9f9f9; padding: 20px; border-radius: 5px; font-family: monospace; white-space: pre-wrap; color: #000000;" id="relatorioTexto"><?php
$relatorio = "*EQUIPE CAVEIRA*\n\n";
$relatorio .= "*REGIONAL " . strtoupper($avaliacao['nome_regional']) . "*\n\n";
$relatorio .= "Diretor = " . $avaliacao['diretor'] . "\n";
$relatorio .= "Operacional = " . $avaliacao['operacional'] . "\n\n";
$relatorio .= "//Legenda\n";
$relatorio .= "✅ Presente\n";
$relatorio .= "❌ Falta\n";
$relatorio .= "➖ Não estava no time\n\n";
$relatorio .= "---------------------------------------------\n";
$relatorio .= "💀 *CAVEIRA TITULAR* 💀\n\n";

// Criar array de posições para titulares (1-10)
$titulares_array = [];
foreach ($caveiras as $cav) {
    if (strtolower($cav['tipo_caveira']) == 'titular') {
        $titulares_array[$cav['numero_caveira']] = $cav;
    }
}

// Gerar linhas de titulares (sempre 10 posições)
for ($i = 1; $i <= 10; $i++) {
    $relatorio .= "▪️" . str_pad($i, 2, "0", STR_PAD_LEFT) . ".  💀 ";
    
    if (isset($titulares_array[$i])) {
        // Posição ocupada
        $cav = $titulares_array[$i];
        $relatorio .= $cav['nome_colete'] . " ";
        
        foreach ($eventos as $evt) {
            $p = $presencas[$cav['id']][$evt['id']] ?? null;
            if ($p === 1) {
                $relatorio .= "✅ ";
            } elseif ($p === 0) {
                $relatorio .= "❌ ";
            } elseif ($p === -1) {
                $relatorio .= "➖ ";
            } else {
                $relatorio .= "➖ ";
            }
        }
    } else {
        // Posição vazia
        $relatorio .= "(vazio) ";
        foreach ($eventos as $evt) {
            $relatorio .= "   "; // Espaços em branco
        }
    }
    
    $relatorio .= "\n";
}

$relatorio .= "\n---------------------------------------------\n";
$relatorio .= "🪖 *SUPLENTES* 🪖\n\n";

// Criar array de posições para suplentes (1-10)
$suplentes_array = [];
foreach ($caveiras as $cav) {
    if (strtolower($cav['tipo_caveira']) == 'suplente') {
        $suplentes_array[$cav['numero_caveira']] = $cav;
    }
}

// Gerar linhas de suplentes (sempre 10 posições)
for ($i = 1; $i <= 10; $i++) {
    $num = 10 + $i;
    $relatorio .= str_pad($num, 2, "0", STR_PAD_LEFT) . ". 🪖 ";
    
    if (isset($suplentes_array[$i])) {
        // Posição ocupada
        $cav = $suplentes_array[$i];
        $relatorio .= $cav['nome_colete'] . " ";
        
        foreach ($eventos as $evt) {
            $p = $presencas[$cav['id']][$evt['id']] ?? null;
            if ($p === 1) {
                $relatorio .= "✅ ";
            } elseif ($p === 0) {
                $relatorio .= "❌ ";
            } elseif ($p === -1) {
                $relatorio .= "➖ ";
            } else {
                $relatorio .= "➖ ";
            }
        }
    } else {
        // Posição vazia
        $relatorio .= "(vazio) ";
        foreach ($eventos as $evt) {
            $relatorio .= "   "; // Espaços em branco
        }
    }
    
    $relatorio .= "\n";
}

$relatorio .= "\n_Sendo a leitura:_\n_Caveira > missões 123..._\nAvaliação de " . $avaliacao['semestre'] . "\n\n";

$missoes = array_filter($eventos, fn($e) => $e['tipo'] == 'missao');
if (count($missoes) > 0) {
    $relatorio .= "*Missões:*\n";
    foreach ($missoes as $i => $m) {
        $relatorio .= ($i + 1) . ". " . date('d/m/Y', strtotime($m['data_evento'])) . " - " . $m['titulo'] . "\n";
    }
    $relatorio .= "\n";
} else {
    $relatorio .= "Não Houveram Missões\n\n";
}

$reunioes = array_filter($eventos, fn($e) => $e['tipo'] == 'reuniao');
if (count($reunioes) > 0) {
    $relatorio .= "*Reuniões:*\n";
    foreach ($reunioes as $i => $r) {
        $relatorio .= ($i + 1) . ". Reunião " . date('d/m/Y', strtotime($r['data_evento'])) . "\n";
    }
}

$relatorio .= "\nVirtudes de um Caveira\n";
$relatorio .= "Comprometimento, amor a causa, disponibilidade, postura, responsabilidade, respeito, atenção e sigilo.\n\n";
$relatorio .= "Todos seremos caveira um dia, mas poucos serão em vida, bem vindo ao grupo de elite do Insanos MC!\n\n";
$relatorio .= "I.S.S.I\n";

echo htmlspecialchars($relatorio);
?></div>
            
            <div style="margin-top: 20px;">
                <button class="btn btn-success" onclick="copiarRelatorio()">
                    <i class="fas fa-copy"></i> Copiar Relatório
                </button>
                <button class="btn btn-danger" onclick="zerarTudo()" style="margin-left: 10px;">
                    <i class="fas fa-trash-alt"></i> Excluir Avaliação
                </button>
                <a href="/cloud/pages/avaliacoes_caveira.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Voltar
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function copiarRelatorio() {
    const texto = document.getElementById('relatorioTexto').innerText;
    navigator.clipboard.writeText(texto).then(() => {
        alert('✅ Relatório copiado!');
    }).catch(() => {
        const t = document.createElement('textarea');
        t.value = texto;
        document.body.appendChild(t);
        t.select();
        document.execCommand('copy');
        document.body.removeChild(t);
        alert('✅ Relatório copiado!');
    });
}

function zerarTudo() {
    if (confirm('🗑️ ATENÇÃO - EXCLUSÃO COMPLETA!\n\n' +
                'Esta ação irá EXCLUIR PERMANENTEMENTE:\n\n' +
                '❌ Todas as presenças registradas\n' +
                '❌ Todas as reuniões e missões cadastradas\n' +
                '❌ O período de avaliação completo\n\n' +
                '⚠️ ESTA AÇÃO É IRREVERSÍVEL!\n\n' +
                'Você será redirecionado para a lista de avaliações.\n\n' +
                'Deseja realmente continuar?')) {
        const avaliacao_id = <?php echo $avaliacao_id; ?>;
        window.location.href = `/cloud/actions/zerar_presencas_action.php?avaliacao_id=${avaliacao_id}`;
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>
