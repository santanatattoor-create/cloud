<?php
session_start();
require_once '../config/database.php';
require_once '../includes/session.php';

verificar_login();

if (isset($_GET['regional_id'])) {
    $regional_id = intval($_GET['regional_id']);
    
    $sql = "SELECT codigo, nome_divisao 
            FROM divisoes 
            WHERE regional_id = ?
            ORDER BY nome_divisao";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $regional_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $divisoes = [];
    while ($row = $result->fetch_assoc()) {
        $divisoes[] = $row;
    }
    
    echo json_encode($divisoes);
} else {
    echo json_encode([]);
}
?>