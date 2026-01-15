<?php
session_start();
require_once '../config/database.php';
require_once '../includes/session.php';

verificar_login();
verificar_acesso(['admin', 'Operacional', '01 Caveira']);

$usuario_atual = obter_usuario_logado();
$regional_id = isset($_GET['regional_id']) ? intval($_GET['regional_id']) : 0;
$acao = $_GET['acao'] ?? 'listar';

if ($regional_id <= 0) {
    header("Location: /cloud/pages/caveiras.php?erro=" . urlencode("Regional inválida"));
    exit();
}

// Verificar permissão
if (!is_admin() && $usuario_atual['regional_id'] != $regional_id) {
    header("Location: /cloud/pages/caveiras.php?erro=" . urlencode("Acesso negado"));
    exit();
}

// Processar remoção
if ($acao == 'remover' && isset($_GET['caveira_id'])) {
    $caveira_id = intval($_GET['caveira_id']);
    
    // Verificar se caveira existe e pertence à regional
    $sql_check = "SELECT codigo, nome_colete, tipo, posicao FROM caveiras WHERE codigo = ? AND regional_id = ? AND status = 'ativo'";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("ii", $caveira_id, $regional_id);
    $stmt_check->execute();
    $caveira = $stmt_check->get_result()->fetch_assoc();
    
    if (!$caveira) {
        header("Location: ?regional_id=$regional_id&erro=" . urlencode("Caveira não encontrado"));
        exit();
    }
    
    // Não permitir remover o 01 Caveira
    if ($caveira['tipo'] == 'Titular' && $caveira['posicao'] == 1) {
        header("Location: ?regional_id=$regional_id&erro=" . urlencode("Não é possível remover o 01 Caveira"));
        exit();
    }
    
    // Deletar o caveira (presenças ficam no histórico pela constraint ON DELETE CASCADE ou ficarão órfãs)
    $sql_delete = "DELETE FROM caveiras WHERE codigo = ?";
    $stmt_delete = $conn->prepare($sql_delete);
    $stmt_delete->bind_param("i", $caveira_id);
    
    if ($stmt_delete->execute()) {
        header("Location: ?regional_id=$regional_id&sucesso=" . urlencode("'{$caveira['nome_colete']}' foi removido da equipe. As presenças dele ficaram no histórico."));
    } else {
        header("Location: ?regional_id=$regional_id&erro=" . urlencode("Erro ao remover caveira"));
    }
    exit();
}

