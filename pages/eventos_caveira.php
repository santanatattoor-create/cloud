<?php
session_start();
require_once '../config/database.php';
require_once '../includes/session.php';

verificar_login();

// Verificar permissão: Admin, Operacional ou 01 Caveira
$usuario_logado = obter_usuario_logado();
$tem_permissao = is_admin() || is_operacional() || is_caveira();

if (!$tem_permissao) {
    header("Location: /cloud/dashboard.php?erro=" . urlencode("Acesso negado"));
    exit();
}

$avaliacao_id = isset($_GET['avaliacao_id']) ? intval($_GET['avaliacao_id']) : 0;

if ($avaliacao_id <= 0) {
    header("Location: /cloud/pages/avaliacoes_caveira.php?erro=" . urlencode("Avaliação inválida"));
    exit();
}

// Buscar dados da avaliação
$sql_avaliacao = "
    SELECT a.*, r.nome_regional, r.codigo as regional_codigo
    FROM avaliacoes_semestrais a
    INNER JOIN regionais r ON a.regional_codigo = r.codigo
    WHERE a.id = ?
";
$stmt_av = $conn->prepare($sql_avaliacao);
$stmt_av->bind_param("i", $avaliacao_id);
$stmt_av->execute();
$avaliacao = $stmt_av->get_result()->fetch_assoc();

if (!$avaliacao) {
    header("Location: /cloud/pages/avaliacoes_caveira.php?erro=" . urlencode("Avaliação não encontrada"));
    exit();
}

// Se for Operacional, verificar regional
if (is_operacional() && !is_admin()) {
    if ($avaliacao['regional_codigo'] != $usuario_logado['regional_id']) {
        header("Location: /cloud/pages/avaliacoes_caveira.php?erro=" . urlencode("Acesso negado"));
        exit();
    }
}

// Buscar eventos
$sql_eventos = "SELECT * FROM eventos_caveira WHERE avaliacao_id = ? ORDER BY ordem, data_evento";
$stmt_eventos = $conn->prepare($sql_eventos);
$stmt_eventos->bind_param("i", $avaliacao_id);
$stmt_eventos->execute();
$eventos = $stmt_eventos->get_result()->fetch_all(MYSQLI_ASSOC);

$page_title = "Eventos - " . $avaliacao['semestre'];
require_once '../includes/header.php';
?>

