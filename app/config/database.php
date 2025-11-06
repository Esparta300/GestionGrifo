<?php
class Database {
    // Configuración CORRECTA para InfinityFree
    private $host = "sql107.infinityfree.com";
    private $db_name = "if0_40266948_gestionuser";  // Este es correcto según tu lista
    private $username = "if0_40266948";
    private $password = "GestionUser";  // Tu contraseña real
    public $conn;

    public function getConnection() {
        $this->conn = null;
        
        try {
            // Conexión con opciones adicionales para mejor manejo de errores
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4",
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_TIMEOUT => 30
                ]
            );
            
            error_log("✅ CONEXIÓN BD: Conexión establecida correctamente a " . $this->db_name);
            
        } catch(PDOException $exception) {
            error_log("❌ ERROR CONEXIÓN BD: " . $exception->getMessage());
            throw new Exception("Error de conexión a la base de datos: " . $exception->getMessage());
        }
        
        return $this->conn;
    }
}
?>