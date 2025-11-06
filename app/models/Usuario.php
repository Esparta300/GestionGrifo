<?php
class Usuario {
    private $conn;
    private $table_name = "usuarios";
    
    public $id_usuario;
    public $nombre_user;
    public $apellido;
    public $celular;
    public $fecha_registro;
    public $estado;
    public $id_contrasena;
    public $rol;
    
    public function __construct($db) {
        $this->conn = $db;
        error_log("🔧 MODELO USUARIO: Instancia creada");
    }
    
    // Diagnosticador: Crear usuario
    public function crear() {
        try {
            $query = "INSERT INTO " . $this->table_name . " 
                     (nombre_user, apellido, celular, estado, id_contrasena) 
                     VALUES (:nombre_user, :apellido, :celular, :estado, :id_contrasena)";
            
            $stmt = $this->conn->prepare($query);
            
            $stmt->bindParam(":nombre_user", $this->nombre_user);
            $stmt->bindParam(":apellido", $this->apellido);
            $stmt->bindParam(":celular", $this->celular);
            $stmt->bindParam(":estado", $this->estado);
            $stmt->bindParam(":id_contrasena", $this->id_contrasena);
            
            if ($stmt->execute()) {
                $this->id_usuario = $this->conn->lastInsertId();
                error_log("✅ USUARIO CREADO: ID " . $this->id_usuario . " - " . $this->nombre_user . " " . $this->apellido);
                return true;
            }
            
            error_log("❌ ERROR CREAR USUARIO: No se pudo ejecutar la consulta");
            return false;
            
        } catch (PDOException $e) {
            error_log("❌ EXCEPCIÓN CREAR USUARIO: " . $e->getMessage());
            return false;
        }
    }
    
    // Diagnosticador: Leer todos los usuarios
    public function leer() {
        try {
            $query = "SELECT u.*, d.rol 
                     FROM " . $this->table_name . " u 
                     LEFT JOIN datos_user d ON u.id_contrasena = d.id_datos_user";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            $resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);
            error_log("📖 USUARIOS LEÍDOS: " . count($resultado) . " usuarios encontrados");
            
            return $resultado;
            
        } catch (PDOException $e) {
            error_log("❌ ERROR LEER USUARIOS: " . $e->getMessage());
            return [];
        }
    }
    
    // Diagnosticador: Buscar usuario por nombre
    public function buscarPorNombre($nombre) {
        try {
            $query = "SELECT u.*, d.usuario, d.contrasena, d.rol 
                     FROM " . $this->table_name . " u 
                     JOIN datos_user d ON u.id_contrasena = d.id_datos_user 
                     WHERE u.nombre_user = :nombre AND u.estado = 1";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":nombre", $nombre);
            $stmt->execute();
            
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($usuario) {
                error_log("🔍 USUARIO ENCONTRADO: " . $nombre . " - Rol: " . $usuario['rol']);
            } else {
                error_log("⚠️ USUARIO NO ENCONTRADO: " . $nombre);
            }
            
            return $usuario;
            
        } catch (PDOException $e) {
            error_log("❌ ERROR BUSCAR USUARIO POR NOMBRE: " . $e->getMessage());
            return false;
        }
    }
    
    // Diagnosticador: Buscar usuario por celular
    public function buscarPorCelular($celular) {
        try {
            $query = "SELECT u.*, d.usuario, d.contrasena, d.rol 
                     FROM " . $this->table_name . " u 
                     JOIN datos_user d ON u.id_contrasena = d.id_datos_user 
                     WHERE u.celular = :celular";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":celular", $celular);
            $stmt->execute();
            
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($usuario) {
                error_log("🔍 USUARIO ENCONTRADO POR CELULAR: " . $celular);
            } else {
                error_log("⚠️ USUARIO NO ENCONTRADO POR CELULAR: " . $celular);
            }
            
            return $usuario;
            
        } catch (PDOException $e) {
            error_log("❌ ERROR BUSCAR USUARIO POR CELULAR: " . $e->getMessage());
            return false;
        }
    }
    
    // Diagnosticador: Actualizar usuario
    public function actualizar() {
        try {
            $query = "UPDATE " . $this->table_name . " 
                     SET nombre_user = :nombre_user, 
                         apellido = :apellido,
                         celular = :celular,
                         estado = :estado 
                     WHERE id_usuario = :id_usuario";
            
            $stmt = $this->conn->prepare($query);
            
            $stmt->bindParam(":nombre_user", $this->nombre_user);
            $stmt->bindParam(":apellido", $this->apellido);
            $stmt->bindParam(":celular", $this->celular);
            $stmt->bindParam(":estado", $this->estado);
            $stmt->bindParam(":id_usuario", $this->id_usuario);
            
            if ($stmt->execute()) {
                error_log("✅ USUARIO ACTUALIZADO: ID " . $this->id_usuario);
                return true;
            }
            
            error_log("❌ ERROR ACTUALIZAR USUARIO: ID " . $this->id_usuario);
            return false;
            
        } catch (PDOException $e) {
            error_log("❌ EXCEPCIÓN ACTUALIZAR USUARIO: " . $e->getMessage());
            return false;
        }
    }
    
    // Diagnosticador: Eliminar usuario
    public function eliminar() {
        try {
            $query = "DELETE FROM " . $this->table_name . " WHERE id_usuario = :id_usuario";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id_usuario", $this->id_usuario);
            
            if ($stmt->execute()) {
                error_log("✅ USUARIO ELIMINADO: ID " . $this->id_usuario);
                return true;
            }
            
            error_log("❌ ERROR ELIMINAR USUARIO: ID " . $this->id_usuario);
            return false;
            
        } catch (PDOException $e) {
            error_log("❌ EXCEPCIÓN ELIMINAR USUARIO: " . $e->getMessage());
            return false;
        }
    }
}
?>