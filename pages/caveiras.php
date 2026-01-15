<?php
$page_title = "Equipe Caveira";
require_once '../config/database.php';
require_once '../includes/header.php';

// Verificar permissão
verificar_acesso(['admin', 'CMD Operacional', 'Operacional', '01 Caveira']);

$usuario_atual = obter_usuario_logado();

// Determinar regional
if (is_admin()) {
    // Admin pode ver todas as regionais
    $sql_regionais = "SELECT * FROM regionais ORDER BY nome_regional";
    $result_regionais = $conn->query($sql_regionais);
    $regional_selecionada = isset($_GET['regional_id']) ? intval($_GET['regional_id']) : 0;
} else {
    // Operacional e 01 Caveira veem apenas sua regional
    $regional_selecionada = $usuario_atual['regional_id'];
}

// Buscar caveiras cadastrados
$caveiras_titulares = [];
$caveiras_suplentes = [];

if ($regional_selecionada > 0) {
    // Buscar titulares
    $sql_titulares = "SELECT * FROM caveiras WHERE regional_id = ? AND tipo = 'Titular' AND status = 'ativo' ORDER BY posicao";
    $stmt = $conn->prepare($sql_titulares);
    $stmt->bind_param("i", $regional_selecionada);
    $stmt->execute();
    $result_titulares = $stmt->get_result();
    
    while ($row = $result_titulares->fetch_assoc()) {
        $caveiras_titulares[$row['posicao']] = $row;
    }
    
    // Buscar suplentes
    $sql_suplentes = "SELECT * FROM caveiras WHERE regional_id = ? AND tipo = 'Suplente' AND status = 'ativo' ORDER BY posicao";
    $stmt = $conn->prepare($sql_suplentes);
    $stmt->bind_param("i", $regional_selecionada);
    $stmt->execute();
    $result_suplentes = $stmt->get_result();
    
    while ($row = $result_suplentes->fetch_assoc()) {
        $caveiras_suplentes[$row['posicao']] = $row;
    }
}

// Buscar nome do 01 Caveira desta regional
$nome_01_caveira = '';
if ($regional_selecionada > 0) {
    $sql_01 = "SELECT nome_colete FROM usuarios WHERE cargo = '01 Caveira' AND regional_id = ?";
    $stmt_01 = $conn->prepare($sql_01);
    $stmt_01->bind_param("i", $regional_selecionada);
    $stmt_01->execute();
    $result_01 = $stmt_01->get_result();
    
    if ($result_01->num_rows > 0) {
        $row_01 = $result_01->fetch_assoc();
        $nome_01_caveira = $row_01['nome_colete'];
    }
}
?>

<?php if (is_admin()): ?>
<div class="card mb-20">
    <div class="card-body">
        <form method="GET" action="caveiras.php">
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

<?php if ($regional_selecionada > 0): ?>

