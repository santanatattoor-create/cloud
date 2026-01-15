<?php
$page_title = "Reuniões e Missões Caveira";
require_once '../config/database.php';
require_once '../includes/header.php';

// Verificar permissão
verificar_acesso(['admin', 'Operacional', '01 Caveira']);

$usuario_atual = obter_usuario_logado();

// Determinar regional
if (is_admin()) {
    $regional_selecionada = isset($_GET['regional_id']) ? intval($_GET['regional_id']) : 0;
} else {
    $regional_selecionada = $usuario_atual['regional_id'];
}

// Buscar caveiras desta regional
$caveiras = [];
if ($regional_selecionada > 0) {
    $sql_caveiras = "SELECT * FROM caveiras WHERE regional_id = ? AND status = 'ativo' ORDER BY tipo, posicao";
    $stmt = $conn->prepare($sql_caveiras);
    $stmt->bind_param("i", $regional_selecionada);
    $stmt->execute();
    $result_caveiras = $stmt->get_result();
    
    while ($row = $result_caveiras->fetch_assoc()) {
        $caveiras[] = $row;
    }
}

// Buscar reuniões/missões
$reunioes = [];
if ($regional_selecionada > 0) {
    $sql_reunioes = "SELECT * FROM reunioes_caveira WHERE regional_id = ? ORDER BY data DESC";
    $stmt = $conn->prepare($sql_reunioes);
    $stmt->bind_param("i", $regional_selecionada);
    $stmt->execute();
    $result_reunioes = $stmt->get_result();
    
    while ($row = $result_reunioes->fetch_assoc()) {
        $reunioes[] = $row;
    }
}
?>

<?php if ($regional_selecionada <= 0): ?>
<div class="card">
    <div class="card-body text-center">
        <i class="fas fa-exclamation-circle" style="font-size: 48px; color: var(--warning-color); margin-bottom: 20px;"></i>
        <h3 style="color: var(--text-primary);">Regional não selecionada</h3>
        <p style="color: var(--text-secondary);">
            Por favor, retorne à página de <a href="caveiras.php">Equipe Caveira</a> e selecione uma regional.
        </p>
    </div>
</div>
<?php require_once '../includes/footer.php'; exit(); ?>
<?php endif; ?>

<?php if (empty($caveiras)): ?>
<div class="alert alert-warning">
    <i class="fas fa-exclamation-triangle"></i>
    Nenhum caveira cadastrado para esta regional. Por favor, cadastre a equipe primeiro na página 
    <a href="caveiras.php?regional_id=<?php echo $regional_selecionada; ?>" style="color: var(--warning-color); text-decoration: underline;">Equipe Caveira</a>.
