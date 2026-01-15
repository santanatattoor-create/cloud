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
    SELECT a.*, r.nome_regional, r.codigo as regional_codigo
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
        'origem' => 'novo'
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
        'id' => 'antigo_' . $evt['codigo'],
        'tipo' => strtolower($evt['tipo']) == 'reunião' ? 'reuniao' : 'missao',
        'data_evento' => $evt['data'],
        'titulo' => $evt['tipo'] . ' - ' . date('d/m/Y', strtotime($evt['data'])),
        'ordem' => 1000 + $index,
        'origem' => 'antigo',
        'codigo_reuniao' => $evt['codigo']
    ];
}

// Ordenar eventos por data
usort($eventos, function($a, $b) {
    return strtotime($a['data_evento']) - strtotime($b['data_evento']);
});

// Buscar caveiras
$sql_caveiras = "
    SELECT codigo as id, nome_colete, tipo as tipo_caveira, posicao as numero_caveira
    FROM caveiras
    WHERE regional_id = ?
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
            $sql_pres_antigo = "SELECT status FROM presencas_caveira WHERE caveira_id = ? AND reuniao_id = ?";
            $stmt_pres_antigo = $conn->prepare($sql_pres_antigo);
            $stmt_pres_antigo->bind_param("ii", $caveira['id'], $evento['codigo_reuniao']);
            $stmt_pres_antigo->execute();
            $result_pres_antigo = $stmt_pres_antigo->get_result();
            
            if ($row = $result_pres_antigo->fetch_assoc()) {
                $presencas[$caveira['id']][$evento['id']] = ($row['status'] == 'Presente') ? 1 : 0;
            } else {
                $presencas[$caveira['id']][$evento['id']] = null;
            }
        }
    }
}

$page_title = "Presenças - " . $avaliacao['semestre'];
require_once '../includes/header.php';
?>

<div class="main-content">
    <div class="content-header">
        <div class="header-title">
            <h1><i class="fas fa-check-square"></i> Registrar Presenças</h1>
            <p class="subtitle">Regional: <?php echo htmlspecialchars($avaliacao['nome_regional']); ?> - <?php echo htmlspecialchars($avaliacao['semestre']); ?></p>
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
            <h2><i class="fas fa-list"></i> Registrar Presenças por Evento</h2>
        </div>
        <div class="card-body">
            <?php if (empty($eventos)): ?>
                <div style="padding: 40px; text-align: center;">
                    <h3>Nenhum evento cadastrado</h3>
                    <p>Cadastre eventos primeiro para registrar presenças.</p>
                </div>
            <?php elseif (empty($caveiras)): ?>
                <div style="padding: 40px; text-align: center;">
                    <h3>Nenhum caveira cadastrado</h3>
                    <p>Cadastre caveiras primeiro para registrar presenças.</p>
                </div>
            <?php else: ?>
                <form method="POST" action="/cloud/actions/salvar_presencas_action.php" id="formPresencas">
                    <input type="hidden" name="avaliacao_id" value="<?php echo $avaliacao_id; ?>">
                    
                    <div style="margin-bottom: 20px; padding: 15px; background: #e3f2fd; border-radius: 5px;">
                        <strong>📋 Como usar:</strong><br>
                        <strong>✅ Presente</strong> = Caveira estava na equipe e participou<br>
                        <strong>❌ Falta</strong> = Caveira estava na equipe mas não participou<br>
                        <strong>➖ Não estava</strong> = Caveira ainda não fazia parte da equipe nesta data<br>
                        <strong>-- Selecione --</strong> = Mantém o valor anterior (não altera)<br><br>
                        <div style="background: #fff3cd; padding: 10px; border-radius: 4px; margin-top: 10px;">
                            ⚠️ <strong>IMPORTANTE:</strong> Quando há mudança na equipe:
                            <ul style="margin: 5px 0 0 20px;">
                                <li>Para novos caveiras: Marque <strong>"➖ Não estava"</strong> nas reuniões ANTERIORES à entrada dele</li>
                                <li>Para caveiras antigos: DEIXE como está (não precisa alterar)</li>
                                <li>Só altere o que realmente mudou!</li>
                            </ul>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th style="min-width: 200px;">Caveira</th>
                                    <?php foreach ($eventos as $evt): ?>
                                        <th style="text-align: center; min-width: 100px;">
                                            <?php 
                                            $tipo_icon = $evt['tipo'] == 'reuniao' ? '📋' : '🎯';
                                            echo $tipo_icon . ' ' . date('d/m', strtotime($evt['data_evento'])); 
                                            ?>
                                        </th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $tipo_atual = '';
                                foreach ($caveiras as $cav): 
                                    $tipo_cav = strtolower($cav['tipo_caveira']);
                                    if ($tipo_cav != $tipo_atual):
                                        $tipo_atual = $tipo_cav;
                                ?>
                                    <tr style="background: #e9ecef;">
                                        <td colspan="<?php echo count($eventos) + 1; ?>">
                                            <strong><?php echo $tipo_cav == 'titular' ? '💀 TITULARES' : '🪖 SUPLENTES'; ?></strong>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                                    <tr>
                                        <td>
                                            <?php echo str_pad($cav['numero_caveira'], 2, "0", STR_PAD_LEFT); ?>. 
                                            <?php echo htmlspecialchars($cav['nome_colete']); ?>
                                        </td>
                                        <?php foreach ($eventos as $evt): 
                                            $p = $presencas[$cav['id']][$evt['id']] ?? null;
                                            $name = "presenca[{$cav['id']}][{$evt['id']}]";
                                        ?>
                                            <td style="text-align: center;">
                                                <select name="<?php echo $name; ?>" class="form-control" style="max-width: 120px; margin: 0 auto;">
                                                    <option value="">-- Selecione --</option>
                                                    <option value="1" <?php echo $p === 1 ? 'selected' : ''; ?>>✅ Presente</option>
                                                    <option value="0" <?php echo $p === 0 ? 'selected' : ''; ?>>❌ Falta</option>
                                                    <option value="-1" <?php echo $p === -1 ? 'selected' : ''; ?>>➖ Não estava</option>
                                                </select>
                                            </td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="form-actions" style="margin-top: 20px;">
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-save"></i> Salvar Presenças
                        </button>
                        <a href="/cloud/pages/avaliacoes_caveira.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Voltar
                        </a>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
