<?php
$page_title = "Cadastro de Divisões";
require_once '../config/database.php';
require_once '../includes/header.php';

// Verificar permissão - admin e operacional
verificar_acesso(['admin', 'CMD Operacional', 'Operacional']);

$usuario_atual = obter_usuario_logado();

// Buscar regionais para o dropdown
if (is_admin()) {
    $sql_regionais = "SELECT * FROM regionais ORDER BY nome_regional";
} else {
    // Operacional vê apenas sua regional
    $regional_id = $usuario_atual['regional_id'];
    $sql_regionais = "SELECT * FROM regionais WHERE codigo = $regional_id ORDER BY nome_regional";
}
$result_regionais = $conn->query($sql_regionais);

// Buscar todas as divisões
if (is_admin()) {
    $sql_divisoes = "SELECT d.*, r.nome_regional, c.comando 
                     FROM divisoes d
                     INNER JOIN regionais r ON d.regional_id = r.codigo
                     INNER JOIN comandos c ON d.comando_id = c.codigo
                     ORDER BY r.nome_regional, d.nome_divisao";
} else {
    // Operacional vê apenas divisões de sua regional
    $regional_id = $usuario_atual['regional_id'];
    $sql_divisoes = "SELECT d.*, r.nome_regional, c.comando 
                     FROM divisoes d
                     INNER JOIN regionais r ON d.regional_id = r.codigo
                     INNER JOIN comandos c ON d.comando_id = c.codigo
                     WHERE d.regional_id = $regional_id
                     ORDER BY d.nome_divisao";
}
$result_divisoes = $conn->query($sql_divisoes);
?>

<div class="card">
    <div class="card-header">
        <h3>
            <i class="fas fa-sitemap"></i> Cadastro de Divisões
        </h3>
    </div>
    <div class="card-body">
        <form action="/cloud/actions/divisao_action.php" method="POST" id="formDivisao">
            <input type="hidden" name="acao" value="cadastrar">
            <input type="hidden" name="codigo" id="codigo">

            <div class="form-row">
                <div class="form-group">
                    <label for="nome_divisao">
                        Nome da Divisão <span style="color: var(--danger-color);">*</span>
                    </label>
                    <input 
                        type="text" 
                        id="nome_divisao" 
                        name="nome_divisao" 
                        class="form-control" 
                        placeholder="Digite o nome da divisão"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="regional_id">
                        Regional <span style="color: var(--danger-color);">*</span>
                    </label>
                    <select 
                        id="regional_id" 
                        name="regional_id" 
                        class="form-control" 
                        required
                    >
                        <option value="">Selecione...</option>
                        <?php 
                        if ($result_regionais && $result_regionais->num_rows > 0):
                            $result_regionais->data_seek(0);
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

                <div class="form-group">
                    <label for="comando_nome">
                        Comando <span style="color: var(--text-secondary);">(Preenchimento Automático)</span>
                    </label>
                    <input 
                        type="text" 
                        id="comando_nome" 
                        name="comando_nome" 
                        class="form-control" 
                        placeholder="Será preenchido automaticamente"
                        readonly
                        style="background-color: #1a1f2e;"
                    >
                    <input type="hidden" id="comando_id" name="comando_id">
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
                <i class="fas fa-search"></i> Consultar Divisões
            </h3>
        </div>
        <div class="card-body">
            <div class="search-box">
                <input 
                    type="text" 
                    id="busca_divisao" 
                    class="form-control" 
                    placeholder="Buscar por nome da divisão..."
                >
                <button class="btn btn-primary" onclick="buscarNaTabela('busca_divisao', 'tabelaDivisoes', 1)">
                    <i class="fas fa-search"></i> Buscar
                </button>
            </div>

            <div class="table-responsive">
                <table id="tabelaDivisoes">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Divisão</th>
                            <th>Regional</th>
                            <th>Comando</th>
                            <th>Data Cadastro</th>
                            <th width="150">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result_divisoes && $result_divisoes->num_rows > 0): ?>
                            <?php while ($divisao = $result_divisoes->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $divisao['codigo']; ?></td>
                                <td><?php echo htmlspecialchars($divisao['nome_divisao']); ?></td>
                                <td><?php echo htmlspecialchars($divisao['nome_regional']); ?></td>
                                <td><?php echo htmlspecialchars($divisao['comando']); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($divisao['data_cadastro'])); ?></td>
                                <td>
                                    <button 
                                        class="btn btn-sm btn-primary" 
                                        onclick='editarDivisao(<?php echo json_encode($divisao); ?>)'
                                        title="Editar"
                                    >
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button 
                                        class="btn btn-sm btn-danger" 
                                        onclick="excluirDivisao(<?php echo $divisao['codigo']; ?>)"
                                        title="Excluir"
                                    >
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center">Nenhuma divisão cadastrada</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
// Adicionar evento change ao select regional
document.addEventListener('DOMContentLoaded', function() {
    const regionalSelect = document.getElementById('regional_id');
    
    if (regionalSelect) {
        regionalSelect.addEventListener('change', function() {
            carregarComandoPorRegionalDivisao();
        });
    }
    
    // Inicializar busca na tabela
    buscarNaTabela('busca_divisao', 'tabelaDivisoes', 1);
});

