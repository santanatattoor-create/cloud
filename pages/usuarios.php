<?php
$page_title = "Cadastro de Usuários";
require_once '../config/database.php';
require_once '../includes/header.php';

// Verificar permissão - admin, CMD Operacional e operacional
verificar_acesso(['admin', 'CMD Operacional', 'Operacional']);

$usuario_atual = obter_usuario_logado();
$filtro = obter_filtro_comando();

// Buscar comandos para o dropdown (apenas Admin pode criar CMD Operacional)
$sql_comandos = "SELECT * FROM comandos ORDER BY comando";
$result_comandos = $conn->query($sql_comandos);

// Buscar regionais para o dropdown
if ($filtro['tipo'] === 'todos') {
    // Admin vê todas
    $sql_regionais = "SELECT * FROM regionais ORDER BY nome_regional";
    $result_regionais = $conn->query($sql_regionais);
} else if ($filtro['tipo'] === 'comando') {
    // CMD Operacional vê regionais do seu comando
    $sql_regionais = "SELECT * FROM regionais WHERE comando_id = ? ORDER BY nome_regional";
    $stmt_regionais = $conn->prepare($sql_regionais);
    $stmt_regionais->bind_param("i", $filtro['comando_id']);
    $stmt_regionais->execute();
    $result_regionais = $stmt_regionais->get_result();
} else {
    // Operacional vê apenas sua regional
    $sql_regionais = "SELECT * FROM regionais WHERE codigo = ? ORDER BY nome_regional";
    $stmt_regionais = $conn->prepare($sql_regionais);
    $stmt_regionais->bind_param("i", $usuario_atual['regional_id']);
    $stmt_regionais->execute();
    $result_regionais = $stmt_regionais->get_result();
}

// Buscar usuários
if ($filtro['tipo'] === 'todos') {
    // Admin vê todos
    $sql_usuarios = "SELECT u.*, r.nome_regional, d.nome_divisao, c.comando 
                     FROM usuarios u
                     LEFT JOIN regionais r ON u.regional_id = r.codigo
                     LEFT JOIN divisoes d ON u.divisao_id = d.codigo
                     LEFT JOIN comandos c ON u.comando_id = c.codigo
                     ORDER BY u.nome_colete";
    $result_usuarios = $conn->query($sql_usuarios);
} else if ($filtro['tipo'] === 'comando') {
    // CMD Operacional vê usuários do seu comando
    $sql_usuarios = "SELECT u.*, r.nome_regional, d.nome_divisao, c.comando 
                     FROM usuarios u
                     LEFT JOIN regionais r ON u.regional_id = r.codigo
                     LEFT JOIN divisoes d ON u.divisao_id = d.codigo
                     LEFT JOIN comandos c ON u.comando_id = c.codigo
                     WHERE u.comando_id = ?
                     ORDER BY u.nome_colete";
    $stmt_usuarios = $conn->prepare($sql_usuarios);
    $stmt_usuarios->bind_param("i", $filtro['comando_id']);
    $stmt_usuarios->execute();
    $result_usuarios = $stmt_usuarios->get_result();
} else {
    // Operacional vê apenas usuários de sua regional
    $sql_usuarios = "SELECT u.*, r.nome_regional, d.nome_divisao, c.comando 
                     FROM usuarios u
                     LEFT JOIN regionais r ON u.regional_id = r.codigo
                     LEFT JOIN divisoes d ON u.divisao_id = d.codigo
                     LEFT JOIN comandos c ON u.comando_id = c.codigo
                     WHERE u.regional_id = ?
                     ORDER BY u.nome_colete";
    $stmt_usuarios = $conn->prepare($sql_usuarios);
    $stmt_usuarios->bind_param("i", $usuario_atual['regional_id']);
    $stmt_usuarios->execute();
    $result_usuarios = $stmt_usuarios->get_result();
}
?>

