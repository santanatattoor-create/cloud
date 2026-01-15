<?php
session_start();
require_once '../config/database.php';
require_once '../includes/session.php';

// Verificar se está logado
verificar_login();

// Verificar se é admin, operacional ou 01 caveira
$usuario_logado = obter_usuario_logado();
$tem_permissao = is_admin() || is_operacional() || is_caveira();

if (!$tem_permissao) {
    header("Location: /cloud/dashboard.php?erro=" . urlencode("Acesso negado"));
    exit();
}

$page_title = "Avaliação Semestral dos Caveiras";
$titulo_pagina = "Avaliação Semestral dos Caveiras";
require_once '../includes/header.php';

// Buscar regionais para o formulário
$sql_regionais = "SELECT codigo, nome_regional FROM regionais ORDER BY nome_regional";
$result_regionais = $conn->query($sql_regionais);

// Buscar avaliações existentes
$sql_avaliacoes = "
    SELECT 
        a.id,
        a.regional_codigo,
        r.nome_regional,
        a.periodo_inicio,
        a.periodo_fim,
        a.semestre,
        a.status,
        a.data_criacao,
        (
            COUNT(DISTINCT e.id) + 
            COUNT(DISTINCT CASE 
                WHEN rc.data BETWEEN a.periodo_inicio AND a.periodo_fim 
                THEN rc.codigo 
            END)
        ) as total_eventos,
        (
            COUNT(DISTINCT CASE WHEN e.tipo = 'reuniao' THEN e.id END) +
            COUNT(DISTINCT CASE 
                WHEN rc.tipo = 'Reunião' AND rc.data BETWEEN a.periodo_inicio AND a.periodo_fim 
                THEN rc.codigo 
            END)
        ) as total_reunioes,
        (
            COUNT(DISTINCT CASE WHEN e.tipo = 'missao' THEN e.id END) +
            COUNT(DISTINCT CASE 
                WHEN rc.tipo = 'Missão' AND rc.data BETWEEN a.periodo_inicio AND a.periodo_fim 
                THEN rc.codigo 
            END)
        ) as total_missoes
    FROM avaliacoes_semestrais a
    INNER JOIN regionais r ON a.regional_codigo = r.codigo
    LEFT JOIN eventos_caveira e ON a.id = e.avaliacao_id
    LEFT JOIN reunioes_caveira rc ON a.regional_codigo = rc.regional_id
    GROUP BY a.id, a.regional_codigo, r.nome_regional, a.periodo_inicio, a.periodo_fim, 
             a.semestre, a.status, a.data_criacao
    ORDER BY a.periodo_inicio DESC, r.nome_regional
";
$result_avaliacoes = $conn->query($sql_avaliacoes);
?>

