<?php
/**
 * CAVEIRA ACTION - Versão com Histórico Completo
 * 
 * Este arquivo gerencia todas as ações relacionadas a caveiras:
 * - Salvar equipe completa
 * - Adicionar novo caveira
 * - Mover/Promover/Rebaixar
 * - Remover da equipe
 * 
 * Todas as ações são registradas no histórico_movimentacoes
 */

session_start();
require_once '../config/database.php';
require_once '../includes/session.php';

verificar_login();
verificar_acesso(['admin', 'Operacional', '01 Caveira']);

$usuario_atual = obter_usuario_logado();
$usuario_id = $usuario_atual['codigo'];

// Verificar ação
$acao = $_POST['acao'] ?? $_GET['acao'] ?? '';

/**
 * AÇÃO: SALVAR EQUIPE COMPLETA
 * Salva todos os titulares e suplentes de uma vez
 */
if ($acao == 'salvar') {
    $regional_id = intval($_POST['regional_id']);
    
    // Verificar permissão
    if (!is_admin() && $usuario_atual['regional_id'] != $regional_id) {
        header("Location: /cloud/pages/caveiras.php?erro=" . urlencode("Acesso negado"));
        exit();
    }
    
    $titulares = $_POST['titulares'] ?? [];
    $suplentes = $_POST['suplentes'] ?? [];
    
    $conn->begin_transaction();
    
    try {
        // Buscar 01 Caveira desta regional
        $sql_01 = "SELECT nome_colete FROM usuarios WHERE cargo = '01 Caveira' AND regional_id = ?";
        $stmt_01 = $conn->prepare($sql_01);
        $stmt_01->bind_param("i", $regional_id);
        $stmt_01->execute();
        $result_01 = $stmt_01->get_result();
        $nome_01_caveira = '';
        
        if ($result_01->num_rows > 0) {
            $row_01 = $result_01->fetch_assoc();
            $nome_01_caveira = $row_01['nome_colete'];
        }
        
        // Processar TITULARES
        for ($i = 1; $i <= 10; $i++) {
            $nome = ($i == 1) ? $nome_01_caveira : trim($titulares[$i] ?? '');
            
            if ($i == 1 && empty($nome)) {
                throw new Exception("01 Caveira não encontrado para esta regional");
            }
            
            // Verificar se já existe este caveira nesta posição
            $sql_check = "SELECT codigo, nome_colete, status FROM caveiras 
                         WHERE regional_id = ? AND tipo = 'Titular' AND posicao = ?";
            $stmt_check = $conn->prepare($sql_check);
            $stmt_check->bind_param("ii", $regional_id, $i);
            $stmt_check->execute();
            $existing = $stmt_check->get_result()->fetch_assoc();
            
            if (!empty($nome)) {
                if ($existing) {
                    // Já existe - atualizar se nome mudou
                    if ($existing['nome_colete'] != $nome) {
                        $sql_update = "UPDATE caveiras SET nome_colete = ? WHERE codigo = ?";
                        $stmt_update = $conn->prepare($sql_update);
                        $stmt_update->bind_param("si", $nome, $existing['codigo']);
                        $stmt_update->execute();
                    }
                    
                    // Se estava inativo, reativar
                    if ($existing['status'] == 'inativo') {
                        $sql_reativar = "UPDATE caveiras 
                                       SET status = 'ativo', data_saida = NULL 
                                       WHERE codigo = ?";
                        $stmt_reativar = $conn->prepare($sql_reativar);
                        $stmt_reativar->bind_param("i", $existing['codigo']);
                        $stmt_reativar->execute();
                        
                        // Registrar reativação no histórico
                        $sql_hist = "INSERT INTO historico_movimentacoes 
                                    (caveira_id, regional_id, tipo_movimentacao, 
                                     tipo_novo, posicao_nova, observacao, usuario_responsavel)
                                    VALUES (?, ?, 'entrada', 'Titular', ?, 'Reativado', ?)";
                        $stmt_hist = $conn->prepare($sql_hist);
                        $stmt_hist->bind_param("iiii", $existing['codigo'], $regional_id, $i, $usuario_id);
                        $stmt_hist->execute();
                    }
                } else {
                    // Não existe - criar novo
                    $sql_insert = "INSERT INTO caveiras 
                                  (regional_id, posicao, tipo, nome_colete, status, data_entrada) 
                                  VALUES (?, ?, 'Titular', ?, 'ativo', NOW())";
                    $stmt_insert = $conn->prepare($sql_insert);
                    $stmt_insert->bind_param("iis", $regional_id, $i, $nome);
                    $stmt_insert->execute();
                    
                    $novo_id = $conn->insert_id;
                    
                    // Registrar entrada no histórico
                    $sql_hist = "INSERT INTO historico_movimentacoes 
                                (caveira_id, regional_id, tipo_movimentacao, 
                                 tipo_novo, posicao_nova, observacao, usuario_responsavel)
                                VALUES (?, ?, 'entrada', 'Titular', ?, 'Cadastro inicial', ?)";
                    $stmt_hist = $conn->prepare($sql_hist);
                    $stmt_hist->bind_param("iiii", $novo_id, $regional_id, $i, $usuario_id);
                    $stmt_hist->execute();
                }
            } else {
                // Nome vazio - se existir, remover (inativar)
                if ($existing && $existing['status'] == 'ativo') {
                    $sql_inativar = "UPDATE caveiras 
                                   SET status = 'inativo', data_saida = NOW() 
                                   WHERE codigo = ?";
                    $stmt_inativar = $conn->prepare($sql_inativar);
                    $stmt_inativar->bind_param("i", $existing['codigo']);
                    $stmt_inativar->execute();
                    
                    // Registrar saída no histórico
                    $sql_hist = "INSERT INTO historico_movimentacoes 
                                (caveira_id, regional_id, tipo_movimentacao, 
                                 observacao, usuario_responsavel)
                                VALUES (?, ?, 'saida', 'Removido pelo formulário', ?)";
                    $stmt_hist = $conn->prepare($sql_hist);
                    $stmt_hist->bind_param("iii", $existing['codigo'], $regional_id, $usuario_id);
                    $stmt_hist->execute();
                }
            }
        }
        
        // Processar SUPLENTES
        for ($i = 1; $i <= 10; $i++) {
            $nome = trim($suplentes[$i] ?? '');
            
            // Verificar se já existe este caveira nesta posição
            $sql_check = "SELECT codigo, nome_colete, status FROM caveiras 
                         WHERE regional_id = ? AND tipo = 'Suplente' AND posicao = ?";
            $stmt_check = $conn->prepare($sql_check);
            $stmt_check->bind_param("ii", $regional_id, $i);
            $stmt_check->execute();
            $existing = $stmt_check->get_result()->fetch_assoc();
            
            if (!empty($nome)) {
                if ($existing) {
                    // Já existe - atualizar se nome mudou
                    if ($existing['nome_colete'] != $nome) {
                        $sql_update = "UPDATE caveiras SET nome_colete = ? WHERE codigo = ?";
                        $stmt_update = $conn->prepare($sql_update);
                        $stmt_update->bind_param("si", $nome, $existing['codigo']);
                        $stmt_update->execute();
                    }
                    
                    // Se estava inativo, reativar
                    if ($existing['status'] == 'inativo') {
                        $sql_reativar = "UPDATE caveiras 
                                       SET status = 'ativo', data_saida = NULL 
                                       WHERE codigo = ?";
                        $stmt_reativar = $conn->prepare($sql_reativar);
                        $stmt_reativar->bind_param("i", $existing['codigo']);
                        $stmt_reativar->execute();
                        
                        // Registrar reativação no histórico
                        $sql_hist = "INSERT INTO historico_movimentacoes 
                                    (caveira_id, regional_id, tipo_movimentacao, 
                                     tipo_novo, posicao_nova, observacao, usuario_responsavel)
                                    VALUES (?, ?, 'entrada', 'Suplente', ?, 'Reativado', ?)";
                        $stmt_hist = $conn->prepare($sql_hist);
                        $stmt_hist->bind_param("iiii", $existing['codigo'], $regional_id, $i, $usuario_id);
                        $stmt_hist->execute();
                    }
                } else {
                    // Não existe - criar novo
                    $sql_insert = "INSERT INTO caveiras 
                                  (regional_id, posicao, tipo, nome_colete, status, data_entrada) 
                                  VALUES (?, ?, 'Suplente', ?, 'ativo', NOW())";
                    $stmt_insert = $conn->prepare($sql_insert);
                    $stmt_insert->bind_param("iis", $regional_id, $i, $nome);
                    $stmt_insert->execute();
                    
                    $novo_id = $conn->insert_id;
                    
                    // Registrar entrada no histórico
                    $sql_hist = "INSERT INTO historico_movimentacoes 
                                (caveira_id, regional_id, tipo_movimentacao, 
                                 tipo_novo, posicao_nova, observacao, usuario_responsavel)
                                VALUES (?, ?, 'entrada', 'Suplente', ?, 'Cadastro inicial', ?)";
                    $stmt_hist = $conn->prepare($sql_hist);
                    $stmt_hist->bind_param("iiii", $novo_id, $regional_id, $i, $usuario_id);
                    $stmt_hist->execute();
                }
            } else {
                // Nome vazio - se existir, remover (inativar)
                if ($existing && $existing['status'] == 'ativo') {
                    $sql_inativar = "UPDATE caveiras 
                                   SET status = 'inativo', data_saida = NOW() 
                                   WHERE codigo = ?";
                    $stmt_inativar = $conn->prepare($sql_inativar);
                    $stmt_inativar->bind_param("i", $existing['codigo']);
                    $stmt_inativar->execute();
                    
                    // Registrar saída no histórico
                    $sql_hist = "INSERT INTO historico_movimentacoes 
                                (caveira_id, regional_id, tipo_movimentacao, 
                                 observacao, usuario_responsavel)
                                VALUES (?, ?, 'saida', 'Removido pelo formulário', ?)";
                    $stmt_hist = $conn->prepare($sql_hist);
                    $stmt_hist->bind_param("iii", $existing['codigo'], $regional_id, $usuario_id);
                    $stmt_hist->execute();
                }
            }
        }
        
        $conn->commit();
        header("Location: /cloud/pages/caveiras.php?regional_id=$regional_id&sucesso=" . 
               urlencode("Equipe Caveira salva com sucesso!"));
        
    } catch (Exception $e) {
        $conn->rollback();
        header("Location: /cloud/pages/caveiras.php?regional_id=$regional_id&erro=" . 
               urlencode("Erro ao salvar: " . $e->getMessage()));
    }
    exit();
}

