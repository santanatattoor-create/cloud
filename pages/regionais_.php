<?php
$page_title = "Cadastro de Regionais";
require_once '../config/database.php';
require_once '../includes/header.php';

// Verificar permissão - apenas admin
verificar_acesso(['admin']);

// Buscar comandos para o dropdown
$sql_comandos = "SELECT * FROM comandos ORDER BY comando";
$result_comandos = $conn->query($sql_comandos);

// Buscar todas as regionais
$sql_regionais = "SELECT r.*, c.comando 
                  FROM regionais r
                  INNER JOIN comandos c ON r.comando_id = c.codigo
                  ORDER BY r.nome_regional";
$result_regionais = $conn->query($sql_regionais);
?>

<div class="card">
    <div class="card-header">
        <h3>
            <i class="fas fa-map-marked-alt"></i> Cadastro de Regionais
        </h3>
    </div>
    <div class="card-body">
        <form action="/cloud/actions/regional_action.php" method="POST" id="formRegional">
            <input type="hidden" name="acao" value="cadastrar">
            <input type="hidden" name="codigo" id="codigo">

            <div class="form-row">
                <div class="form-group">
                    <label for="nome_regional">
                        Nome da Regional <span style="color: var(--danger-color);">*</span>
                    </label>
                    <input 
                        type="text" 
                        id="nome_regional" 
                        name="nome_regional" 
                        class="form-control" 
                        placeholder="Digite o nome da regional"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="comando_id">
                        Comando <span style="color: var(--danger-color);">*</span>
                    </label>
                    <select id="comando_id" name="comando_id" class="form-control" required>
                        <option value="">Selecione...</option>
                        <?php 
                        if ($result_comandos && $result_comandos->num_rows > 0):
                            $result_comandos->data_seek(0); // Reset pointer
                            while ($comando = $result_comandos->fetch_assoc()): 
                        ?>
                            <option value="<?php echo $comando['codigo']; ?>">
                                <?php echo htmlspecialchars($comando['comando']); ?>
                            </option>
                        <?php 
                            endwhile;
                        endif; 
                        ?>
                    </select>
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
                <i class="fas fa-search"></i> Consultar Regionais
            </h3>
        </div>
        <div class="card-body">
            <div class="search-box">
                <input 
                    type="text" 
                    id="busca_regional" 
                    class="form-control" 
                    placeholder="Buscar por nome da regional..."
                >
                <button class="btn btn-primary" onclick="buscarNaTabela('busca_regional', 'tabelaRegionais', 1)">
                    <i class="fas fa-search"></i> Buscar
                </button>
            </div>

            <div class="table-responsive">
                <table id="tabelaRegionais">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Regional</th>
                            <th>Comando</th>
                            <th>Data Cadastro</th>
                            <th width="150">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result_regionais && $result_regionais->num_rows > 0): ?>
                            <?php while ($regional = $result_regionais->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $regional['codigo']; ?></td>
                                <td><?php echo htmlspecialchars($regional['nome_regional']); ?></td>
                                <td><?php echo htmlspecialchars($regional['comando']); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($regional['data_cadastro'])); ?></td>
                                <td>
                                    <button 
                                        class="btn btn-sm btn-primary" 
                                        onclick='editarRegional(<?php echo json_encode($regional); ?>)'
                                        title="Editar"
                                    >
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button 
                                        class="btn btn-sm btn-danger" 
                                        onclick="excluirRegional(<?php echo $regional['codigo']; ?>)"
                                        title="Excluir"
                                    >
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center">Nenhuma regional cadastrada</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
// Função para editar regional
function editarRegional(regional) {
    document.getElementById('codigo').value = regional.codigo;
    document.getElementById('nome_regional').value = regional.nome_regional;
    document.getElementById('comando_id').value = regional.comando_id;
    document.querySelector('input[name="acao"]').value = 'editar';
    
    // Scroll para o formulário
    window.scrollTo({ top: 0, behavior: 'smooth' });
    
    // Foco no campo
    document.getElementById('nome_regional').focus();
}

// Função para excluir regional
function excluirRegional(codigo) {
    if (confirmarExclusao('Tem certeza que deseja excluir esta regional? Esta ação pode afetar divisões e usuários vinculados.')) {
        window.location.href = `/cloud/actions/regional_action.php?acao=excluir&codigo=${codigo}`;
    }
}

// Função para limpar formulário
function limparFormulario() {
    document.getElementById('formRegional').reset();
    document.getElementById('codigo').value = '';
    document.querySelector('input[name="acao"]').value = 'cadastrar';
}

// Inicializar busca na tabela
document.addEventListener('DOMContentLoaded', function() {
    buscarNaTabela('busca_regional', 'tabelaRegionais', 1);
});
</script>

<?php require_once '../includes/footer.php'; ?>