<div class="card">
    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
        <h3 style="margin: 0;">
            <i class="fas fa-user-secret"></i> Cadastro de Caveiras
        </h3>
        <a href="mover_caveiras.php?regional_id=<?php echo $regional_selecionada; ?>" class="btn btn-primary" title="Promover/Mover caveiras entre Titular e Suplente"><i class="fas fa-arrows-alt"></i> ↕️ Promover/Mover</a>
    </div>
    <div class="card-body">
        <form action="/cloud/actions/caveira_action.php" method="POST" id="formCaveira">
            <input type="hidden" name="acao" value="salvar">
            <input type="hidden" name="regional_id" value="<?php echo $regional_selecionada; ?>">

            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i>
                A posição 1 dos titulares é automaticamente preenchida com o 01 Caveira desta regional.
            </div>

            <!-- Titulares -->
            <h4 style="color: var(--text-primary); margin-top: 20px; margin-bottom: 15px;">
                <i class="fas fa-star"></i> Titulares
            </h4>
            
            <?php for ($i = 1; $i <= 10; $i++): ?>
            <div class="form-group">
                <label for="titular_<?php echo $i; ?>">
                    Titular <?php echo $i; ?> <?php echo ($i == 1) ? '<span style="color: var(--warning-color);">(01 Caveira)</span>' : ''; ?>
                </label>
                <input 
                    type="text" 
                    id="titular_<?php echo $i; ?>" 
                    name="titulares[<?php echo $i; ?>]" 
                    class="form-control" 
                    placeholder="<?php echo ($i == 1) ? 'Preenchido automaticamente' : 'Digite o nome do titular ' . $i; ?>"
                    value="<?php 
                        if ($i == 1) {
                            echo htmlspecialchars($nome_01_caveira);
                        } else {
                            echo isset($caveiras_titulares[$i]) ? htmlspecialchars($caveiras_titulares[$i]['nome_colete']) : '';
                        }
                    ?>"
                    <?php echo ($i == 1) ? 'readonly style="background-color: #1a1f2e;"' : ''; ?>
                >
            </div>
            <?php endfor; ?>

            <!-- Suplentes -->
            <h4 style="color: var(--text-primary); margin-top: 30px; margin-bottom: 15px;">
                <i class="fas fa-users"></i> Suplentes
            </h4>
            
            <?php for ($i = 1; $i <= 10; $i++): ?>
            <div class="form-group">
                <label for="suplente_<?php echo $i; ?>">
                    Suplente <?php echo $i; ?>
                </label>
                <input 
                    type="text" 
                    id="suplente_<?php echo $i; ?>" 
                    name="suplentes[<?php echo $i; ?>]" 
                    class="form-control" 
                    placeholder="Digite o nome do suplente <?php echo $i; ?>"
                    value="<?php echo isset($caveiras_suplentes[$i]) ? htmlspecialchars($caveiras_suplentes[$i]['nome_colete']) : ''; ?>"
                >
            </div>
            <?php endfor; ?>

            <div class="form-actions">
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-save"></i> Salvar Equipe
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Página de Reuniões/Missões -->
<div class="search-section">
    <div class="card">
        <div class="card-header">
            <h3>
                <i class="fas fa-calendar-alt"></i> Reuniões e Missões Caveira
            </h3>
            <a href="reunioes_caveira.php?regional_id=<?php echo $regional_selecionada; ?>" class="btn btn-primary">
                <i class="fas fa-plus"></i> Gerenciar Reuniões/Missões
            </a>
        </div>
        <div class="card-body">
            <?php
            // Buscar últimas reuniões/missões
            $sql_reunioes = "SELECT * FROM reunioes_caveira 
                            WHERE regional_id = ? 
                            ORDER BY data DESC 
                            LIMIT 5";
            $stmt_reunioes = $conn->prepare($sql_reunioes);
            $stmt_reunioes->bind_param("i", $regional_selecionada);
            $stmt_reunioes->execute();
            $result_reunioes = $stmt_reunioes->get_result();
            ?>
            
            <?php if ($result_reunioes->num_rows > 0): ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Tipo</th>
                            <th>Data</th>
                            <th>Descrição</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($reuniao = $result_reunioes->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <span class="badge <?php echo ($reuniao['tipo'] == 'Reunião') ? 'badge-primary' : 'badge-success'; ?>">
                                    <?php echo htmlspecialchars($reuniao['tipo']); ?>
                                </span>
                            </td>
                            <td><?php echo date('d/m/Y', strtotime($reuniao['data'])); ?></td>
                            <td><?php echo htmlspecialchars(substr($reuniao['descricao'], 0, 50)) . '...'; ?></td>
                            <td>
                                <a href="reunioes_caveira.php?regional_id=<?php echo $regional_selecionada; ?>#reuniao_<?php echo $reuniao['codigo']; ?>" 
                                   class="btn btn-sm btn-primary">
                                    <i class="fas fa-eye"></i> Ver
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <p class="text-center" style="color: var(--text-secondary);">
                Nenhuma reunião ou missão cadastrada para esta regional.
            </p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php else: ?>

<div class="card">
    <div class="card-body text-center">
        <i class="fas fa-info-circle" style="font-size: 48px; color: var(--primary-color); margin-bottom: 20px;"></i>
        <h3 style="color: var(--text-primary);">Selecione uma Regional</h3>
        <p style="color: var(--text-secondary);">
            Por favor, selecione uma regional acima para gerenciar a equipe Caveira.
        </p>
    </div>
</div>

<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>