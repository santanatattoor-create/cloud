<?php
$page_title = "Cadastro de Insights";
require_once '../config/database.php';
require_once '../includes/header.php';

// Verificar permissão
verificar_acesso(['admin', 'CMD Operacional', 'Operacional', 'Subdiretor']);

$usuario_atual = obter_usuario_logado();

// Subdiretor só vê sua divisão
$divisao_bloqueada = null;
$divisao_nome = '';

if (is_subdiretor()) {
    $divisao_bloqueada = $usuario_atual['divisao_id'];
    
    // Buscar nome da divisão
    $sql_div = "SELECT nome_divisao FROM divisoes WHERE codigo = ?";
    $stmt_div = $conn->prepare($sql_div);
    $stmt_div->bind_param("i", $divisao_bloqueada);
    $stmt_div->execute();
    $result_div = $stmt_div->get_result();
    
    if ($result_div->num_rows > 0) {
        $row_div = $result_div->fetch_assoc();
        $divisao_nome = $row_div['nome_divisao'];
    }
}

// Buscar divisões para o dropdown
if (is_admin()) {
    $sql_divisoes = "SELECT d.*, r.nome_regional 
                     FROM divisoes d
                     INNER JOIN regionais r ON d.regional_id = r.codigo
                     ORDER BY r.nome_regional, d.nome_divisao";
} elseif (is_operacional()) {
    $regional_id = $usuario_atual['regional_id'];
    $sql_divisoes = "SELECT d.*, r.nome_regional 
                     FROM divisoes d
                     INNER JOIN regionais r ON d.regional_id = r.codigo
                     WHERE d.regional_id = $regional_id
                     ORDER BY d.nome_divisao";
} else {
    // Subdiretor - apenas sua divisão
    $sql_divisoes = "SELECT d.*, r.nome_regional 
                     FROM divisoes d
                     INNER JOIN regionais r ON d.regional_id = r.codigo
                     WHERE d.codigo = $divisao_bloqueada";
}
$result_divisoes = $conn->query($sql_divisoes);

// Buscar insights cadastrados
if (is_admin()) {
    $sql_insights = "SELECT i.*, d.nome_divisao, r.nome_regional 
                     FROM insights i
                     INNER JOIN divisoes d ON i.divisao_id = d.codigo
                     INNER JOIN regionais r ON d.regional_id = r.codigo
                     ORDER BY i.data_cadastro DESC";
} elseif (is_operacional()) {
    $regional_id = $usuario_atual['regional_id'];
    $sql_insights = "SELECT i.*, d.nome_divisao, r.nome_regional 
                     FROM insights i
                     INNER JOIN divisoes d ON i.divisao_id = d.codigo
                     INNER JOIN regionais r ON d.regional_id = r.codigo
                     WHERE d.regional_id = $regional_id
                     ORDER BY i.data_cadastro DESC";
} else {
    // Subdiretor
    $sql_insights = "SELECT i.*, d.nome_divisao, r.nome_regional 
                     FROM insights i
                     INNER JOIN divisoes d ON i.divisao_id = d.codigo
                     INNER JOIN regionais r ON d.regional_id = r.codigo
                     WHERE i.divisao_id = $divisao_bloqueada
                     ORDER BY i.data_cadastro DESC";
}
$result_insights = $conn->query($sql_insights);
?>

