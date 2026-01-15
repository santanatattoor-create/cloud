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
    SELECT a.*, r.nome_regional, r.diretor, r.operacional, r.codigo as regional_codigo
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

// Se for Operacional, verificar regional
if (is_operacional() && !is_admin()) {
    if ($avaliacao['regional_codigo'] != $usuario_logado['regional_id']) {
        header("Location: /cloud/pages/avaliacoes_caveira.php?erro=" . urlencode("Acesso negado"));
        exit();
    }
}

// Buscar eventos
$sql_eventos = "SELECT id, tipo, data_evento, titulo, ordem FROM eventos_caveira WHERE avaliacao_id = ? ORDER BY ordem, data_evento";
$stmt_eventos = $conn->prepare($sql_eventos);
$stmt_eventos->bind_param("i", $avaliacao_id);
$stmt_eventos->execute();
$eventos = $stmt_eventos->get_result()->fetch_all(MYSQLI_ASSOC);

// Buscar caveiras
$sql_caveiras = "
    SELECT u.id, u.nome_colete, u.tipo_caveira, u.numero_caveira
    FROM usuarios u
    WHERE u.cargo = '01 Caveira' AND u.regional_id = ? AND u.tipo_caveira IS NOT NULL
    ORDER BY CASE WHEN u.tipo_caveira = 'titular' THEN 1 ELSE 2 END, u.numero_caveira
";
$stmt_cav = $conn->prepare($sql_caveiras);
$stmt_cav->bind_param("i", $avaliacao['regional_codigo']);
$stmt_cav->execute();
$caveiras = $stmt_cav->get_result()->fetch_all(MYSQLI_ASSOC);

// Buscar presenças
$presencas = [];
foreach ($caveiras as $caveira) {
    foreach ($eventos as $evento) {
        $sql_pres = "SELECT presente FROM presencas_caveira WHERE caveira_id = ? AND evento_id = ?";
        $stmt_pres = $conn->prepare($sql_pres);
        $stmt_pres->bind_param("ii", $caveira['id'], $evento['id']);
        $stmt_pres->execute();
        $result_pres = $stmt_pres->get_result();
        
        if ($row = $result_pres->fetch_assoc()) {
            $presencas[$caveira['id']][$evento['id']] = $row['presente'];
        } else {
            $presencas[$caveira['id']][$evento['id']] = null;
        }
    }
}

$total_eventos = count($eventos);
$total_caveiras = count($caveiras);

$titulo_pagina = "Relatório - " . $avaliacao['semestre'];
require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="main-content">
    <div class="content-header">
        <div class="header-title">
            <h1><i class="fas fa-file-alt"></i> <?php echo $titulo_pagina; ?></h1>
            <p class="subtitle">Regional: <?php echo htmlspecialchars($avaliacao['nome_regional']); ?></p>
        </div>
    </div>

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
                <div style="background: #f9f9f9; padding: 20px; border-radius: 5px; font-family: monospace; white-space: pre-wrap;" id="relatorioTexto"><?php
$relatorio = "*EQUIPE CAVEIRA*\n\n";
$relatorio .= "*REGIONAL " . strtoupper($avaliacao['nome_regional']) . "*\n\n";
$relatorio .= "Diretor = " . $avaliacao['diretor'] . "\n";
$relatorio .= "Operacional = " . $avaliacao['operacional'] . "\n\n";
$relatorio .= "//Legenda\n";
$relatorio .= "✅ Missão concluída\n";
$relatorio .= "❌ Não foi na missão\n";
$relatorio .= "➖ Não estava no time\n";
$relatorio .= "⬜ Não registrado\n\n";
$relatorio .= "---------------------------------------------\n";
$relatorio .= "💀 *CAVEIRA TITULAR* 💀\n\n";

$num = 1;
foreach ($caveiras as $cav) {
    if ($cav['tipo_caveira'] == 'titular') {
        $relatorio .= ($num <= 10 ? "▪️" : "") . str_pad($num, 2, "0", STR_PAD_LEFT) . ".  💀 " . $cav['nome_colete'] . " ";
        foreach ($eventos as $evt) {
            $p = $presencas[$cav['id']][$evt['id']] ?? null;
            $relatorio .= $p === null ? "⬜ " : ($p == 'sim' ? "✅ " : ($p == 'nao' ? "❌ " : "➖ "));
        }
        $relatorio .= "\n";
        $num++;
    }
}

$relatorio .= "\n---------------------------------------------\n";
$relatorio .= "🪖 *SUPLENTES* 🪖\n\n";

foreach ($caveiras as $cav) {
    if ($cav['tipo_caveira'] == 'suplente') {
        $relatorio .= str_pad($num, 2, "0", STR_PAD_LEFT) . ". 🪖 " . $cav['nome_colete'] . " ";
        foreach ($eventos as $evt) {
            $p = $presencas[$cav['id']][$evt['id']] ?? null;
            $relatorio .= $p === null ? "⬜ " : ($p == 'sim' ? "✅ " : ($p == 'nao' ? "❌ " : "➖ "));
        }
        $relatorio .= "\n";
        $num++;
    }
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
</script>

<?php require_once '../includes/footer.php'; ?>