/**
 * AÇÃO: MOVER CAVEIRA (usando stored procedure)
 * Promove, rebaixa ou troca posição
 */
if ($acao == 'mover') {
    $caveira_id = intval($_POST['caveira_id'] ?? $_GET['caveira_id'] ?? 0);
    $novo_tipo = $_POST['novo_tipo'] ?? $_GET['novo_tipo'] ?? '';
    $nova_posicao = intval($_POST['nova_posicao'] ?? $_GET['nova_posicao'] ?? 0);
    $observacao = $_POST['observacao'] ?? 'Movimentação manual';
    
    if ($caveira_id <= 0 || $nova_posicao <= 0 || $nova_posicao > 10) {
        header("Location: /cloud/pages/mover_caveiras.php?erro=" . urlencode("Dados inválidos"));
        exit();
    }
    
    // Chamar stored procedure
    $sql_call = "CALL sp_mover_caveira(?, ?, ?, ?, ?)";
    $stmt_call = $conn->prepare($sql_call);
    $stmt_call->bind_param("issis", $caveira_id, $novo_tipo, $nova_posicao, $usuario_id, $observacao);
    
    try {
        $stmt_call->execute();
        
        $regional_id = intval($_POST['regional_id'] ?? $_GET['regional_id'] ?? 0);
        header("Location: /cloud/pages/mover_caveiras.php?regional_id=$regional_id&sucesso=" . 
               urlencode("Caveira movido com sucesso!"));
    } catch (Exception $e) {
        header("Location: /cloud/pages/mover_caveiras.php?erro=" . 
               urlencode("Erro ao mover: " . $e->getMessage()));
    }
    exit();
}

