<?php
session_start();
require_once '../config/database.php';
require_once '../includes/session.php';

verificar_login();

if (isset($_GET['regional_id'])) {
    $regional_id = intval($_GET['regional_id']);
    
    $sql = "SELECT c.codigo, c.comando 
            FROM regionais r
            INNER JOIN comandos c ON r.comando_id = c.codigo
            WHERE r.codigo = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $regional_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        echo json_encode([
            'comando_id' => $row['codigo'],
            'comando' => $row['comando']
        ]);
    } else {
        echo json_encode([
            'comando_id' => '',
            'comando' => ''
        ]);
    }
} else {
    echo json_encode([
        'comando_id' => '',
        'comando' => ''
    ]);
}
?>