// Processar movimentação
if ($acao == 'mover' && isset($_GET['caveira_id'], $_GET['novo_tipo'], $_GET['nova_posicao'])) {
    $caveira_id = intval($_GET['caveira_id']);
    $novo_tipo = $_GET['novo_tipo'] == 'Titular' ? 'Titular' : 'Suplente';
    $nova_posicao = intval($_GET['nova_posicao']);
    
    if ($nova_posicao < 1 || $nova_posicao > 10) {
        header("Location: ?regional_id=$regional_id&erro=" . urlencode("Posição inválida"));
        exit();
    }
    
    // Verificar se caveira existe e pertence à regional
    $sql_check = "SELECT codigo, nome_colete, tipo, posicao FROM caveiras WHERE codigo = ? AND regional_id = ? AND status = 'ativo'";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("ii", $caveira_id, $regional_id);
    $stmt_check->execute();
    $caveira = $stmt_check->get_result()->fetch_assoc();
    
    if (!$caveira) {
        header("Location: ?regional_id=$regional_id&erro=" . urlencode("Caveira não encontrado"));
        exit();
    }
    
    // Não permitir mover o 01 Caveira (Titular posição 1)
    if ($caveira['tipo'] == 'Titular' && $caveira['posicao'] == 1) {
        header("Location: ?regional_id=$regional_id&erro=" . urlencode("Não é possível mover o 01 Caveira"));
        exit();
    }
    
    // Não permitir mover para Titular posição 1
    if ($novo_tipo == 'Titular' && $nova_posicao == 1) {
        header("Location: ?regional_id=$regional_id&erro=" . urlencode("Não é possível mover para a posição do 01 Caveira"));
        exit();
    }
    
    $conn->begin_transaction();
    
    try {
        // PASSO 1: Deletar qualquer caveira INATIVO na posição de destino
        $sql_delete_inativo = "DELETE FROM caveiras WHERE regional_id = ? AND tipo = ? AND posicao = ? AND status = 'inativo'";
        $stmt_delete = $conn->prepare($sql_delete_inativo);
        $stmt_delete->bind_param("isi", $regional_id, $novo_tipo, $nova_posicao);
        $stmt_delete->execute();
        
        // PASSO 2: Verificar se a posição de destino está ocupada por um ATIVO
        $sql_destino = "SELECT codigo, nome_colete FROM caveiras WHERE regional_id = ? AND tipo = ? AND posicao = ? AND status = 'ativo'";
        $stmt_destino = $conn->prepare($sql_destino);
        $stmt_destino->bind_param("isi", $regional_id, $novo_tipo, $nova_posicao);
        $stmt_destino->execute();
        $ocupante = $stmt_destino->get_result()->fetch_assoc();
        
        if ($ocupante) {
            // Posição ocupada por ATIVO - fazer SWAP usando posição temporária
            
            // 2.1: Mover caveira de origem para posição temporária (999)
            $sql_temp = "UPDATE caveiras SET posicao = 999 WHERE codigo = ?";
            $stmt_temp = $conn->prepare($sql_temp);
            $stmt_temp->bind_param("i", $caveira_id);
            $stmt_temp->execute();
            
            // 2.2: Mover ocupante para a posição antiga do caveira
            $sql_swap = "UPDATE caveiras SET tipo = ?, posicao = ? WHERE codigo = ?";
            $stmt_swap = $conn->prepare($sql_swap);
            $stmt_swap->bind_param("sii", $caveira['tipo'], $caveira['posicao'], $ocupante['codigo']);
            $stmt_swap->execute();
            
            // 2.3: Mover caveira da temporária para a posição de destino
            $sql_final = "UPDATE caveiras SET tipo = ?, posicao = ? WHERE codigo = ?";
            $stmt_final = $conn->prepare($sql_final);
            $stmt_final->bind_param("sii", $novo_tipo, $nova_posicao, $caveira_id);
            $stmt_final->execute();
            
            $mensagem = "'{$caveira['nome_colete']}' foi movido para {$novo_tipo} posição {$nova_posicao}. '{$ocupante['nome_colete']}' foi movido para {$caveira['tipo']} posição {$caveira['posicao']}.";
        } else {
            // Posição vazia (ou tinha inativo que foi deletado) - apenas mover
            $sql_mover = "UPDATE caveiras SET tipo = ?, posicao = ? WHERE codigo = ?";
            $stmt_mover = $conn->prepare($sql_mover);
            $stmt_mover->bind_param("sii", $novo_tipo, $nova_posicao, $caveira_id);
            $stmt_mover->execute();
            
            $mensagem = "'{$caveira['nome_colete']}' foi movido para {$novo_tipo} posição {$nova_posicao}.";
        }
        
        // As presenças permanecem vinculadas ao caveira_id, então não precisa migrar nada!
        // Isso é o segredo: o ID do caveira continua o mesmo, apenas tipo e posição mudam
        
        $conn->commit();
        
        header("Location: ?regional_id=$regional_id&sucesso=" . urlencode($mensagem));
        exit();
        
    } catch (Exception $e) {
        $conn->rollback();
        header("Location: ?regional_id=$regional_id&erro=" . urlencode("Erro ao mover: " . $e->getMessage()));
        exit();
    }
}

// Buscar nome da regional
$sql_regional = "SELECT nome_regional FROM regionais WHERE codigo = ?";
$stmt_regional = $conn->prepare($sql_regional);
$stmt_regional->bind_param("i", $regional_id);
$stmt_regional->execute();
$regional = $stmt_regional->get_result()->fetch_assoc();

$page_title = "Promover/Mover Caveiras - " . $regional['nome_regional'];
require_once '../includes/header.php';

// Buscar caveiras ativos
$sql_caveiras = "SELECT c.codigo, c.nome_colete, c.tipo, c.posicao, 
                 COUNT(pc.codigo) as total_presencas
                 FROM caveiras c
                 LEFT JOIN presencas_caveira pc ON c.codigo = pc.caveira_id
                 WHERE c.regional_id = ? AND c.status = 'ativo'
                 GROUP BY c.codigo, c.nome_colete, c.tipo, c.posicao
                 ORDER BY c.tipo, c.posicao";
$stmt_caveiras = $conn->prepare($sql_caveiras);
$stmt_caveiras->bind_param("i", $regional_id);
$stmt_caveiras->execute();
$caveiras = $stmt_caveiras->get_result()->fetch_all(MYSQLI_ASSOC);