/**
 * AÇÃO: REMOVER CAVEIRA (usando stored procedure)
 * Marca como inativo, não deleta
 */
if ($acao == 'remover') {
    $caveira_id = intval($_POST['caveira_id'] ?? $_GET['caveira_id'] ?? 0);
    $observacao = $_POST['observacao'] ?? 'Removido da equipe';
    
    if ($caveira_id <= 0) {
        header("Location: /cloud/pages/mover_caveiras.php?erro=" . urlencode("Caveira inválido"));
        exit();
    }
    
    // Chamar stored procedure
    $sql_call = "CALL sp_remover_caveira(?, ?, ?)";
    $stmt_call = $conn->prepare($sql_call);
    $stmt_call->bind_param("iis", $caveira_id, $usuario_id, $observacao);
    
    try {
        $stmt_call->execute();
        
        $regional_id = intval($_POST['regional_id'] ?? $_GET['regional_id'] ?? 0);
        header("Location: /cloud/pages/mover_caveiras.php?regional_id=$regional_id&sucesso=" . 
               urlencode("Caveira removido da equipe com sucesso!"));
    } catch (Exception $e) {
        header("Location: /cloud/pages/mover_caveiras.php?erro=" . 
               urlencode("Erro ao remover: " . $e->getMessage()));
    }
    exit();
}

// Ação desconhecida
header("Location: /cloud/pages/caveiras.php?erro=" . urlencode("Ação inválida"));
exit();
?>
