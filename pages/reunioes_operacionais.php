<?php
$page_title = "Reuniões Operacionais";
require_once '../config/database.php';
require_once '../includes/header.php';

// Verificar permissão
verificar_acesso(['admin', 'CMD Operacional', 'Operacional']);

$usuario_atual = obter_usuario_logado();

// Determinar regional
if (is_admin()) {
    $sql_regionais = "SELECT * FROM regionais ORDER BY nome_regional";
    $result_regionais = $conn->query($sql_regionais);
    $regional_selecionada = isset($_GET['regional_id']) ? intval($_GET['regional_id']) : 0;
} else {
    // Operacional vê apenas sua regional
    $regional_selecionada = $usuario_atual['regional_id'];
}

// Buscar subdietores da regional selecionada
$subdietores = [];
if ($regional_selecionada > 0) {
    $sql_subdietores = "SELECT u.codigo, u.nome_colete, d.nome_divisao 
                        FROM usuarios u
                        INNER JOIN divisoes d ON u.divisao_id = d.codigo
                        WHERE u.cargo = 'Subdiretor' AND u.regional_id = ?
                        ORDER BY u.nome_colete";
    $stmt_sub = $conn->prepare($sql_subdietores);
    $stmt_sub->bind_param("i", $regional_selecionada);
    $stmt_sub->execute();
    $result_sub = $stmt_sub->get_result();
    
    while ($row = $result_sub->fetch_assoc()) {
        $subdietores[] = $row;
    }
}

// Buscar reuniões cadastradas
$reunioes = [];
if ($regional_selecionada > 0) {
    $sql_reunioes = "SELECT * FROM reunioes_operacionais 
                     WHERE regional_id = ? 
                     ORDER BY data DESC";
    $stmt_reunioes = $conn->prepare($sql_reunioes);
    $stmt_reunioes->bind_param("i", $regional_selecionada);
    $stmt_reunioes->execute();
    $result_reunioes = $stmt_reunioes->get_result();
    
    while ($row = $result_reunioes->fetch_assoc()) {
        $reunioes[] = $row;
    }
}
?>