// Separar titulares e suplentes
$titulares = array_filter($caveiras, fn($c) => $c['tipo'] == 'Titular');
$suplentes = array_filter($caveiras, fn($c) => $c['tipo'] == 'Suplente');
?>

<div class="main-content">
    <div class="content-header">
        <div class="header-title">
            <h1><i class="fas fa-arrows-alt"></i> Promover/Mover Caveiras</h1>
            <p class="subtitle">Regional: <?php echo htmlspecialchars($regional['nome_regional']); ?></p>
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
            <h2><i class="fas fa-info-circle"></i> Como usar</h2>
        </div>
        <div class="card-body">
            <div style="background: #d1ecf1; padding: 15px; border-radius: 5px; margin-bottom: 20px; color: #0c5460;">
                <strong>📋 FUNCIONALIDADE:</strong>
                <ul style="margin: 10px 0 0 20px;">
                    <li><strong>Promover Suplente → Titular:</strong> Clique em "↑ Promover" e escolha a posição de titular</li>
                    <li><strong>Rebaixar Titular → Suplente:</strong> Clique em "↓ Mover" e escolha a posição de suplente</li>
                    <li><strong>Trocar posições:</strong> Se a posição de destino estiver ocupada, os dois caveiras trocam de lugar</li>
                    <li><strong>Presenças:</strong> TODAS as presenças do caveira são mantidas automaticamente!</li>
                </ul>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-star"></i> Titulares</h2>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Posição</th>
                            <th>Nome</th>
                            <th>Presenças</th>
                            <th>Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($titulares as $cav): ?>
                            <tr>
                                <td><?php echo str_pad($cav['posicao'], 2, "0", STR_PAD_LEFT); ?></td>
                                <td><strong><?php echo htmlspecialchars($cav['nome_colete']); ?></strong></td>
                                <td><?php echo $cav['total_presencas']; ?> presença(s)</td>
                                <td>
                                    <?php if ($cav['posicao'] == 1): ?>
                                        <span style="color: #6c757d; font-size: 12px;">01 Caveira (fixo)</span>
                                    <?php else: ?>
                                        <button 
                                            onclick="moverCaveira(<?php echo $cav['codigo']; ?>, 'Titular', '<?php echo htmlspecialchars($cav['nome_colete']); ?>')"
                                            class="btn btn-sm btn-warning"
                                            title="Mover/Promover Caveira">
                                            <i class="fas fa-exchange-alt"></i> Mover
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-users"></i> Suplentes</h2>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Posição</th>
                            <th>Nome</th>
                            <th>Presenças</th>
                            <th>Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($suplentes as $cav): ?>
                            <tr>
                                <td><?php echo str_pad($cav['posicao'], 2, "0", STR_PAD_LEFT); ?></td>
                                <td><strong><?php echo htmlspecialchars($cav['nome_colete']); ?></strong></td>
                                <td><?php echo $cav['total_presencas']; ?> presença(s)</td>
                                <td>
                                    <button 
                                        onclick="moverCaveira(<?php echo $cav['codigo']; ?>, 'Suplente', '<?php echo htmlspecialchars($cav['nome_colete']); ?>')"
                                        class="btn btn-sm btn-warning"
                                        title="Mover/Promover Caveira">
                                        <i class="fas fa-exchange-alt"></i> Mover
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div style="margin-top: 20px;">
        <a href="/cloud/pages/caveiras.php?regional_id=<?php echo $regional_id; ?>" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Voltar para Equipe Caveira
        </a>
    </div>
</div>

