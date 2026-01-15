<?php
session_start();
require_once '../config/database.php';
require_once '../includes/session.php';

verificar_login();

// Verificar permissão
$usuario_logado = obter_usuario_logado();
$tem_permissao = is_admin() || is_operacional() || is_caveira();

if (!$tem_permissao) {
    header("Location: /cloud/dashboard.php?erro=" . urlencode("Acesso negado"));
    exit();
}

$reuniao_id = isset($_GET['reuniao_id']) ? intval($_GET['reuniao_id']) : 0;

if ($reuniao_id <= 0) {
    header("Location: /cloud/pages/reunioes_caveira.php?erro=" . urlencode("Reunião inválida"));
    exit();
}

// Buscar dados da reunião
$sql_reuniao = "SELECT r.*, reg.nome_regional 
                FROM reunioes_caveira r
                INNER JOIN regionais reg ON r.regional_id = reg.codigo
                WHERE r.codigo = ?";
$stmt_reuniao = $conn->prepare($sql_reuniao);
$stmt_reuniao->bind_param("i", $reuniao_id);
$stmt_reuniao->execute();
$reuniao = $stmt_reuniao->get_result()->fetch_assoc();

if (!$reuniao) {
    header("Location: /cloud/pages/reunioes_caveira.php?erro=" . urlencode("Reunião não encontrada"));
    exit();
}

// Se for Operacional, verificar regional
if (is_operacional() && !is_admin()) {
    if ($reuniao['regional_id'] != $usuario_logado['regional_id']) {
        header("Location: /cloud/pages/reunioes_caveira.php?erro=" . urlencode("Acesso negado"));
        exit();
    }
}

// Buscar caveiras
$sql_caveiras = "SELECT codigo, nome_colete, tipo, posicao 
                 FROM caveiras 
                 WHERE regional_id = ? 
                 ORDER BY CASE WHEN tipo = 'Titular' THEN 1 ELSE 2 END, posicao";
$stmt_cav = $conn->prepare($sql_caveiras);
$stmt_cav->bind_param("i", $reuniao['regional_id']);
$stmt_cav->execute();
$caveiras = $stmt_cav->get_result()->fetch_all(MYSQLI_ASSOC);

// Buscar presenças
$presencas = [];
foreach ($caveiras as $cav) {
    $sql_pres = "SELECT status FROM presencas_caveira WHERE caveira_id = ? AND reuniao_id = ?";
    $stmt_pres = $conn->prepare($sql_pres);
    $stmt_pres->bind_param("ii", $cav['codigo'], $reuniao_id);
    $stmt_pres->execute();
    $result = $stmt_pres->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $presencas[$cav['codigo']] = $row['status'];
    } else {
        $presencas[$cav['codigo']] = null;
    }
}

$page_title = "Editar Presenças - " . $reuniao['tipo'];
require_once '../includes/header.php';
?>

<div class="main-content">
    <div class="content-header">
        <div class="header-title">
            <h1><i class="fas fa-user-check"></i> Editar Presenças</h1>
            <p class="subtitle">
                <?php echo $reuniao['tipo']; ?> - 
                <?php echo date('d/m/Y', strtotime($reuniao['data'])); ?> - 
                Regional: <?php echo htmlspecialchars($reuniao['nome_regional']); ?>
            </p>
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

    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-clipboard-check"></i> Registrar Presenças</h2>
        </div>
        <div class="card-body">
            <?php if (empty($caveiras)): ?>
                <div style="padding: 40px; text-align: center;">
                    <h3>Nenhum caveira cadastrado</h3>
                    <p>Cadastre caveiras primeiro.</p>
                </div>
            <?php else: ?>
                <form method="POST" action="/cloud/actions/editar_presencas_reuniao_action.php">
                    <input type="hidden" name="reuniao_id" value="<?php echo $reuniao_id; ?>">
                    <input type="hidden" name="regional_id" value="<?php echo $reuniao['regional_id']; ?>">

                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th style="width: 250px;">Caveira</th>
                                    <th style="width: 100px;">Tipo</th>
                                    <th>Presença</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $tipo_atual = '';
                                foreach ($caveiras as $cav): 
                                    if ($cav['tipo'] != $tipo_atual):
                                        $tipo_atual = $cav['tipo'];
                                ?>
                                    <tr style="background: #e9ecef;">
                                        <td colspan="3">
                                            <strong><?php echo $cav['tipo'] == 'Titular' ? '💀 TITULARES' : '🪖 SUPLENTES'; ?></strong>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                                    <tr>
                                        <td>
                                            <?php echo str_pad($cav['posicao'], 2, "0", STR_PAD_LEFT); ?>. 
                                            <?php echo htmlspecialchars($cav['nome_colete']); ?>
                                        </td>
                                        <td><?php echo $cav['tipo']; ?></td>
                                        <td>
                                            <div style="display: flex; gap: 15px;">
                                                <label style="display: flex; align-items: center; gap: 5px; cursor: pointer;">
                                                    <input 
                                                        type="radio" 
                                                        name="presenca[<?php echo $cav['codigo']; ?>]" 
                                                        value="Presente"
                                                        <?php echo $presencas[$cav['codigo']] == 'Presente' ? 'checked' : ''; ?>
                                                    >
                                                    <span>✅ Presente</span>
                                                </label>
                                                <label style="display: flex; align-items: center; gap: 5px; cursor: pointer;">
                                                    <input 
                                                        type="radio" 
                                                        name="presenca[<?php echo $cav['codigo']; ?>]" 
                                                        value="Falta"
                                                        <?php echo $presencas[$cav['codigo']] == 'Falta' ? 'checked' : ''; ?>
                                                    >
                                                    <span>❌ Falta</span>
                                                </label>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="form-actions" style="margin-top: 20px;">
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-save"></i> Salvar Presenças
                        </button>
                        <a href="/cloud/pages/reunioes_caveira.php?regional_id=<?php echo $reuniao['regional_id']; ?>" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Voltar
                        </a>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
