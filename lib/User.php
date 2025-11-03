<?php

class User {
    private $conn;
    private $table_name = "users";

    public $id;
    public $username;
    public $firstname;
    public $lastname;
    public $is_admin;
    public $password;
    public $suspended;
    public $date_added;

    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Create a new user
     * @return bool
     */
    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                  SET username=:username, firstname=:firstname, lastname=:lastname, 
                      is_admin=:is_admin, suspended=:suspended, password=:password";

        $stmt = $this->conn->prepare($query);

        $hashed_password = password_hash($this->password, PASSWORD_DEFAULT);

        $stmt->bindParam(":username", $this->username);
        $stmt->bindParam(":firstname", $this->firstname);
        $stmt->bindParam(":lastname", $this->lastname);
        $stmt->bindParam(":is_admin", $this->is_admin);
        $suspended = (int)($this->suspended ?? 0);
        $stmt->bindParam(":suspended", $suspended);
        $stmt->bindParam(":password", $hashed_password);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    /**
     * Get all users with optional search
     * @param string $search_query Optional search term
     * @return array
     */
    public function readAll($search_query = '') {
        $query = "SELECT id, username, firstname, lastname, is_admin, suspended, date_added 
                  FROM " . $this->table_name;
        
        if (!empty($search_query)) {
            $query .= " WHERE username LIKE :search 
                       OR firstname LIKE :search 
                       OR lastname LIKE :search 
                       OR (is_admin = 1 AND 'Super Admin' LIKE :search)
                       OR (is_admin = 0 AND 'Admin' LIKE :search)";
        }
        
        $query .= " ORDER BY date_added DESC";

        $stmt = $this->conn->prepare($query);
        
        if (!empty($search_query)) {
            $search_param = "%{$search_query}%";
            $stmt->bindParam(":search", $search_param);
        }
        
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Get user by ID
     * @param int $id
     * @return array|null
     */
    public function readOne($id) {
        $query = "SELECT id, username, firstname, lastname, is_admin, suspended, date_added 
                  FROM " . $this->table_name . " 
                  WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        $stmt->execute();

        return $stmt->fetch();
    }

    /**
     * Get user by username
     * @param string $username
     * @return array|null
     */
    public function readByUsername($username) {
        $query = "SELECT id, username, firstname, lastname, is_admin, suspended, password, date_added 
                  FROM " . $this->table_name . " 
                  WHERE username = :username";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":username", $username);
        $stmt->execute();

        return $stmt->fetch();
    }

    /**
     * Update user
     * @return bool
     */
    public function update() {
        $query = "UPDATE " . $this->table_name . " 
                  SET username=:username, firstname=:firstname, lastname=:lastname, 
                      is_admin=:is_admin, suspended=:suspended";

        if(!empty($this->password)) {
            $query .= ", password=:password";
        }

        $query .= " WHERE id=:id";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":username", $this->username);
        $stmt->bindParam(":firstname", $this->firstname);
        $stmt->bindParam(":lastname", $this->lastname);
        $stmt->bindParam(":is_admin", $this->is_admin);
        $suspended = (int)($this->suspended ?? 0);
        $stmt->bindParam(":suspended", $suspended);
        $stmt->bindParam(":id", $this->id);

        if(!empty($this->password)) {
            $hashed_password = password_hash($this->password, PASSWORD_DEFAULT);
            $stmt->bindParam(":password", $hashed_password);
        }

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    /**
     * Delete user
     * @return bool
     */
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    /**
     * Verify user login
     * @param string $username
     * @param string $password
     * @return array|null
     */
    public function verifyLogin($username, $password) {
        $user = $this->readByUsername($username);
        
        if($user && !$user['suspended'] && password_verify($password, $user['password'])) {
            unset($user['password']);
            return $user;
        }
        return null;
    }

    public function setSuspended($id, $suspended) {
        $query = "UPDATE " . $this->table_name . " SET suspended=:suspended WHERE id=:id";
        $stmt = $this->conn->prepare($query);
        $s = (int)$suspended;
        $stmt->bindParam(":suspended", $s);
        $stmt->bindParam(":id", $id);
        return $stmt->execute();
    }

    /**
     * Check if username exists
     * @param string $username
     * @param int $exclude_id
     * @return bool
     */
    public function usernameExists($username, $exclude_id = null) {
        $query = "SELECT id FROM " . $this->table_name . " WHERE username = :username";
        
        if($exclude_id) {
            $query .= " AND id != :exclude_id";
        }

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":username", $username);
        
        if($exclude_id) {
            $stmt->bindParam(":exclude_id", $exclude_id);
        }
        
        $stmt->execute();
        
        return $stmt->rowCount() > 0;
    }
}
?>