// Função para carregar comando ao selecionar regional
async function carregarComandoPorRegionalDivisao() {
    const regionalId = document.getElementById('regional_id').value;
    const comandoNomeField = document.getElementById('comando_nome');
    const comandoIdField = document.getElementById('comando_id');
    
    // Limpar campos se não houver regional selecionada
    if (!regionalId) {
        comandoNomeField.value = '';
        comandoIdField.value = '';
        return;
    }

    try {
        console.log('Buscando comando para regional ID:', regionalId);
        
        const response = await fetch(`/cloud/actions/get_comando_regional.php?regional_id=${regionalId}`);
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const data = await response.json();
        console.log('Dados recebidos do servidor:', data);
        
        if (data.comando_id && data.comando) {
            comandoNomeField.value = data.comando;
            comandoIdField.value = data.comando_id;
            console.log('Comando preenchido com sucesso:', data.comando);
        } else {
            console.warn('Comando não encontrado para esta regional');
            comandoNomeField.value = 'Comando não encontrado';
            comandoIdField.value = '';
        }
    } catch (error) {
        console.error('Erro ao carregar comando:', error);
        alert('Erro ao carregar comando. Verifique o console do navegador (F12) para mais detalhes.');
        comandoNomeField.value = '';
        comandoIdField.value = '';
    }
}

// Função para editar divisão
async function editarDivisao(divisao) {
    document.getElementById('codigo').value = divisao.codigo;
    document.getElementById('nome_divisao').value = divisao.nome_divisao;
    document.getElementById('regional_id').value = divisao.regional_id;
    document.getElementById('comando_nome').value = divisao.comando;
    document.getElementById('comando_id').value = divisao.comando_id;
    document.querySelector('input[name="acao"]').value = 'editar';
    
    // Scroll para o formulário
    window.scrollTo({ top: 0, behavior: 'smooth' });
    
    // Foco no campo
    document.getElementById('nome_divisao').focus();
}

// Função para excluir divisão
function excluirDivisao(codigo) {
    if (confirmarExclusao('Tem certeza que deseja excluir esta divisão? Esta ação pode afetar usuários vinculados.')) {
        window.location.href = `/cloud/actions/divisao_action.php?acao=excluir&codigo=${codigo}`;
    }
}

// Função para limpar formulário
function limparFormulario() {
    document.getElementById('formDivisao').reset();
    document.getElementById('codigo').value = '';
    document.getElementById('comando_id').value = '';
    document.querySelector('input[name="acao"]').value = 'cadastrar';
}
</script>

<?php require_once '../includes/footer.php'; ?>