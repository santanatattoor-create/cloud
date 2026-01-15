<?php
session_start();
require_once '../config/database.php';
require_once '../includes/session.php';

verificar_login();
verificar_acesso(['admin', 'Operacional']);

$acao = $_REQUEST['acao'] ?? '';

switch ($acao) {
    case 'cadastrar':
        cadastrarUsuario();
        break;
    case 'editar':
        editarUsuario();
        break;
    case 'excluir':
        excluirUsuario();
        break;
    default:
        header("Location: /cloud/pages/usuarios.php?erro=" . urlencode("Ação inválida"));
        exit();
}

function cadastrarUsuario() {
    global $conn;
    
    $nome_colete = limpar_entrada($_POST['nome_colete']);
    $usuario = limpar_entrada($_POST['usuario']);
    $senha = $_POST['senha'];
    $email = limpar_entrada($_POST['email']);
    $cargo = limpar_entrada($_POST['cargo']);
    $regional_id = !empty($_POST['regional_id']) ? intval($_POST['regional_id']) : null;
    $divisao_id = !empty($_POST['divisao_id']) ? intval($_POST['divisao_id']) : null;
    
    // Para CMD Operacional, o comando vem do comando_select
    if ($cargo === 'CMD Operacional' && !empty($_POST['comando_select'])) {
        $comando_id = intval($_POST['comando_select']);
    } else {
        $comando_id = !empty($_POST['comando_id']) ? intval($_POST['comando_id']) : null;
    }
    
    // Validar
    if (empty($nome_colete) || empty($usuario) || empty($senha) || empty($cargo)) {
        header("Location: /cloud/pages/usuarios.php?erro=" . urlencode("Preencha todos os campos obrigatórios"));
        exit();
    }
    
    // Validar formato do email (apenas se preenchido)
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: /cloud/pages/usuarios.php?erro=" . urlencode("Email inválido"));
        exit();
    }
    
    // Validar comando_id para CMD Operacional
    if ($cargo === 'CMD Operacional' && empty($comando_id)) {
        header("Location: /cloud/pages/usuarios.php?erro=" . urlencode("Comando é obrigatório para CMD Operacional"));
        exit();
    }
    
    // Validar regional_id baseado no cargo
    // Admin: regional opcional
    // CMD Operacional: regional NÃO (vê todo o comando)
    // Operacional: regional obrigatório
    // Subdiretor e 01 Caveira: regional obrigatório
    if ($cargo !== 'admin' && $cargo !== 'CMD Operacional' && empty($regional_id)) {
        header("Location: /cloud/pages/usuarios.php?erro=" . urlencode("Regional é obrigatória para este cargo"));
        exit();
    }
    
    // Validar divisao_id para Subdiretor e 01 Caveira
    if (($cargo === 'Subdiretor' || $cargo === '01 Caveira') && empty($divisao_id)) {
        header("Location: /cloud/pages/usuarios.php?erro=" . urlencode("Divisão é obrigatória para este cargo"));
        exit();
    }
    
    // Verificar permissão do operacional
    if (is_operacional()) {
        $usuario_atual = obter_usuario_logado();
        if ($regional_id != $usuario_atual['regional_id']) {
            header("Location: /cloud/pages/usuarios.php?erro=" . urlencode("Você só pode cadastrar usuários para sua regional"));
            exit();
        }
        
        // Operacional não pode criar admin nem CMD Operacional
        if ($cargo === 'admin' || $cargo === 'CMD Operacional') {
            header("Location: /cloud/pages/usuarios.php?erro=" . urlencode("Você não tem permissão para criar administradores ou CMD Operacional"));
            exit();
        }
    }
    
    // Verificar se cargo é 01 Caveira - apenas um por regional
    if ($cargo === '01 Caveira' && $regional_id) {
        $sql_check_caveira = "SELECT codigo FROM usuarios WHERE cargo = '01 Caveira' AND regional_id = ?";
        $stmt_check = $conn->prepare($sql_check_caveira);
        $stmt_check->bind_param("i", $regional_id);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();
        
        if ($result_check->num_rows > 0) {
            header("Location: /cloud/pages/usuarios.php?erro=" . urlencode("Já existe um 01 Caveira cadastrado para esta regional"));
            exit();
        }
    }
    
    // Se cargo é Admin ou Operacional, divisao_id deve ser null
    if ($cargo === 'admin' || $cargo === 'Operacional') {
        $divisao_id = null;
    }
    
    // Se cargo é Admin, regional_id também deve ser null
    if ($cargo === 'admin') {
        $regional_id = null;
    }
    
    // Verificar se usuário já existe
    $sql_check = "SELECT codigo FROM usuarios WHERE usuario = ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("s", $usuario);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    
    if ($result_check->num_rows > 0) {
        header("Location: /cloud/pages/usuarios.php?erro=" . urlencode("Este usuário já está cadastrado"));
        exit();
    }
    
    // Verificar se email já existe (apenas se email não estiver vazio)
    if (!empty($email)) {
        $sql_check_email = "SELECT codigo FROM usuarios WHERE email = ?";
        $stmt_check_email = $conn->prepare($sql_check_email);
        $stmt_check_email->bind_param("s", $email);
        $stmt_check_email->execute();
        $result_check_email = $stmt_check_email->get_result();
        
        if ($result_check_email->num_rows > 0) {
            header("Location: /cloud/pages/usuarios.php?erro=" . urlencode("Este email já está cadastrado"));
            exit();
        }
    }
    
    // Gerar hash MD5 da senha
    $senha_hash = md5($senha);
    
    // Inserir COM primeira_senha = 1 e email
    $sql = "INSERT INTO usuarios (nome_colete, usuario, senha, email, primeira_senha, cargo, regional_id, divisao_id, comando_id) 
            VALUES (?, ?, ?, ?, 1, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssssiii", $nome_colete, $usuario, $senha_hash, $email, $cargo, $regional_id, $divisao_id, $comando_id);
    
    if ($stmt->execute()) {
        header("Location: /cloud/pages/usuarios.php?sucesso=" . urlencode("Usuário cadastrado com sucesso. No primeiro login será solicitada a troca de senha."));
    } else {
        header("Location: /cloud/pages/usuarios.php?erro=" . urlencode("Erro ao cadastrar usuário"));
    }
    exit();
}

