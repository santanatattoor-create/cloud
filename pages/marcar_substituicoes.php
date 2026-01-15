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

// Buscar nome da regional
$sql_regional = "SELECT nome_regional FROM regionais WHERE codigo = ?";
$stmt_regional = $conn->prepare($sql_regional);
$stmt_regional->bind_param("i", $regional_id);
$stmt_regional->execute();
$regional = $stmt_regional->get_result()->fetch_assoc();

if (!$regional) {
    header("Location: /cloud/pages/caveiras.php?erro=" . urlencode("Regional não encontrada"));
    exit();
}

$page_title = "Marcar Substituições - " . $regional['nome_regional'];
require_once '../includes/header.php';

// Processar ação de limpar presenças
if ($acao == 'limpar' && isset($_GET['caveira_id'])) {
    $caveira_id = intval($_GET['caveira_id']);
    
    // Verificar se caveira pertence à regional
    $sql_check = "SELECT nome_colete FROM caveiras WHERE codigo = ? AND regional_id = ? AND status = 'ativo'";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("ii", $caveira_id, $regional_id);
    $stmt_check->execute();
    $caveira = $stmt_check->get_result()->fetch_assoc();
    
    if ($caveira) {
        // Limpar TODAS as presenças antigas deste caveira
        $sql_limpar = "DELETE FROM presencas_caveira WHERE caveira_id = ?";
        $stmt_limpar = $conn->prepare($sql_limpar);
        $stmt_limpar->bind_param("i", $caveira_id);
        
        if ($stmt_limpar->execute()) {
            $mensagem_sucesso = "Presenças antigas de '{$caveira['nome_colete']}' foram removidas. Ele aparecerá com ➖ em todas as reuniões passadas até você registrar novas presenças.";
        }
    }
}

// Buscar caveiras
$sql_caveiras = "SELECT c.codigo, c.nome_colete, c.tipo, c.posicao, 
                 COUNT(pc.codigo) as total_presencas
                 FROM caveiras c
                 LEFT JOIN presencas_caveira pc ON c.codigo = pc.caveira_id
                 WHERE c.regional_id = ?
                 GROUP BY c.codigo, c.nome_colete, c.tipo, c.posicao
                 ORDER BY c.tipo, c.posicao";
$stmt_caveiras = $conn->prepare($sql_caveiras);
$stmt_caveiras->bind_param("i", $regional_id);
$stmt_caveiras->execute();
$caveiras = $stmt_caveiras->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<div class="main-content">
    <div class="content-header">
        <div class="header-title">
            <h1><i class="fas fa-exchange-alt"></i> Marcar Caveiras Substituídos</h1>
            <p class="subtitle">Regional: <?php echo htmlspecialchars($regional['nome_regional']); ?></p>
        </div>
    </div>

    <?php if (isset($mensagem_sucesso)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <?php echo $mensagem_sucesso; ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-info-circle"></i> Como usar</h2>
        </div>
        <div class="card-body">
            <div style="background: #fff3cd; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                <strong>⚠️ QUANDO USAR ESTA FERRAMENTA:</strong>
                <ul style="margin: 10px 0 0 20px;">
                    <li>Você <strong>substituiu</strong> um integrante por <strong>outra pessoa</strong></li>
                    <li>Editou o nome na Equipe Caveira</li>
                    <li>O novo integrante está <strong>herdando</strong> as presenças do anterior</li>
                    <li>Você quer que o novo apareça com <strong>➖</strong> nas reuniões antigas</li>
                </ul>
            </div>
            
            <div style="background: #d1ecf1; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                <strong>📋 PASSOS:</strong>
                <ol style="margin: 10px 0 0 20px;">
                    <li>Encontre o caveira que foi <strong>substituído</strong> na lista abaixo</li>
                    <li>Clique no botão <strong>"🔄 Marcar como Novo"</strong></li>
                    <li>Confirme a ação</li>
                    <li><strong>Pronto!</strong> Ele aparecerá com ➖ em todas as reuniões passadas</li>
                    <li>Depois, registre as presenças das próximas reuniões normalmente</li>
                </ol>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-users"></i> Equipe Caveira</h2>
        </div>
        <div class="card-body">
            <?php if (empty($caveiras)): ?>
                <p style="text-align: center; padding: 40px;">Nenhum caveira cadastrado.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Posição</th>
                                <th>Tipo</th>
                                <th>Nome</th>
                                <th>Presenças Registradas</th>
                                <th>Ação</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $tipo_atual = '';
                            foreach ($caveiras as $cav): 
                                if ($cav['tipo'] != $tipo_atual):
                                    $tipo_atual = $cav['tipo'];
                            ?>
                                <tr style="background: #2a2f3e;">
                                    <td colspan="5">
                                        <strong><?php echo $cav['tipo'] == 'Titular' ? '💀 TITULARES' : '🪖 SUPLENTES'; ?></strong>
                                    </td>
                                </tr>
                            <?php endif; ?>
                                <tr>
                                    <td><?php echo str_pad($cav['posicao'], 2, "0", STR_PAD_LEFT); ?></td>
                                    <td><?php echo $cav['tipo']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($cav['nome_colete']); ?></strong></td>
                                    <td>
                                        <?php if ($cav['total_presencas'] > 0): ?>
                                            <span style="color: #28a745;">✅ <?php echo $cav['total_presencas']; ?> presença(s)</span>
                                        <?php else: ?>
                                            <span style="color: #6c757d;">➖ Nenhuma presença</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($cav['total_presencas'] > 0): ?>
                                            <button 
                                                onclick="if(confirm('⚠️ ATENÇÃO!\n\nIsso vai REMOVER TODAS as presenças anteriores de \'<?php echo htmlspecialchars($cav['nome_colete']); ?>\'.\n\nEle aparecerá com ➖ em todas as reuniões antigas.\n\nTem certeza que deseja continuar?')) { window.location.href='?acao=limpar&regional_id=<?php echo $regional_id; ?>&caveira_id=<?php echo $cav['codigo']; ?>'; }"
                                                class="btn btn-sm btn-warning"
                                                title="Marcar como novo integrante (limpar presenças antigas)"
                                            >
                                                <i class="fas fa-exchange-alt"></i> 🔄 Marcar como Novo
                                            </button>
                                        <?php else: ?>
                                            <span style="color: #6c757d; font-size: 12px;">Sem presenças antigas</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div style="margin-top: 20px;">
        <a href="/cloud/pages/caveiras.php?regional_id=<?php echo $regional_id; ?>" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Voltar para Equipe Caveira
        </a>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