<div class="card">
    <div class="card-header">
        <h3>
            <i class="fas fa-chart-line"></i> Cadastro de Presença em Insights
        </h3>
    </div>
    <div class="card-body">
        <?php if (is_subdiretor()): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i>
            Você está cadastrando insights apenas para sua divisão: <strong><?php echo htmlspecialchars($divisao_nome); ?></strong>
        </div>
        <?php endif; ?>

        <form action="../actions/insight_action.php" method="POST" id="formInsight">
            <input type="hidden" name="acao" value="cadastrar">
            <input type="hidden" name="codigo" id="codigo">

            <div class="form-row">
                <div class="form-group">
                    <label for="divisao_id">
                        Divisão <span style="color: var(--danger-color);">*</span>
                    </label>
                    <?php if (is_subdiretor()): ?>
                        <input 
                            type="text" 
                            class="form-control" 
                            value="<?php echo htmlspecialchars($divisao_nome); ?>"
                            readonly
                            style="background-color: #1a1f2e;"
                        >
                        <input type="hidden" name="divisao_id" id="divisao_id" value="<?php echo $divisao_bloqueada; ?>">
                    <?php else: ?>
                        <select id="divisao_id" name="divisao_id" class="form-control" required>
                            <option value="">Selecione...</option>
                            <?php 
                            if ($result_divisoes && $result_divisoes->num_rows > 0):
                                $result_divisoes->data_seek(0);
                                while ($divisao = $result_divisoes->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $divisao['codigo']; ?>">
                                    <?php echo htmlspecialchars($divisao['nome_regional'] . ' - ' . $divisao['nome_divisao']); ?>
                                </option>
                            <?php 
                                endwhile;
                            endif; 
                            ?>
                        </select>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="numero_insight">
                        Número do Insight <span style="color: var(--danger-color);">*</span>
                    </label>
                    <input 
                        type="text" 
                        id="numero_insight" 
                        name="numero_insight" 
                        class="form-control" 
                        placeholder="Ex: 2024-001, Semana 01, etc"
                        required
                    >
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="total_integrantes">
                        Total de Integrantes (Camiseta, PP e Meio) <span style="color: var(--danger-color);">*</span>
                    </label>
                    <input 
                        type="number" 
                        id="total_integrantes" 
                        name="total_integrantes" 
                        class="form-control" 
                        placeholder="Digite o total de integrantes"
                        min="0"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="total_respostas">
                        Total de Respostas <span style="color: var(--danger-color);">*</span>
                    </label>
                    <input 
                        type="number" 
                        id="total_respostas" 
                        name="total_respostas" 
                        class="form-control" 
                        placeholder="Digite o total de respostas"
                        min="0"
                        required
                    >
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-save"></i> Salvar
                </button>
                <button type="button" class="btn btn-secondary" onclick="limparFormulario()">
                    <i class="fas fa-eraser"></i> Limpar
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Seção de Consulta -->
<div class="search-section">
    <div class="card">
        <div class="card-header">
            <h3>
                <i class="fas fa-search"></i> Consultar Insights
            </h3>
        </div>
        <div class="card-body">
            <div class="search-box">
                <input 
                    type="text" 
                    id="busca_insight" 
                    class="form-control" 
                    placeholder="Buscar por número do insight..."
                >
                <button class="btn btn-primary" onclick="buscarNaTabela('busca_insight', 'tabelaInsights', 1)">
                    <i class="fas fa-search"></i> Buscar
                </button>
            </div>

            <div class="table-responsive">
                <table id="tabelaInsights">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Nº Insight</th>
                            <th>Regional</th>
                            <th>Divisão</th>
                            <th>Total Integrantes</th>
                            <th>Total Respostas</th>
                            <th>% Participação</th>
                            <th>Data Cadastro</th>
                            <th width="150">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result_insights && $result_insights->num_rows > 0): ?>
                            <?php while ($insight = $result_insights->fetch_assoc()): 
                                $percentual = $insight['total_integrantes'] > 0 
                                    ? round(($insight['total_respostas'] / $insight['total_integrantes']) * 100, 2)
                                    : 0;
                            ?>
                            <tr>
                                <td><?php echo $insight['codigo']; ?></td>
                                <td><strong><?php echo htmlspecialchars($insight['numero_insight']); ?></strong></td>
                                <td><?php echo htmlspecialchars($insight['nome_regional']); ?></td>
                                <td><?php echo htmlspecialchars($insight['nome_divisao']); ?></td>
                                <td><?php echo $insight['total_integrantes']; ?></td>
                                <td><?php echo $insight['total_respostas']; ?></td>
                                <td>
                                    <span class="badge <?php 
                                        echo $percentual >= 70 ? 'badge-success' : 
                                            ($percentual >= 50 ? 'badge-primary' : 'badge-danger'); 
                                    ?>">
                                        <?php echo $percentual; ?>%
                                    </span>
                                </td>
                                <td><?php echo date('d/m/Y H:i', strtotime($insight['data_cadastro'])); ?></td>
                                <td>
                                    <button 
                                        class="btn btn-sm btn-primary" 
                                        onclick='editarInsight(<?php echo json_encode($insight); ?>)'
                                        title="Editar"
                                    >
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button 
                                        class="btn btn-sm btn-danger" 
                                        onclick="excluirInsight(<?php echo $insight['codigo']; ?>)"
                                        title="Excluir"
                                    >
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" class="text-center">Nenhum insight cadastrado</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
// Função para editar insight
function editarInsight(insight) {
    document.getElementById('codigo').value = insight.codigo;
    
    <?php if (!is_subdiretor()): ?>
    document.getElementById('divisao_id').value = insight.divisao_id;
    <?php endif; ?>
    
    document.getElementById('numero_insight').value = insight.numero_insight;
    document.getElementById('total_integrantes').value = insight.total_integrantes;
    document.getElementById('total_respostas').value = insight.total_respostas;
    document.querySelector('input[name="acao"]').value = 'editar';
    
    // Scroll para o formulário
    window.scrollTo({ top: 0, behavior: 'smooth' });
    
    // Foco no campo
    document.getElementById('numero_insight').focus();
}

// Função para excluir insight
function excluirInsight(codigo) {
    if (confirmarExclusao('Tem certeza que deseja excluir este insight?')) {
        window.location.href = `../actions/insight_action.php?acao=excluir&codigo=${codigo}`;
    }
}

// Função para limpar formulário
function limparFormulario() {
    document.getElementById('formInsight').reset();
    document.getElementById('codigo').value = '';
    document.querySelector('input[name="acao"]').value = 'cadastrar';
}

// Inicializar busca na tabela
document.addEventListener('DOMContentLoaded', function() {
    buscarNaTabela('busca_insight', 'tabelaInsights', 1);
});
</script>

<?php require_once '../includes/footer.php'; ?>