<div class="main-content">
    <div class="content-header">
        <div class="header-title">
            <h1><i class="fas fa-calendar-alt"></i> Gerenciar Eventos</h1>
            <p class="subtitle">Regional: <?php echo htmlspecialchars($avaliacao['nome_regional']); ?> - <?php echo htmlspecialchars($avaliacao['semestre']); ?></p>
        </div>
    </div>

    <?php if (isset($_GET['sucesso'])): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <?php echo htmlspecialchars($_GET['sucesso']); ?>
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
            <h2><i class="fas fa-plus-circle"></i> Cadastrar Evento</h2>
        </div>
        <div class="card-body">
            <form method="POST" action="/cloud/actions/evento_caveira_action.php" id="formEvento">
                <input type="hidden" name="acao" value="cadastrar">
                <input type="hidden" name="avaliacao_id" value="<?php echo $avaliacao_id; ?>">
                <input type="hidden" name="evento_id" id="evento_id" value="">

                <div class="form-row">
                    <div class="form-group">
                        <label for="tipo">
                            Tipo <span style="color: var(--danger-color);">*</span>
                        </label>
                        <select id="tipo" name="tipo" class="form-control" required>
                            <option value="">Selecione...</option>
                            <option value="reuniao">📋 Reunião</option>
                            <option value="missao">🎯 Missão</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="data_evento">
                            Data <span style="color: var(--danger-color);">*</span>
                        </label>
                        <input 
                            type="date" 
                            id="data_evento" 
                            name="data_evento" 
                            class="form-control"
                            min="<?php echo $avaliacao['periodo_inicio']; ?>"
                            max="<?php echo $avaliacao['periodo_fim']; ?>"
                            required
                        >
                        <small style="color: var(--text-secondary);">
                            Período: <?php echo date('d/m/Y', strtotime($avaliacao['periodo_inicio'])); ?> 
                            até <?php echo date('d/m/Y', strtotime($avaliacao['periodo_fim'])); ?>
                        </small>
                    </div>

                    <div class="form-group">
                        <label for="ordem">
                            Ordem <span style="color: var(--danger-color);">*</span>
                        </label>
                        <input 
                            type="number" 
                            id="ordem" 
                            name="ordem" 
                            class="form-control"
                            min="1"
                            value="<?php echo count($eventos) + 1; ?>"
                            required
                        >
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group" style="flex: 2;">
                        <label for="titulo">
                            Título <span style="color: var(--danger-color);">*</span>
                        </label>
                        <input 
                            type="text" 
                            id="titulo" 
                            name="titulo" 
                            class="form-control" 
                            placeholder="Ex: Reunião Mensal - Janeiro"
                            required
                        >
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group" style="flex: 1;">
                        <label for="descricao">Descrição</label>
                        <textarea 
                            id="descricao" 
                            name="descricao" 
                            class="form-control" 
                            rows="3"
                            placeholder="Detalhes do evento (opcional)"
                        ></textarea>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save"></i> Salvar Evento
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="limparFormulario()">
                        <i class="fas fa-times"></i> Cancelar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Lista de Eventos -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-list"></i> Eventos Cadastrados</h2>
        </div>
        <div class="card-body">
            <?php if (empty($eventos)): ?>
                <div style="padding: 40px; text-align: center;">
                    <h3>Nenhum evento cadastrado</h3>
                    <p>Cadastre reuniões e missões para este período de avaliação.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th style="width: 60px;">Ordem</th>
                                <th style="width: 100px;">Tipo</th>
                                <th style="width: 120px;">Data</th>
                                <th>Título</th>
                                <th style="width: 150px;">Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($eventos as $evt): ?>
                                <tr>
                                    <td class="text-center"><?php echo $evt['ordem']; ?></td>
                                    <td>
                                        <?php 
                                        $tipo_icon = $evt['tipo'] == 'reuniao' ? '📋 Reunião' : '🎯 Missão';
                                        echo $tipo_icon;
                                        ?>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($evt['data_evento'])); ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($evt['titulo']); ?></strong>
                                        <?php if ($evt['descricao']): ?>
                                            <br><small style="color: #666;"><?php echo htmlspecialchars($evt['descricao']); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button 
                                            class="btn btn-sm btn-primary" 
                                            onclick='editarEvento(<?php echo json_encode($evt); ?>)'
                                            title="Editar"
                                        >
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button 
                                            class="btn btn-sm btn-danger" 
                                            onclick="excluirEvento(<?php echo $evt['id']; ?>)"
                                            title="Excluir"
                                        >
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <div style="margin-top: 20px;">
                <a href="/cloud/pages/avaliacoes_caveira.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Voltar
                </a>
            </div>
        </div>
    </div>
</div>

<script>
function editarEvento(evento) {
    document.getElementById('evento_id').value = evento.id;
    document.getElementById('tipo').value = evento.tipo;
    document.getElementById('data_evento').value = evento.data_evento;
    document.getElementById('titulo').value = evento.titulo;
    document.getElementById('descricao').value = evento.descricao || '';
    document.getElementById('ordem').value = evento.ordem;
    document.querySelector('input[name="acao"]').value = 'editar';
    
    // Scroll para o formulário
    window.scrollTo({ top: 0, behavior: 'smooth' });
    document.getElementById('tipo').focus();
}

function excluirEvento(id) {
    if (confirm('⚠️ ATENÇÃO!\n\nAo excluir este evento, todas as presenças registradas para ele também serão excluídas.\n\nDeseja realmente continuar?')) {
        const avaliacao_id = <?php echo $avaliacao_id; ?>;
        window.location.href = `/cloud/actions/evento_caveira_action.php?acao=excluir&evento_id=${id}&avaliacao_id=${avaliacao_id}`;
    }
}

function limparFormulario() {
    document.getElementById('formEvento').reset();
    document.getElementById('evento_id').value = '';
    document.getElementById('ordem').value = <?php echo count($eventos) + 1; ?>;
    document.querySelector('input[name="acao"]').value = 'cadastrar';
}
</script>

<?php require_once '../includes/footer.php'; ?>
