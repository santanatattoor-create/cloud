<?php
$page_title = "Dashboard";
require_once 'config/database.php';
require_once 'includes/header.php';

// Estatísticas gerais
$total_usuarios = 0;
$total_regionais = 0;
$total_divisoes = 0;
$total_comandos = 0;

// Total de usuários
$result = $conn->query("SELECT COUNT(*) as total FROM usuarios");
if ($result) {
    $row = $result->fetch_assoc();
    $total_usuarios = $row['total'];
}

// Total de regionais
if (is_admin()) {
    $result = $conn->query("SELECT COUNT(*) as total FROM regionais");
} else if (is_operacional()) {
    $regional_id = $usuario['regional_id'];
    $result = $conn->query("SELECT COUNT(*) as total FROM regionais WHERE codigo = $regional_id");
} else {
    $result = null;
}

if ($result) {
    $row = $result->fetch_assoc();
    $total_regionais = $row['total'];
}

// Total de divisões
if (is_admin()) {
    $result = $conn->query("SELECT COUNT(*) as total FROM divisoes");
} else if (is_operacional()) {
    $regional_id = $usuario['regional_id'];
    $result = $conn->query("SELECT COUNT(*) as total FROM divisoes WHERE regional_id = $regional_id");
} else if (is_subdiretor()) {
    $divisao_id = $usuario['divisao_id'];
    $result = $conn->query("SELECT COUNT(*) as total FROM divisoes WHERE codigo = $divisao_id");
} else {
    $result = null;
}

if ($result) {
    $row = $result->fetch_assoc();
    $total_divisoes = $row['total'];
}

// Total de comandos
$result = $conn->query("SELECT COUNT(*) as total FROM comandos");
if ($result) {
    $row = $result->fetch_assoc();
    $total_comandos = $row['total'];
}

// Buscar informações recentes
$ultimas_atividades = [];

if (is_admin() || is_operacional()) {
    $sql = "SELECT 'Usuário' as tipo, nome_colete as descricao, data_cadastro 
            FROM usuarios 
            ORDER BY data_cadastro DESC 
            LIMIT 5";
    $result = $conn->query($sql);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $ultimas_atividades[] = $row;
        }
    }
}
?>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-info">
            <h4>Total de Usuários</h4>
            <p><?php echo $total_usuarios; ?></p>
        </div>
        <div class="stat-icon blue">
            <i class="fas fa-users"></i>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <h4>Regionais</h4>
            <p><?php echo $total_regionais; ?></p>
        </div>
        <div class="stat-icon green">
            <i class="fas fa-map-marked-alt"></i>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <h4>Divisões</h4>
            <p><?php echo $total_divisoes; ?></p>
        </div>
        <div class="stat-icon purple">
            <i class="fas fa-sitemap"></i>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <h4>Comandos</h4>
            <p><?php echo $total_comandos; ?></p>
        </div>
        <div class="stat-icon yellow">
            <i class="fas fa-shield-alt"></i>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3>
            <i class="fas fa-chart-line"></i> Bem-vindo ao Sistema
        </h3>
    </div>
    <div class="card-body">
        <p style="font-size: 16px; line-height: 1.8; color: var(--text-secondary);">
            Olá, <strong style="color: var(--text-primary);"><?php echo htmlspecialchars($usuario['nome_colete']); ?></strong>!
        </p>
        <p style="font-size: 16px; line-height: 1.8; color: var(--text-secondary);">
            Você está logado como: <strong style="color: var(--primary-color);"><?php echo htmlspecialchars($usuario['cargo']); ?></strong>
        </p>
        <p style="font-size: 14px; margin-top: 20px; color: var(--text-secondary);">
            Utilize o menu lateral para navegar pelas funcionalidades disponíveis para seu nível de acesso.
        </p>
    </div>
</div>

<?php if (!empty($ultimas_atividades)): ?>
<div class="card">
    <div class="card-header">
        <h3>
            <i class="fas fa-clock"></i> Últimas Atividades
        </h3>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Tipo</th>
                        <th>Descrição</th>
                        <th>Data</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ultimas_atividades as $atividade): ?>
                    <tr>
                        <td>
                            <span class="badge badge-primary">
                                <?php echo htmlspecialchars($atividade['tipo']); ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($atividade['descricao']); ?></td>
                        <td><?php echo date('d/m/Y H:i', strtotime($atividade['data_cadastro'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h3>
            <i class="fas fa-info-circle"></i> Acesso Rápido
        </h3>
    </div>
    <div class="card-body">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
            
            <?php if (is_admin() || is_operacional()): ?>
            <a href="/cloud/pages/usuarios.php" class="btn btn-primary">
                <i class="fas fa-users"></i> Gerenciar Usuários
            </a>
            <?php endif; ?>

            <?php if (is_admin()): ?>
            <a href="/cloud/pages/comandos.php" class="btn btn-secondary">
                <i class="fas fa-shield-alt"></i> Comandos
            </a>
            <a href="/cloud/pages/regionais.php" class="btn btn-secondary">
                <i class="fas fa-map-marked-alt"></i> Regionais
            </a>
            <?php endif; ?>

            <?php if (is_admin() || is_operacional()): ?>
            <a href="/cloud/pages/divisoes.php" class="btn btn-secondary">
                <i class="fas fa-sitemap"></i> Divisões
            </a>
            <?php endif; ?>

            <?php if (is_admin() || is_operacional() || is_caveira()): ?>
            <a href="/cloud/pages/caveiras.php" class="btn btn-success">
                <i class="fas fa-user-secret"></i> Equipe Caveira
            </a>
            <?php endif; ?>

            <?php if (is_admin() || is_operacional() || is_subdiretor()): ?>
            <a href="/cloud/pages/insights.php" class="btn btn-success">
                <i class="fas fa-chart-line"></i> Insights
            </a>
            <?php endif; ?>

            <a href="/cloud/pages/relatorios.php" class="btn btn-primary">
                <i class="fas fa-file-alt"></i> Relatórios
            </a>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>