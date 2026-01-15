<?php
$page_title = "Cadastro de Comandos";
require_once '../config/database.php';
require_once '../includes/header.php';

// Verificar permissão - apenas admin
verificar_acesso(['admin']);

// Buscar todos os comandos
$sql_comandos = "SELECT * FROM comandos ORDER BY comando";
$result_comandos = $conn->query($sql_comandos);
?>

<div class="card">
    <div class="card-header">
        <h3>
            <i class="fas fa-shield-alt"></i> Cadastro de Comandos
        </h3>
    </div>
    <div class="card-body">
        <form action="/cloud/actions/comando_action.php" method="POST" id="formComando">
            <input type="hidden" name="acao" value="cadastrar">
            <input type="hidden" name="codigo" id="codigo">

            <div class="form-row">
                <div class="form-group">
                    <label for="comando">
                        Comando <span style="color: var(--danger-color);">*</span>
                    </label>
                    <input 
                        type="text" 
                        id="comando" 
                        name="comando" 
                        class="form-control" 
                        placeholder="Digite o nome do comando"
                        required
                        style="text-transform: uppercase;"
                    >
                    <small style="color: var(--text-secondary);">O texto será convertido automaticamente para maiúsculo</small>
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
                <i class="fas fa-search"></i> Consultar Comandos
            </h3>
        </div>
        <div class="card-body">
            <div class="search-box">
                <input 
                    type="text" 
                    id="busca_comando" 
                    class="form-control" 
                    placeholder="Buscar por nome do comando..."
                >
                <button class="btn btn-primary" onclick="buscarNaTabela('busca_comando', 'tabelaComandos', 1)">
                    <i class="fas fa-search"></i> Buscar
                </button>
            </div>

            <div class="table-responsive">
                <table id="tabelaComandos">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Comando</th>
                            <th>Data Cadastro</th>
                            <th width="150">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result_comandos && $result_comandos->num_rows > 0): ?>
                            <?php while ($comando = $result_comandos->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $comando['codigo']; ?></td>
                                <td><?php echo htmlspecialchars($comando['comando']); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($comando['data_cadastro'])); ?></td>
                                <td>
                                    <button 
                                        class="btn btn-sm btn-primary" 
                                        onclick="editarComando(<?php echo $comando['codigo']; ?>, '<?php echo addslashes($comando['comando']); ?>')"
                                        title="Editar"
                                    >
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button 
                                        class="btn btn-sm btn-danger" 
                                        onclick="excluirComando(<?php echo $comando['codigo']; ?>)"
                                        title="Excluir"
                                    >
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="text-center">Nenhum comando cadastrado</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
// Converter para maiúsculo automaticamente
document.getElementById('comando').addEventListener('input', function() {
    this.value = this.value.toUpperCase();
});

// Função para editar comando
function editarComando(codigo, comando) {
    document.getElementById('codigo').value = codigo;
    document.getElementById('comando').value = comando;
    document.querySelector('input[name="acao"]').value = 'editar';
    
    window.scrollTo({ top: 0, behavior: 'smooth' });
    document.getElementById('comando').focus();
}

// Função para excluir comando
function excluirComando(codigo) {
    if (confirmarExclusao('Tem certeza que deseja excluir este comando? Esta ação não pode ser desfeita.')) {
        window.location.href = `/cloud/actions/comando_action.php?acao=excluir&codigo=${codigo}`;
    }
}

// Função para limpar formulário
function limparFormulario() {
    document.getElementById('formComando').reset();
    document.getElementById('codigo').value = '';
    document.querySelector('input[name="acao"]').value = 'cadastrar';
}

// Inicializar busca na tabela
document.addEventListener('DOMContentLoaded', function() {
    buscarNaTabela('busca_comando', 'tabelaComandos', 1);
});
</script>

<?php require_once '../includes/footer.php'; ?>