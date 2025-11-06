<?php
// test_simple.php - Prueba más básica
try {
    $pdo = new PDO(
        "mysql:host=sql107.infinityfree.com;dbname=if0_40266948_gestionuser",
        "if0_40266948", 
        "GestionUser"
    );
    echo "✅ Conexión exitosa!";
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>