<?php
$page_title = "Relatórios";
require_once '../config/database.php';
require_once '../includes/header.php';

$usuario_atual = obter_usuario_logado();

// Determinar regional para filtros
$regional_filtro = 0;
$divisao_filtro = 0;

if (is_operacional() || is_caveira()) {
    $regional_filtro = $usuario_atual['regional_id'];
} elseif (is_subdiretor()) {
    $divisao_filtro = $usuario_atual['divisao_id'];
}

// Buscar regionais para filtro (apenas admin)
if (is_admin()) {
    $sql_regionais = "SELECT * FROM regionais ORDER BY nome_regional";
    $result_regionais = $conn->query($sql_regionais);
}
?>

<div class="card">
    <div class="card-header">
        <h3>
            <i class="fas fa-file-alt"></i> Relatórios do Sistema
        </h3>
    </div>
    <div class="card-body">
        <p style="color: var(--text-secondary); margin-bottom: 20px;">
            Selecione o tipo de relatório que deseja visualizar de acordo com seu nível de acesso.
        </p>

        <?php if (is_admin()): ?>
        <div class="form-group">
            <label for="filtro_regional_admin">Filtrar por Regional (Opcional)</label>
            <select id="filtro_regional_admin" class="form-control">
                <option value="">Todas as Regionais</option>
                <?php 
                if ($result_regionais && $result_regionais->num_rows > 0):
                    while ($regional = $result_regionais->fetch_assoc()): 
                ?>
                    <option value="<?php echo $regional['codigo']; ?>">
                        <?php echo htmlspecialchars($regional['nome_regional']); ?>
                    </option>
                <?php 
                    endwhile;
                endif; 
                ?>
            </select>
        </div>
        <?php endif; ?>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-top: 20px;">
            
            <!-- ============================================ -->
            <!-- CARDS PARA ADMIN / OPERACIONAL / CAVEIRA    -->
            <!-- ============================================ -->
            <?php if (is_admin() || is_operacional() || is_caveira()): ?>
            
            <!-- Card 1: Presenças Caveiras -->
            <div class="card" style="background-color: var(--dark-bg); cursor: pointer;" onclick="mostrarRelatorio('caveiras')">
                <div class="card-body text-center">
                    <i class="fas fa-user-secret" style="font-size: 48px; color: var(--success-color); margin-bottom: 15px;"></i>
                    <h4 style="color: var(--text-primary);">Presenças Caveiras</h4>
                    <p style="color: var(--text-secondary); font-size: 14px;">
                        Relatório de presenças em reuniões e missões da equipe Caveira
                    </p>
                </div>
            </div>

            <!-- Card 2: AVALIAÇÃO CAVEIRAS -->
            <div class="card" style="background-color: var(--dark-bg); cursor: pointer;" onclick="window.location.href='/cloud/pages/avaliacoes_caveira.php'">
                <div class="card-body text-center">
                    <i class="fas fa-skull" style="font-size: 48px; color: var(--danger-color); margin-bottom: 15px;"></i>
                    <h4 style="color: var(--text-primary);">Avaliação Caveiras</h4>
                    <p style="color: var(--text-secondary); font-size: 14px;">
                        Avaliação semestral dos caveiras - Reuniões e Missões
                    </p>
                </div>
            </div>
            
            <?php endif; ?>
            <!-- FIM DOS CARDS CAVEIRA -->

            <!-- ============================================ -->
            <!-- CARDS PARA ADMIN / OPERACIONAL              -->
            <!-- ============================================ -->
            <?php if (is_admin() || is_operacional()): ?>
            
            <!-- Relatório de Reuniões Operacionais -->
            <div class="card" style="background-color: var(--dark-bg); cursor: pointer;" onclick="mostrarRelatorio('reunioes_operacionais')">
                <div class="card-body text-center">
                    <i class="fas fa-handshake" style="font-size: 48px; color: var(--primary-color); margin-bottom: 15px;"></i>
                    <h4 style="color: var(--text-primary);">Reuniões Operacionais</h4>
                    <p style="color: var(--text-secondary); font-size: 14px;">
                        Relatório de presenças dos subdietores nas reuniões
                    </p>
                </div>
            </div>
            
            <?php endif; ?>

            <!-- ============================================ -->
            <!-- CARDS PARA ADMIN / OPERACIONAL / SUBDIRETOR -->
            <!-- ============================================ -->
            <?php if (is_admin() || is_operacional() || is_subdiretor()): ?>
            
            <!-- Relatório de Insights -->
            <div class="card" style="background-color: var(--dark-bg); cursor: pointer;" onclick="mostrarRelatorio('insights')">
                <div class="card-body text-center">
                    <i class="fas fa-chart-line" style="font-size: 48px; color: var(--warning-color); margin-bottom: 15px;"></i>
                    <h4 style="color: var(--text-primary);">Participação em Insights</h4>
                    <p style="color: var(--text-secondary); font-size: 14px;">
                        Gráficos e estatísticas de participação nos insights
                    </p>
                </div>
            </div>
            
            <?php endif; ?>
            
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