</div>
<?php require_once '../includes/footer.php'; exit(); ?>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h3>
            <i class="fas fa-plus-circle"></i> Nova Reunião/Missão
        </h3>
    </div>
    <div class="card-body">
        <form action="/cloud/actions/reuniao_caveira_action.php" method="POST" id="formReuniao">
            <input type="hidden" name="acao" value="cadastrar">
            <input type="hidden" name="codigo" id="codigo">
            <input type="hidden" name="regional_id" value="<?php echo $regional_selecionada; ?>">

            <div class="form-row">
                <div class="form-group">
                    <label for="tipo">
                        Tipo <span style="color: var(--danger-color);">*</span>
                    </label>
                    <select id="tipo" name="tipo" class="form-control" required>
                        <option value="">Selecione...</option>
                        <option value="Reunião">Reunião</option>
                        <option value="Missão">Missão</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="data">
                        Data <span style="color: var(--danger-color);">*</span>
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
                    Descrição
                </label>
                <textarea 
                    id="descricao" 
                    name="descricao" 
                    class="form-control" 
                    rows="3"
                    placeholder="Descrição da reunião ou missão"
                ></textarea>
            </div>

            <h4 style="color: var(--text-primary); margin-top: 20px; margin-bottom: 15px;">
                <i class="fas fa-check-square"></i> Presença dos Caveiras
            </h4>

            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 15px;">
                <?php foreach ($caveiras as $caveira): ?>
                <div style="background-color: var(--dark-bg); padding: 15px; border-radius: 8px; border: 1px solid var(--border-color);">
                    <div style="margin-bottom: 10px;">
                        <strong style="color: var(--text-primary);">
                            <?php echo htmlspecialchars($caveira['nome_colete']); ?>
                        </strong>
                        <br>
                        <small style="color: var(--text-secondary);">
                            <?php echo $caveira['tipo'] . ' ' . $caveira['posicao']; ?>
                        </small>
                    </div>
                    <div style="display: flex; gap: 10px;">
                        <label style="flex: 1; cursor: pointer;">
                            <input 
                                type="radio" 
                                name="presenca[<?php echo $caveira['codigo']; ?>]" 
                                value="Presente"
                                required
                            > Presente
                        </label>
                        <label style="flex: 1; cursor: pointer;">
                            <input 
                                type="radio" 
                                name="presenca[<?php echo $caveira['codigo']; ?>]" 
                                value="Falta"
                                required
                            > Falta
                        </label>
                    </div>
                </div>
                <?php endforeach; ?>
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
<!-- Lista de Reuniões/Missões -->
<div class="search-section">
    <div class="card">
        <div class="card-header">
            <h3>
                <i class="fas fa-list"></i> Reuniões e Missões Cadastradas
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
                <div class="card" style="margin-bottom: 20px;" id="reuniao_<?php echo $reuniao['codigo']; ?>">
                    <div class="card-header" style="background-color: var(--dark-bg);">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <span class="badge <?php echo ($reuniao['tipo'] == 'Reunião') ? 'badge-primary' : 'badge-success'; ?>">
                                    <?php echo htmlspecialchars($reuniao['tipo']); ?>
                                </span>
                                <strong style="margin-left: 10px; color: var(--text-primary);">
                                    <?php echo date('d/m/Y', strtotime($reuniao['data'])); ?>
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
                        <?php if (!empty($reuniao['descricao'])): ?>
                        <p style="color: var(--text-secondary); margin-bottom: 15px;">
                            <?php echo nl2br(htmlspecialchars($reuniao['descricao'])); ?>
                        </p>
                        <?php endif; ?>

                        <?php
                        // Buscar presenças
                        $sql_presencas = "SELECT p.*, c.nome_colete, c.tipo, c.posicao 
                                         FROM presencas_caveira p
                                         INNER JOIN caveiras c ON p.caveira_id = c.codigo
                                         WHERE p.reuniao_id = ?
                                         ORDER BY c.tipo, c.posicao";
                        $stmt_pres = $conn->prepare($sql_presencas);
                        $stmt_pres->bind_param("i", $reuniao['codigo']);
                        $stmt_pres->execute();
                        $result_pres = $stmt_pres->get_result();
                        ?>

                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Caveira</th>
                                        <th>Tipo/Posição</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($presenca = $result_pres->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($presenca['nome_colete']); ?></td>
                                        <td><?php echo $presenca['tipo'] . ' ' . $presenca['posicao']; ?></td>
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
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
            <p class="text-center" style="color: var(--text-secondary); padding: 20px;">
                Nenhuma reunião ou missão cadastrada.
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
    const cards = document.querySelectorAll('[id^="reuniao_"]');
    
    cards.forEach(card => {
        const cardDate = card.querySelector('.card-header strong').textContent;
        if (!dataBusca || cardDate.includes(dataBusca.split('-').reverse().join('/'))) {
            card.style.display = 'block';
        } else {
            card.style.display = 'none';
        }
    });
}

function excluirReuniao(codigo) {
    if (confirmarExclusao('Tem certeza que deseja excluir esta reunião/missão?')) {
        window.location.href = `/cloud/actions/reuniao_caveira_action.php?acao=excluir&codigo=${codigo}&regional_id=<?php echo $regional_selecionada; ?>`;
    }
}


function editarReuniao(codigo) {
    // Buscar dados da reunião via AJAX
    fetch(`/cloud/actions/reuniao_caveira_action.php?acao=buscar&codigo=${codigo}`)
        .then(response => response.json())
        .then(data => {
            if (data.erro) {
                alert(data.erro);
                return;
            }
            
            // Preencher formulário
            document.getElementById('codigo').value = data.codigo;
            document.getElementById('tipo').value = data.tipo;
            document.getElementById('data').value = data.data;
            document.getElementById('descricao').value = data.descricao || '';
            document.querySelector('input[name="acao"]').value = 'editar';
            
            // Limpar todas as presenças primeiro
            document.querySelectorAll('input[type="radio"][name^="presenca"]').forEach(radio => {
                radio.checked = false;
            });
            
            // Marcar presenças
            data.presencas.forEach(p => {
                const radio = document.querySelector(`input[name="presenca[${p.caveira_id}]"][value="${p.status}"]`);
                if (radio) {
                    radio.checked = true;
                }
            });
            
            // Scroll para o formulário
            window.scrollTo({ top: 0, behavior: 'smooth' });
            document.getElementById('tipo').focus();
        })
        .catch(error => {
            console.error('Erro:', error);
            alert('Erro ao carregar dados da reunião');
        });
}
</script>

<?php require_once '../includes/footer.php'; ?>