function editarUsuario() {
    global $conn;
    
    $codigo = intval($_POST['codigo']);
    $nome_colete = limpar_entrada($_POST['nome_colete']);
    $usuario = limpar_entrada($_POST['usuario']);
    $senha = $_POST['senha'] ?? '';
    $email = limpar_entrada($_POST['email']);
    $cargo = limpar_entrada($_POST['cargo']);
    $regional_id = !empty($_POST['regional_id']) ? intval($_POST['regional_id']) : null;
    $divisao_id = !empty($_POST['divisao_id']) ? intval($_POST['divisao_id']) : null;
    
    // Para CMD Operacional, o comando vem do comando_select
    if ($cargo === 'CMD Operacional' && !empty($_POST['comando_select'])) {
        $comando_id = intval($_POST['comando_select']);
    } else {
        $comando_id = !empty($_POST['comando_id']) ? intval($_POST['comando_id']) : null;
    }
    
    // Validar
    if (empty($nome_colete) || empty($usuario) || empty($cargo) || $codigo <= 0) {
        header("Location: /cloud/pages/usuarios.php?erro=" . urlencode("Dados inválidos"));
        exit();
    }
    
    // Validar formato do email (apenas se preenchido)
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: /cloud/pages/usuarios.php?erro=" . urlencode("Email inválido"));
        exit();
    }
    
    // Validar comando_id para CMD Operacional
    if ($cargo === 'CMD Operacional' && empty($comando_id)) {
        header("Location: /cloud/pages/usuarios.php?erro=" . urlencode("Comando é obrigatório para CMD Operacional"));
        exit();
    }
    
    // Validar regional_id baseado no cargo (edição)
    // Admin: regional opcional
    // CMD Operacional: regional NÃO (vê todo o comando)
    // Operacional: regional obrigatório
    // Subdiretor e 01 Caveira: regional obrigatório
    if ($cargo !== 'admin' && $cargo !== 'CMD Operacional' && empty($regional_id)) {
        header("Location: /cloud/pages/usuarios.php?erro=" . urlencode("Regional é obrigatória para este cargo"));
        exit();
    }
    
    // Validar divisao_id para Subdiretor e 01 Caveira (edição)
    if (($cargo === 'Subdiretor' || $cargo === '01 Caveira') && empty($divisao_id)) {
        header("Location: /cloud/pages/usuarios.php?erro=" . urlencode("Divisão é obrigatória para este cargo"));
        exit();
    }
    
    // Verificar permissão do operacional
    if (is_operacional()) {
        $usuario_atual = obter_usuario_logado();
        if ($regional_id != $usuario_atual['regional_id']) {
            header("Location: /cloud/pages/usuarios.php?erro=" . urlencode("Você só pode editar usuários da sua regional"));
            exit();
        }
        
        // Operacional não pode editar admin nem CMD Operacional
        if ($cargo === 'admin' || $cargo === 'CMD Operacional') {
            header("Location: /cloud/pages/usuarios.php?erro=" . urlencode("Você não tem permissão para editar administradores ou CMD Operacional"));
            exit();
        }
    }
    
    // Verificar se cargo é 01 Caveira - apenas um por regional
    if ($cargo === '01 Caveira' && $regional_id) {
        $sql_check_caveira = "SELECT codigo FROM usuarios WHERE cargo = '01 Caveira' AND regional_id = ? AND codigo != ?";
        $stmt_check = $conn->prepare($sql_check_caveira);
        $stmt_check->bind_param("ii", $regional_id, $codigo);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();
        
        if ($result_check->num_rows > 0) {
            header("Location: /cloud/pages/usuarios.php?erro=" . urlencode("Já existe um 01 Caveira cadastrado para esta regional"));
            exit();
        }
    }
    
    // Se cargo é Admin ou Operacional, divisao_id deve ser null
    if ($cargo === 'admin' || $cargo === 'Operacional') {
        $divisao_id = null;
    }
    
    // Se cargo é Admin, regional_id também deve ser null
    if ($cargo === 'admin') {
        $regional_id = null;
    }
    
    // Se cargo é CMD Operacional, regional_id e divisao_id devem ser null
    if ($cargo === 'CMD Operacional') {
        $regional_id = null;
        $divisao_id = null;
    }
    
    // Verificar se já existe outro usuário com o mesmo nome
    $sql_check = "SELECT codigo FROM usuarios WHERE usuario = ? AND codigo != ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("si", $usuario, $codigo);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    
    if ($result_check->num_rows > 0) {
        header("Location: /cloud/pages/usuarios.php?erro=" . urlencode("Já existe outro usuário com este nome de login"));
        exit();
    }
    
    // Verificar se já existe outro usuário com o mesmo email (apenas se email não estiver vazio)
    if (!empty($email)) {
        $sql_check_email = "SELECT codigo FROM usuarios WHERE email = ? AND codigo != ?";
        $stmt_check_email = $conn->prepare($sql_check_email);
        $stmt_check_email->bind_param("si", $email, $codigo);
        $stmt_check_email->execute();
        $result_check_email = $stmt_check_email->get_result();
        
        if ($result_check_email->num_rows > 0) {
            header("Location: /cloud/pages/usuarios.php?erro=" . urlencode("Já existe outro usuário com este email"));
            exit();
        }
    }
    
    // Atualizar com ou sem senha
    if (!empty($senha)) {
        $senha_hash = md5($senha);
        // Se trocar senha manualmente, marcar primeira_senha = 0
        $sql = "UPDATE usuarios SET nome_colete = ?, usuario = ?, senha = ?, email = ?, primeira_senha = 0, cargo = ?, 
                regional_id = ?, divisao_id = ?, comando_id = ? WHERE codigo = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssiiii", $nome_colete, $usuario, $senha_hash, $email, $cargo, $regional_id, $divisao_id, $comando_id, $codigo);
    } else {
        $sql = "UPDATE usuarios SET nome_colete = ?, usuario = ?, email = ?, cargo = ?, 
                regional_id = ?, divisao_id = ?, comando_id = ? WHERE codigo = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssiiii", $nome_colete, $usuario, $email, $cargo, $regional_id, $divisao_id, $comando_id, $codigo);
    }
    
    if ($stmt->execute()) {
        header("Location: /cloud/pages/usuarios.php?sucesso=" . urlencode("Usuário atualizado com sucesso"));
    } else {
        header("Location: /cloud/pages/usuarios.php?erro=" . urlencode("Erro ao atualizar usuário"));
    }
    exit();
}

