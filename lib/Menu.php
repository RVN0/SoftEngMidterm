<?php

class Menu {
    private $conn;
    private $table = 'menu_items';

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create($name, $price, $imagePath = null, $addedBy) {
        $sql = "INSERT INTO {$this->table} (name, price, image_path, added_by) VALUES (:name, :price, :image_path, :added_by)";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':name' => $name,
            ':price' => $price,
            ':image_path' => $imagePath,
            ':added_by' => $addedBy
        ]);
    }

    public function allActive() {
        $sql = "SELECT id, name, price, image_path, added_by, date_added FROM {$this->table} WHERE is_active = 1 ORDER BY name ASC";
        $stmt = $this->conn->query($sql);
        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    }

    public function delete($id) {
        $sql = "DELETE FROM {$this->table} WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }
}