<?php if (is_admin()): ?>
<div class="card mb-20">
    <div class="card-body">
        <form method="GET" action="reunioes_operacionais.php">
            <div class="form-row">
                <div class="form-group">
                    <label for="regional_id">Selecione a Regional</label>
                    <select id="regional_id" name="regional_id" class="form-control" onchange="this.form.submit()">
                        <option value="">Selecione uma regional...</option>
                        <?php 
                        if ($result_regionais && $result_regionais->num_rows > 0):
                            while ($regional = $result_regionais->fetch_assoc()): 
                        ?>
                            <option value="<?php echo $regional['codigo']; ?>" 
                                <?php echo ($regional_selecionada == $regional['codigo']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($regional['nome_regional']); ?>
                            </option>
                        <?php 
                            endwhile;
                        endif; 
                        ?>
                    </select>
                </div>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if ($regional_selecionada <= 0): ?>
<div class="card">
    <div class="card-body text-center">
        <i class="fas fa-info-circle" style="font-size: 48px; color: var(--primary-color); margin-bottom: 20px;"></i>
        <h3 style="color: var(--text-primary);">Selecione uma Regional</h3>
        <p style="color: var(--text-secondary);">
            Por favor, selecione uma regional acima para gerenciar as reuniões operacionais.
        </p>
    </div>
</div>
<?php require_once '../includes/footer.php'; exit(); ?>
<?php endif; ?>

<?php if (empty($subdietores)): ?>
<div class="alert alert-warning">
    <i class="fas fa-exclamation-triangle"></i>
    Nenhum subdiretor cadastrado para esta regional. As reuniões operacionais precisam de subdietores para registrar presenças.
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h3>
            <i class="fas fa-handshake"></i> Cadastro de Reunião Operacional
        </h3>
    </div>
    <div class="card-body">
        <form action="/cloud/actions/reuniao_operacional_action.php" method="POST" id="formReuniao">
            <input type="hidden" name="acao" value="cadastrar">
            <input type="hidden" name="codigo" id="codigo">
            <input type="hidden" name="regional_id" value="<?php echo $regional_selecionada; ?>">

            <div class="form-row">
                <div class="form-group">
                    <label for="data">
                        Data da Reunião <span style="color: var(--danger-color);">*</span>
                    </label>
                    <input 
                        type="date" 
                        id="data" 
                        name="data" 
                        class="form-control" 
                        required
                    >
                </div>
            </div>

            <div class="form-group">
                <label for="descricao">
                    Descrição / Ata da Reunião <span style="color: var(--danger-color);">*</span>
                </label>
                <textarea 
                    id="descricao" 
                    name="descricao" 
                    class="form-control" 
                    rows="5"
                    placeholder="Digite a ata da reunião..."
                    required
                ></textarea>
            </div>

            <?php if (!empty($subdietores)): ?>
            <h4 style="color: var(--text-primary); margin-top: 20px; margin-bottom: 15px;">
                <i class="fas fa-check-square"></i> Presença dos Subdietores
            </h4>

            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 15px;">
                <?php foreach ($subdietores as $subdiretor): ?>
                <div style="background-color: var(--dark-bg); padding: 15px; border-radius: 8px; border: 1px solid var(--border-color);">
                    <div style="margin-bottom: 10px;">
                        <strong style="color: var(--text-primary);">
                            <?php echo htmlspecialchars($subdiretor['nome_colete']); ?>
                        </strong>
                        <br>
                        <small style="color: var(--text-secondary);">
                            <?php echo htmlspecialchars($subdiretor['nome_divisao']); ?>
                        </small>
                    </div>
                    <div style="display: flex; gap: 10px;">
                        <label style="flex: 1; cursor: pointer;">
                            <input 
                                type="radio" 
                                name="presenca[<?php echo $subdiretor['codigo']; ?>]" 
                                value="Presente"
                                required
                            > Presente
                        </label>
                        <label style="flex: 1; cursor: pointer;">
                            <input 
                                type="radio" 
                                name="presenca[<?php echo $subdiretor['codigo']; ?>]" 
                                value="Falta"
                                required
                            > Falta
                        </label>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <div class="form-actions">
                <button type="submit" class="btn btn-success" <?php echo empty($subdietores) ? 'disabled' : ''; ?>>
                    <i class="fas fa-save"></i> Salvar Reunião
                </button>
                <button type="button" class="btn btn-secondary" onclick="limparFormulario()">
                    <i class="fas fa-eraser"></i> Limpar
                </button>
            </div>
        </form>
    </div>
</div>
<!-- Lista de Reuniões -->
<div class="search-section">
    <div class="card">
        <div class="card-header">
            <h3>
                <i class="fas fa-list"></i> Reuniões Cadastradas
            </h3>
        </div>
        <div class="card-body">
            <div class="search-box">
                <input 
                    type="date" 
                    id="busca_data" 
                    class="form-control" 
                    placeholder="Buscar por data..."
                >
                <button class="btn btn-primary" onclick="buscarPorData()">
                    <i class="fas fa-search"></i> Buscar
                </button>
            </div>

            <?php if (!empty($reunioes)): ?>
                <?php foreach ($reunioes as $reuniao): ?>
                <div class="card" style="margin-bottom: 20px;" data-date="<?php echo $reuniao['data']; ?>">
                    <div class="card-header" style="background-color: var(--dark-bg);">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <i class="fas fa-calendar-alt" style="color: var(--primary-color);"></i>
                                <strong style="margin-left: 10px; color: var(--text-primary);">
                                    Reunião de <?php echo date('d/m/Y', strtotime($reuniao['data'])); ?>
                                </strong>
                            </div>
                            <div>
                                <button 
                                    class="btn btn-sm btn-primary" 
                                    onclick="editarReuniao(<?php echo $reuniao['codigo']; ?>)"
                                >
                                    <i class="fas fa-edit"></i> Editar
                                </button>
                                <button 
                                    class="btn btn-sm btn-danger" 
                                    onclick="excluirReuniao(<?php echo $reuniao['codigo']; ?>)"
                                >
                                    <i class="fas fa-trash"></i> Excluir
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <h4 style="color: var(--text-primary); margin-bottom: 10px;">Ata da Reunião:</h4>
                        <p style="color: var(--text-secondary); margin-bottom: 20px; white-space: pre-line;">
                            <?php echo nl2br(htmlspecialchars($reuniao['descricao'])); ?>
                        </p>

                        <?php
                        // Buscar presenças
                        $sql_presencas = "SELECT p.*, u.nome_colete, d.nome_divisao 
                                         FROM presencas_reuniao_operacional p
                                         INNER JOIN usuarios u ON p.subdiretor_id = u.codigo
                                         INNER JOIN divisoes d ON u.divisao_id = d.codigo
                                         WHERE p.reuniao_id = ?
                                         ORDER BY u.nome_colete";
                        $stmt_pres = $conn->prepare($sql_presencas);
                        $stmt_pres->bind_param("i", $reuniao['codigo']);
                        $stmt_pres->execute();
                        $result_pres = $stmt_pres->get_result();
                        
                        $presentes = 0;
                        $faltas = 0;
                        ?>

                        <h4 style="color: var(--text-primary); margin-bottom: 10px;">Lista de Presença:</h4>
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Subdiretor</th>
                                        <th>Divisão</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($presenca = $result_pres->fetch_assoc()): 
                                        if ($presenca['status'] == 'Presente') $presentes++;
                                        else $faltas++;
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($presenca['nome_colete']); ?></td>
                                        <td><?php echo htmlspecialchars($presenca['nome_divisao']); ?></td>
                                        <td>
                                            <span class="badge <?php echo ($presenca['status'] == 'Presente') ? 'badge-success' : 'badge-danger'; ?>">
                                                <?php echo $presenca['status']; ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>

                        <div style="margin-top: 15px; display: flex; gap: 20px;">
                            <div style="color: var(--text-secondary);">
                                <i class="fas fa-check-circle" style="color: var(--success-color);"></i>
                                <strong>Presentes:</strong> <?php echo $presentes; ?>
                            </div>
                            <div style="color: var(--text-secondary);">
                                <i class="fas fa-times-circle" style="color: var(--danger-color);"></i>
                                <strong>Faltas:</strong> <?php echo $faltas; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
            <p class="text-center" style="color: var(--text-secondary); padding: 20px;">
                Nenhuma reunião operacional cadastrada para esta regional.
            </p>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function limparFormulario() {
    document.getElementById('formReuniao').reset();
    document.getElementById('codigo').value = '';
    document.querySelector('input[name="acao"]').value = 'cadastrar';
}

function buscarPorData() {
    const dataBusca = document.getElementById('busca_data').value;
    const cards = document.querySelectorAll('[data-date]');
    
    cards.forEach(card => {
        const cardDate = card.getAttribute('data-date');
        if (!dataBusca || cardDate === dataBusca) {
            card.style.display = 'block';
        } else {
            card.style.display = 'none';
        }
    });
}

function excluirReuniao(codigo) {
    if (confirmarExclusao('Tem certeza que deseja excluir esta reunião operacional?')) {
        window.location.href = `/cloud/actions/reuniao_operacional_action.php?acao=excluir&codigo=${codigo}&regional_id=<?php echo $regional_selecionada; ?>`;
    }
}

function editarReuniao(codigo) {
    alert('Funcionalidade de edição será implementada. Por enquanto, exclua e cadastre novamente.');
}
</script>

<?php require_once '../includes/footer.php'; ?>