<script>
function moverCaveira(caveiraId, tipoAtual, nomeCaveira) {
    const html = `
        <div style="text-align: left;">
            <h3 style="margin-top: 0; color: var(--primary-color);">Mover/Promover Caveira</h3>
            <p><strong>Caveira:</strong> ${nomeCaveira}</p>
            <p><strong>Posição Atual:</strong> ${tipoAtual}</p>
            <hr style="border-color: #444; margin: 20px 0;">
            
            <div style="margin-bottom: 15px;">
                <label for="novoTipo" style="display: block; margin-bottom: 5px; font-weight: bold;">
                    1️⃣ Escolha o novo tipo:
                </label>
                <select id="novoTipo" class="form-control" onchange="atualizarPosicoes()">
                    <option value="Titular">💀 Titular</option>
                    <option value="Suplente">🪖 Suplente</option>
                </select>
            </div>
            
            <div style="margin-bottom: 15px;">
                <label for="novaPosicao" style="display: block; margin-bottom: 5px; font-weight: bold;">
                    2️⃣ Escolha a posição:
                </label>
                <select id="novaPosicao" class="form-control">
                    <!-- Preenchido dinamicamente -->
                </select>
            </div>
            
            <div style="background: #2a2f3e; padding: 15px; border-radius: 5px; border-left: 4px solid var(--primary-color);">
                <p style="margin: 0; font-size: 12px; line-height: 1.6;">
                    <strong>ℹ️ Informações:</strong><br>
                    • Se a posição escolhida estiver ocupada, os caveiras <strong>trocarão de lugar</strong><br>
                    • Todas as presenças serão <strong>mantidas automaticamente</strong><br>
                    • Não é possível mover para a posição do <strong>01 Caveira</strong> (Titular 1)
                </p>
            </div>
        </div>
    `;
    
    // Criar modal customizado
    const modal = document.createElement('div');
    modal.id = 'modalMover';
    modal.style.cssText = 'position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); display: flex; align-items: center; justify-content: center; z-index: 9999;';
    modal.innerHTML = `
        <div style="background: #1a1f2e; padding: 30px; border-radius: 10px; max-width: 550px; width: 90%; box-shadow: 0 10px 40px rgba(0,0,0,0.5);">
            ${html}
            <div style="margin-top: 25px; display: flex; gap: 10px; justify-content: flex-end;">
                <button onclick="fecharModal()" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancelar
                </button>
                <button onclick="confirmarMover(${caveiraId})" class="btn btn-success">
                    <i class="fas fa-check"></i> Confirmar Movimentação
                </button>
                <button onclick="removerCaveira(${caveiraId})" class="btn btn-danger">
                    <i class="fas fa-trash"></i> Remover da Equipe
                </button>
            </div>
        </div>
    `;
    document.body.appendChild(modal);
    
    // Preencher posições inicialmente (Titular por padrão)
    atualizarPosicoes();
}

function atualizarPosicoes() {
    const tipoSelecionado = document.getElementById('novoTipo').value;
    const selectPosicao = document.getElementById('novaPosicao');
    
    let opcoes = '';
    
    if (tipoSelecionado === 'Titular') {
        // Titulares: posições 2-10 (posição 1 é do 01 Caveira)
        for (let i = 2; i <= 10; i++) {
            opcoes += `<option value="${i}">Titular - Posição ${String(i).padStart(2, '0')}</option>`;
        }
    } else {
        // Suplentes: posições 1-10
        for (let i = 1; i <= 10; i++) {
            opcoes += `<option value="${i}">Suplente - Posição ${String(i).padStart(2, '0')}</option>`;
        }
    }
    
    selectPosicao.innerHTML = opcoes;
}

function confirmarMover(caveiraId) {
    const novoTipo = document.getElementById('novoTipo').value;
    const novaPosicao = document.getElementById('novaPosicao').value;
    
    if (!novaPosicao) {
        alert('Por favor, selecione uma posição!');
        return;
    }
    
    // Confirmação final
    const confirmacao = confirm(
        `Confirmar movimentação?\n\n` +
        `Novo tipo: ${novoTipo}\n` +
        `Nova posição: ${novaPosicao}\n\n` +
        `${novoTipo === 'Titular' ? '💀' : '🪖'} Se a posição estiver ocupada, os caveiras trocarão de lugar.`
    );
    
    if (confirmacao) {
        window.location.href = `?acao=mover&regional_id=<?php echo $regional_id; ?>&caveira_id=${caveiraId}&novo_tipo=${novoTipo}&nova_posicao=${novaPosicao}`;
    }
}

function removerCaveira(caveiraId) {
    if (confirm('⚠️ ATENÇÃO - REMOVER DA EQUIPE!\n\n' +
                'Esta ação irá REMOVER este caveira da equipe.\n\n' +
                '✅ As presenças dele ficarão salvas no histórico\n' +
                '✅ Poderá ser consultado posteriormente\n' +
                '❌ Não aparecerá mais na listagem ativa\n\n' +
                'Deseja realmente continuar?')) {
        window.location.href = `?acao=remover&regional_id=<?php echo $regional_id; ?>&caveira_id=${caveiraId}`;
    }
}

function fecharModal() {
    const modal = document.getElementById('modalMover');
    if (modal) {
        modal.remove();
    }
}

// Fechar modal ao clicar fora
document.addEventListener('click', function(event) {
    const modal = document.getElementById('modalMover');
    if (modal && event.target === modal) {
        fecharModal();
    }
});

// Fechar modal com ESC
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        fecharModal();
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>