<div class="card">
    <div class="card-header">
        <h3>
            <i class="fas fa-users"></i> Cadastro de Usuários
        </h3>
    </div>
    <div class="card-body">
        <form action="/cloud/actions/usuario_action.php" method="POST" id="formUsuario">
            <input type="hidden" name="acao" value="cadastrar">
            <input type="hidden" name="codigo" id="codigo">

            <div class="form-row">
                <div class="form-group">
                    <label for="nome_colete">
                        Nome de Colete <span style="color: var(--danger-color);">*</span>
                    </label>
                    <input 
                        type="text" 
                        id="nome_colete" 
                        name="nome_colete" 
                        class="form-control" 
                        placeholder="Digite o nome de colete"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="usuario">
                        Usuário (Login) <span style="color: var(--danger-color);">*</span>
                    </label>
                    <input 
                        type="text" 
                        id="usuario" 
                        name="usuario" 
                        class="form-control" 
                        placeholder="Digite o usuário para login"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="senha">
                        Senha <span style="color: var(--danger-color);">*</span>
                    </label>
                    <input 
                        type="password" 
                        id="senha" 
                        name="senha" 
                        class="form-control" 
                        placeholder="Digite a senha"
                    >
                    <small style="color: var(--text-secondary);">
                        <span id="senha_info">Obrigatório para novo cadastro</span>
                    </small>
                </div>

                <div class="form-group">
                    <label for="email">
                        Email <span style="color: var(--danger-color);">*</span>
                    </label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        class="form-control" 
                        placeholder="Digite o email"
                        required
                    >
                    <small style="color: var(--text-secondary);">
                        Usado para recuperação de senha
                    </small>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="cargo">
                        Cargo <span style="color: var(--danger-color);">*</span>
                    </label>
                    <select id="cargo" name="cargo" class="form-control" required>
                        <option value="">Selecione...</option>
                        <?php if (is_admin()): ?>
                        <option value="admin">Admin</option>
                        <option value="CMD Operacional">CMD Operacional</option>
                        <?php endif; ?>
                        <option value="Operacional">Operacional</option>
                        <option value="Subdiretor">Subdiretor</option>
                        <option value="01 Caveira">01 Caveira</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="regional_id">
                        Regional <span id="regional_required" style="color: var(--danger-color);">*</span>
                    </label>
                    <select 
                        id="regional_id" 
                        name="regional_id" 
                        class="form-control"
                        onchange="carregarDadosRegional()"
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
                    <small id="regional_info" style="color: var(--text-secondary);">
                        Não obrigatório para Admin
                    </small>
                </div>

                <div class="form-group">
                    <label for="divisao_id">
                        Divisão
                    </label>
                    <select id="divisao_id" name="divisao_id" class="form-control">
                        <option value="">Selecione...</option>
                    </select>
                    <small id="divisao_info" style="color: var(--text-secondary);">
                        Apenas para Subdiretor e 01 Caveira
                    </small>
                </div>

                <div class="form-group">
                    <label for="comando_nome">
                        Comando <span id="comando_required" style="color: var(--danger-color); display: none;">*</span>
                    </label>
                    
                    <!-- Input readonly para cargos normais (comando vem da regional) -->
                    <input 
                        type="text" 
                        id="comando_nome" 
                        name="comando_nome" 
                        class="form-control" 
                        placeholder="Preenchido automaticamente"
                        readonly
                        style="background-color: #1a1f2e;"
                    >
                    
                    <!-- Select para CMD Operacional (escolhe comando diretamente) -->
                    <select 
                        id="comando_select" 
                        name="comando_select" 
                        class="form-control" 
                        style="display: none;">
                        <option value="">Selecione o comando...</option>
                        <?php 
                        if ($result_comandos && $result_comandos->num_rows > 0):
                            while ($cmd = $result_comandos->fetch_assoc()): 
                        ?>
                            <option value="<?php echo $cmd['codigo']; ?>">
                                <?php echo htmlspecialchars($cmd['comando']); ?>
                            </option>
                        <?php 
                            endwhile;
                        endif; 
                        ?>
                    </select>
                    
                    <input type="hidden" id="comando_id" name="comando_id">
                    
                    <small id="comando_info" style="color: var(--text-secondary);">
                        Preenchido automaticamente ao selecionar a regional
                    </small>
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
                <i class="fas fa-search"></i> Consultar Usuários
            </h3>
        </div>
        <div class="card-body">
            <div class="search-box">
                <input 
                    type="text" 
                    id="busca_usuario" 
                    class="form-control" 
                    placeholder="Buscar por nome de colete..."
                >
                <button class="btn btn-primary" onclick="buscarNaTabela('busca_usuario', 'tabelaUsuarios', 1)">
                    <i class="fas fa-search"></i> Buscar
                </button>
            </div>

            <div class="table-responsive">
                <table id="tabelaUsuarios">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Nome Colete</th>
                            <th>Usuário</th>
                            <th>Email</th>
                            <th>Cargo</th>
                            <th>Regional</th>
                            <th>Divisão</th>
                            <th>Comando</th>
                            <th width="150">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result_usuarios && $result_usuarios->num_rows > 0): ?>
                            <?php while ($usuario = $result_usuarios->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $usuario['codigo']; ?></td>
                                <td><?php echo htmlspecialchars($usuario['nome_colete']); ?></td>
                                <td><?php echo htmlspecialchars($usuario['usuario']); ?></td>
                                <td><?php echo htmlspecialchars($usuario['email'] ?? '-'); ?></td>
                                <td>
                                    <span class="badge badge-primary">
                                        <?php echo htmlspecialchars($usuario['cargo']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($usuario['nome_regional'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($usuario['nome_divisao'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($usuario['comando'] ?? '-'); ?></td>
                                <td>
                                    <button 
                                        class="btn btn-sm btn-primary" 
                                        onclick='editarUsuario(<?php echo json_encode($usuario); ?>)'
                                        title="Editar"
                                    >
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <?php if ($usuario['cargo'] !== 'admin' || is_admin()): ?>
                                    <button 
                                        class="btn btn-sm btn-danger" 
                                        onclick="excluirUsuario(<?php echo $usuario['codigo']; ?>)"
                                        title="Excluir"
                                    >
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" class="text-center">Nenhum usuário cadastrado</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
// Controlar campos regional e divisão baseado no cargo
document.getElementById('cargo').addEventListener('change', function() {
    const cargo = this.value;
    const regionalSelect = document.getElementById('regional_id');
    const divisaoSelect = document.getElementById('divisao_id');
    const comandoNome = document.getElementById('comando_nome');
    const comandoSelect = document.getElementById('comando_select');
    const comandoId = document.getElementById('comando_id');
    const comandoInfo = document.getElementById('comando_info');
    const comandoRequired = document.getElementById('comando_required');
    const regionalRequired = document.getElementById('regional_required');
    const regionalInfo = document.getElementById('regional_info');
    const divisaoInfo = document.getElementById('divisao_info');
    
    // ADMIN: Não precisa de regional nem divisão
    if (cargo === 'admin') {
        regionalSelect.required = false;
        regionalSelect.disabled = true;
        regionalSelect.value = '';
        divisaoSelect.value = '';
        divisaoSelect.disabled = true;
        regionalRequired.style.display = 'none';
        regionalInfo.textContent = 'Não se aplica ao Admin';
        divisaoInfo.textContent = 'Não se aplica ao Admin';
        
        // Comando automático
        comandoNome.style.display = 'block';
        comandoSelect.style.display = 'none';
        comandoSelect.required = false;
        comandoRequired.style.display = 'none';
        comandoInfo.textContent = 'Preenchido automaticamente';
    }
    // CMD OPERACIONAL: Precisa selecionar comando, mas NÃO regional nem divisão
    else if (cargo === 'CMD Operacional') {
        regionalSelect.required = false;
        regionalSelect.disabled = true;
        regionalSelect.value = '';
        divisaoSelect.value = '';
        divisaoSelect.disabled = true;
        regionalRequired.style.display = 'none';
        regionalInfo.textContent = 'Não se aplica ao CMD Operacional (vê todo o comando)';
        divisaoInfo.textContent = 'Não se aplica ao CMD Operacional';
        
        // Mostrar SELECT de comando (escolha manual)
        comandoNome.style.display = 'none';
        comandoSelect.style.display = 'block';
        comandoSelect.required = true;
        comandoRequired.style.display = 'inline';
        comandoInfo.textContent = 'OBRIGATÓRIO: Selecione o comando que este usuário irá gerenciar';
        comandoInfo.style.color = 'var(--danger-color)';
        comandoInfo.style.fontWeight = 'bold';
        
        // Limpar campos
        comandoNome.value = '';
        comandoId.value = '';
    }
    // OPERACIONAL: Precisa de regional, mas NÃO de divisão
    else if (cargo === 'Operacional') {
        regionalSelect.required = true;
        regionalSelect.disabled = false;
        divisaoSelect.value = '';
        divisaoSelect.disabled = true;
        regionalRequired.style.display = 'inline';
        regionalInfo.textContent = 'Obrigatório para Operacional';
        divisaoInfo.textContent = 'Não se aplica ao Operacional';
        
        // Comando automático
        comandoNome.style.display = 'block';
        comandoSelect.style.display = 'none';
        comandoSelect.required = false;
        comandoRequired.style.display = 'none';
        comandoInfo.textContent = 'Preenchido automaticamente ao selecionar a regional';
        comandoInfo.style.color = 'var(--text-secondary)';
        comandoInfo.style.fontWeight = 'normal';
    }
    // SUBDIRETOR e 01 CAVEIRA: Precisam de regional E divisão
    else if (cargo === 'Subdiretor' || cargo === '01 Caveira') {
        regionalSelect.required = true;
        regionalSelect.disabled = false;
        divisaoSelect.disabled = false;
        regionalRequired.style.display = 'inline';
        regionalInfo.textContent = 'Obrigatório';
        divisaoInfo.textContent = 'Obrigatório para este cargo';
        
        // Comando automático
        comandoNome.style.display = 'block';
        comandoSelect.style.display = 'none';
        comandoSelect.required = false;
        comandoRequired.style.display = 'none';
        comandoInfo.textContent = 'Preenchido automaticamente ao selecionar a regional';
        comandoInfo.style.color = 'var(--text-secondary)';
        comandoInfo.style.fontWeight = 'normal';
    }
    // Padrão
    else {
        regionalSelect.required = false;
        regionalSelect.disabled = false;
        divisaoSelect.disabled = false;
        regionalRequired.style.display = 'none';
        regionalInfo.textContent = 'Selecione conforme necessário';
        divisaoInfo.textContent = 'Selecione conforme necessário';
        
        // Comando automático
        comandoNome.style.display = 'block';
        comandoSelect.style.display = 'none';
        comandoSelect.required = false;
        comandoRequired.style.display = 'none';
        comandoInfo.textContent = 'Preenchido automaticamente ao selecionar a regional';
        comandoInfo.style.color = 'var(--text-secondary)';
        comandoInfo.style.fontWeight = 'normal';
    }
});

// Quando CMD Operacional escolher comando no select
document.getElementById('comando_select').addEventListener('change', function() {
    const cargo = document.getElementById('cargo').value;
    
    if (cargo === 'CMD Operacional') {
        const comandoId = this.value;
        const comandoTexto = this.options[this.selectedIndex].text;
        
        // Atualizar campo hidden
        document.getElementById('comando_id').value = comandoId;
        
        // Feedback visual
        if (comandoId) {
            this.style.borderColor = 'var(--success-color)';
            this.style.borderWidth = '2px';
        } else {
            this.style.borderColor = 'var(--danger-color)';
            this.style.borderWidth = '2px';
        }
    }
});

// Carregar dados da regional (comando e divisões)
async function carregarDadosRegional() {
    const regionalId = document.getElementById('regional_id').value;
    
    if (!regionalId) {
        document.getElementById('comando_nome').value = '';
        document.getElementById('comando_id').value = '';
        document.getElementById('divisao_id').innerHTML = '<option value="">Selecione...</option>';
        document.getElementById('divisao_id').disabled = true;
        return;
    }

    // Carregar comando
    try {
        const responseComando = await fetch(`/cloud/actions/get_comando_regional.php?regional_id=${regionalId}`);
        const dataComando = await responseComando.json();
        
        if (dataComando.comando_id) {
            document.getElementById('comando_nome').value = dataComando.comando;
            document.getElementById('comando_id').value = dataComando.comando_id;
        }
    } catch (error) {
        console.error('Erro ao carregar comando:', error);
    }

    // Carregar divisões
    const cargo = document.getElementById('cargo').value;
    if (cargo !== 'Operacional') {
        try {
            const responseDivisoes = await fetch(`/cloud/actions/get_divisoes_regional.php?regional_id=${regionalId}`);
            const dataDivisoes = await responseDivisoes.json();
            
            const divisaoSelect = document.getElementById('divisao_id');
            divisaoSelect.innerHTML = '<option value="">Selecione...</option>';
            
            if (dataDivisoes.length > 0) {
                divisaoSelect.disabled = false;
                dataDivisoes.forEach(divisao => {
                    const option = document.createElement('option');
                    option.value = divisao.codigo;
                    option.textContent = divisao.nome_divisao;
                    divisaoSelect.appendChild(option);
                });
            } else {
                divisaoSelect.disabled = true;
            }
        } catch (error) {
            console.error('Erro ao carregar divisões:', error);
        }
    }
}

// Função para editar usuário
async function editarUsuario(usuario) {
    document.getElementById('codigo').value = usuario.codigo;
    document.getElementById('nome_colete').value = usuario.nome_colete;
    document.getElementById('usuario').value = usuario.usuario;
    document.getElementById('email').value = usuario.email || '';
    document.getElementById('cargo').value = usuario.cargo;
    document.getElementById('regional_id').value = usuario.regional_id || '';
    document.getElementById('comando_nome').value = usuario.comando || '';
    document.getElementById('comando_id').value = usuario.comando_id || '';
    
    // Limpar senha e atualizar mensagem
    document.getElementById('senha').value = '';
    document.getElementById('senha_info').textContent = 'Deixe em branco para manter a senha atual';
    
    document.querySelector('input[name="acao"]').value = 'editar';
    
    // Aplicar regras de obrigatoriedade baseado no cargo
    const cargo = usuario.cargo;
    const regionalSelect = document.getElementById('regional_id');
    const divisaoSelect = document.getElementById('divisao_id');
    const regionalRequired = document.getElementById('regional_required');
    const regionalInfo = document.getElementById('regional_info');
    const divisaoInfo = document.getElementById('divisao_info');
    
    if (cargo === 'admin') {
        regionalSelect.required = false;
        regionalSelect.disabled = true;
        divisaoSelect.disabled = true;
        regionalRequired.style.display = 'none';
        regionalInfo.textContent = 'Não se aplica ao Admin';
        divisaoInfo.textContent = 'Não se aplica ao Admin';
    } else if (cargo === 'Operacional') {
        regionalSelect.required = true;
        regionalSelect.disabled = false;
        divisaoSelect.disabled = true;
        regionalRequired.style.display = 'inline';
        regionalInfo.textContent = 'Obrigatório para Operacional';
        divisaoInfo.textContent = 'Não se aplica ao Operacional';
    } else if (cargo === 'Subdiretor' || cargo === '01 Caveira') {
        regionalSelect.required = true;
        regionalSelect.disabled = false;
        divisaoSelect.disabled = false;
        regionalRequired.style.display = 'inline';
        regionalInfo.textContent = 'Obrigatório';
        divisaoInfo.textContent = 'Obrigatório para este cargo';
        
        // Carregar divisões
        if (usuario.regional_id) {
            await carregarDadosRegional();
            setTimeout(() => {
                document.getElementById('divisao_id').value = usuario.divisao_id || '';
            }, 300);
        }
    }
    
    // Scroll para o formulário
    window.scrollTo({ top: 0, behavior: 'smooth' });
    
    // Foco no campo
    document.getElementById('nome_colete').focus();
}

// Função para excluir usuário
function excluirUsuario(codigo) {
    if (confirmarExclusao('Tem certeza que deseja excluir este usuário? Esta ação não pode ser desfeita.')) {
        window.location.href = `/cloud/actions/usuario_action.php?acao=excluir&codigo=${codigo}`;
    }
}

// Função para limpar formulário
function limparFormulario() {
    document.getElementById('formUsuario').reset();
    document.getElementById('codigo').value = '';
    document.getElementById('comando_id').value = '';
    document.querySelector('input[name="acao"]').value = 'cadastrar';
    document.getElementById('senha_info').textContent = 'Obrigatório para novo cadastro';
    document.getElementById('divisao_id').disabled = false;
}

// Inicializar
document.addEventListener('DOMContentLoaded', function() {
    buscarNaTabela('busca_usuario', 'tabelaUsuarios', 1);
    
    // Aplicar regras iniciais baseado no cargo
    const cargoSelect = document.getElementById('cargo');
    const cargo = cargoSelect.value;
    
    if (cargo === 'admin') {
        document.getElementById('regional_id').required = false;
        document.getElementById('regional_id').disabled = true;
        document.getElementById('divisao_id').disabled = true;
        document.getElementById('regional_required').style.display = 'none';
    } else if (cargo === 'CMD Operacional') {
        document.getElementById('regional_id').required = false;
        document.getElementById('regional_id').disabled = true;
        document.getElementById('divisao_id').disabled = true;
        document.getElementById('regional_required').style.display = 'none';
        document.getElementById('comando_nome').style.display = 'none';
        document.getElementById('comando_select').style.display = 'block';
        document.getElementById('comando_select').required = true;
    } else if (cargo === 'Operacional') {
        document.getElementById('regional_id').required = true;
        document.getElementById('divisao_id').disabled = true;
    } else if (cargo === 'Subdiretor' || cargo === '01 Caveira') {
        document.getElementById('regional_id').required = true;
        document.getElementById('divisao_id').disabled = false;
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>