function excluirUsuario() {
    global $conn;
    
    $codigo = intval($_GET['codigo']);
    
    if ($codigo <= 0) {
        header("Location: /cloud/pages/usuarios.php?erro=" . urlencode("Código inválido"));
        exit();
    }
    
    // Não permitir excluir o próprio usuário
    $usuario_atual = obter_usuario_logado();
    if ($codigo == $usuario_atual['codigo']) {
        header("Location: /cloud/pages/usuarios.php?erro=" . urlencode("Você não pode excluir seu próprio usuário"));
        exit();
    }
    
    // Verificar se é admin
    $sql_check_admin = "SELECT cargo FROM usuarios WHERE codigo = ?";
    $stmt_check = $conn->prepare($sql_check_admin);
    $stmt_check->bind_param("i", $codigo);
    $stmt_check->execute();
    $result = $stmt_check->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        // Operacional não pode excluir admin
        if ($user['cargo'] === 'admin' && !is_admin()) {
            header("Location: /cloud/pages/usuarios.php?erro=" . urlencode("Você não tem permissão para excluir administradores"));
            exit();
        }
    }
    
    // Excluir
    $sql = "DELETE FROM usuarios WHERE codigo = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $codigo);
    
    if ($stmt->execute()) {
        header("Location: /cloud/pages/usuarios.php?sucesso=" . urlencode("Usuário excluído com sucesso"));
    } else {
        header("Location: /cloud/pages/usuarios.php?erro=" . urlencode("Erro ao excluir usuário"));
    }
    exit();
}
?>