<div class="main-content">
    <div class="content-header">
        <div class="header-title">
            <h1><i class="fas fa-skull"></i> <?php echo $titulo_pagina; ?></h1>
            <p class="subtitle">Gerenciar períodos de avaliação semestral dos caveiras</p>
        </div>
    </div>

    <?php if (isset($_GET['sucesso'])): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <?php 
            if ($_GET['sucesso'] == 1) echo "Período de avaliação criado com sucesso!";
            elseif ($_GET['sucesso'] == 2) echo "Período de avaliação atualizado com sucesso!";
            elseif ($_GET['sucesso'] == 3) echo "Período de avaliação excluído com sucesso!";
            ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['erro'])): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo htmlspecialchars($_GET['erro']); ?>
        </div>
    <?php endif; ?>

    <!-- Formulário de Cadastro/Edição -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-plus-circle"></i> Novo Período de Avaliação</h2>
        </div>
        <div class="card-body">
            <form method="POST" action="/cloud/actions/avaliacao_caveira_action.php" class="form-horizontal">
                <input type="hidden" name="acao" value="cadastrar">
                <input type="hidden" id="avaliacao_id" name="avaliacao_id" value="">

                <div class="form-row">
                    <div class="form-group">
                        <label for="regional_id">
                            Regional <span style="color: var(--danger-color);">*</span>
                        </label>
                        <select id="regional_id" name="regional_id" class="form-control" required>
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
                        <label for="periodo_tipo">
                            Período <span style="color: var(--danger-color);">*</span>
                        </label>
                        <select id="periodo_tipo" name="periodo_tipo" class="form-control" required onchange="atualizarPeriodo()">
                            <option value="">Selecione...</option>
                            <option value="jan-jul">Janeiro - Julho</option>
                            <option value="ago-jan">Agosto - Janeiro</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="ano">
                            Ano <span style="color: var(--danger-color);">*</span>
                        </label>
                        <input 
                            type="number" 
                            id="ano" 
                            name="ano" 
                            class="form-control" 
                            min="2024" 
                            max="2050" 
                            value="<?php echo date('Y'); ?>"
                            required
                            onchange="atualizarPeriodo()"
                        >
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="periodo_inicio">Data Início</label>
                        <input type="date" id="periodo_inicio" name="periodo_inicio" class="form-control" readonly>
                    </div>

                    <div class="form-group">
                        <label for="periodo_fim">Data Fim</label>
                        <input type="date" id="periodo_fim" name="periodo_fim" class="form-control" readonly>
                    </div>

                    <div class="form-group">
                        <label for="semestre">Identificação</label>
                        <input type="text" id="semestre" name="semestre" class="form-control" readonly>
                        <small style="color: var(--text-secondary);">Gerado automaticamente</small>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Salvar Período
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="limparFormulario()">
                        <i class="fas fa-times"></i> Cancelar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Lista de Avaliações -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-list"></i> Períodos de Avaliação Cadastrados</h2>
        </div>
        <div class="card-body">
            <div class="table-container">
                <table class="table" id="tabelaAvaliacoes">
                    <thead>
                        <tr>
                            <th>Regional</th>
                            <th>Período</th>
                            <th>Semestre</th>
                            <th>Reuniões</th>
                            <th>Missões</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if ($result_avaliacoes && $result_avaliacoes->num_rows > 0):
                            while ($av = $result_avaliacoes->fetch_assoc()):
                                $data_inicio = date('d/m/Y', strtotime($av['periodo_inicio']));
                                $data_fim = date('d/m/Y', strtotime($av['periodo_fim']));
                                $status_badge = $av['status'] == 'em_andamento' ? 'badge-info' : 'badge-success';
                                $status_texto = $av['status'] == 'em_andamento' ? 'Em Andamento' : 'Finalizada';
                        ?>
                            <tr>
                                <td><?php echo htmlspecialchars($av['nome_regional']); ?></td>
                                <td><?php echo $data_inicio . ' - ' . $data_fim; ?></td>
                                <td><strong><?php echo htmlspecialchars($av['semestre']); ?></strong></td>
                                <td class="text-center"><?php echo $av['total_reunioes']; ?></td>
                                <td class="text-center"><?php echo $av['total_missoes']; ?></td>
                                <td>
                                    <span class="badge <?php echo $status_badge; ?>">
                                        <?php echo $status_texto; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group">
                                        <a href="/cloud/pages/eventos_caveira.php?avaliacao_id=<?php echo $av['id']; ?>" 
                                           class="btn btn-sm btn-info" 
                                           title="Gerenciar Eventos">
                                            <i class="fas fa-calendar-alt"></i>
                                        </a>
                                        <a href="/cloud/pages/presencas_caveira.php?avaliacao_id=<?php echo $av['id']; ?>" 
                                           class="btn btn-sm btn-warning" 
                                           title="Registrar Presenças">
                                            <i class="fas fa-check-square"></i>
                                        </a>
                                        <a href="/cloud/pages/relatorio_caveira.php?avaliacao_id=<?php echo $av['id']; ?>" 
                                           class="btn btn-sm btn-success" 
                                           title="Gerar Relatório">
                                            <i class="fas fa-file-alt"></i>
                                        </a>
                                        <button onclick="excluirAvaliacao(<?php echo $av['id']; ?>)" 
                                                class="btn btn-sm btn-danger" 
                                                title="Excluir">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php 
                            endwhile;
                        else:
                        ?>
                            <tr>
                                <td colspan="7" class="text-center">Nenhum período de avaliação cadastrado</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
// Atualizar datas baseado no período selecionado
function atualizarPeriodo() {
    const periodoTipo = document.getElementById('periodo_tipo').value;
    const ano = document.getElementById('ano').value;
    
    if (!periodoTipo || !ano) return;
    
    let inicio, fim, semestre;
    
    if (periodoTipo === 'jan-jul') {
        inicio = `${ano}-01-01`;
        fim = `${ano}-07-31`;
        semestre = `Jan${ano.substring(2)}-Jul${ano.substring(2)}`;
    } else if (periodoTipo === 'ago-jan') {
        const anoSeguinte = parseInt(ano) + 1;
        inicio = `${ano}-08-01`;
        fim = `${anoSeguinte}-01-31`;
        semestre = `Ago${ano.substring(2)}-Jan${anoSeguinte.toString().substring(2)}`;
    }
    
    document.getElementById('periodo_inicio').value = inicio;
    document.getElementById('periodo_fim').value = fim;
    document.getElementById('semestre').value = semestre;
}

// Limpar formulário
function limparFormulario() {
    document.getElementById('avaliacao_id').value = '';
    document.getElementById('regional_id').value = '';
    document.getElementById('periodo_tipo').value = '';
    document.getElementById('ano').value = new Date().getFullYear();
    document.getElementById('periodo_inicio').value = '';
    document.getElementById('periodo_fim').value = '';
    document.getElementById('semestre').value = '';
    document.querySelector('input[name="acao"]').value = 'cadastrar';
}

// Excluir avaliação
function excluirAvaliacao(id) {
    if (confirm('Tem certeza que deseja excluir este período de avaliação? Todos os eventos e presenças serão removidos!')) {
        window.location.href = `/cloud/actions/avaliacao_caveira_action.php?acao=excluir&avaliacao_id=${id}`;
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>
