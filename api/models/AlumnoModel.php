    <?php
    require_once __DIR__ . '/../config/database.php';

    class AlumnoModel
    {
        private PDO $db;

        public function __construct() { $this->db = Database::conectar(); }

        public function listar(): array
        {
            $stmt = $this->db->prepare("SELECT id, dni, nombre, apellido, correo FROM alumnos ORDER BY id DESC");
            $stmt->execute();
            return $stmt->fetchAll();
        }

        public function buscar(int $id): ?array
        {
            $stmt = $this->db->prepare("SELECT id, dni, nombre, apellido, correo FROM alumnos WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $r = $stmt->fetch();
            return $r ?: null;
        }

        public function crear(array $d): int
        {
            $stmt = $this->db->prepare("INSERT INTO alumnos (dni, nombre, apellido, correo) VALUES (:dni, :nombre, :apellido, :correo)");
            $stmt->execute([':dni'=>$d['dni'], ':nombre'=>$d['nombre'], ':apellido'=>$d['apellido'], ':correo'=>$d['correo']]);
            return (int)$this->db->lastInsertId();
        }

        public function actualizar(int $id, array $d): bool
        {
            $stmt = $this->db->prepare("UPDATE alumnos SET dni=:dni, nombre=:nombre, apellido=:apellido, correo=:correo WHERE id=:id");
            return $stmt->execute([':dni'=>$d['dni'], ':nombre'=>$d['nombre'], ':apellido'=>$d['apellido'], ':correo'=>$d['correo'], ':id'=>$id]);
        }

        public function eliminar(int $id): bool
        {
            $stmt = $this->db->prepare("DELETE FROM alumnos WHERE id = :id");
            return $stmt->execute([':id' => $id]);
        }
    }