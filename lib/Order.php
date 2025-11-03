<?php

class OrderService {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function createOrder($userId, $items) {
        $this->conn->beginTransaction();
        try {
            $total = 0;
            foreach ($items as $it) {
                $total += $it['unit_price'] * $it['quantity'];
            }

            $stmt = $this->conn->prepare("INSERT INTO orders (user_id, total_amount) VALUES (:uid, :total)");
            $stmt->execute([':uid' => $userId, ':total' => $total]);
            $orderId = (int)$this->conn->lastInsertId();

            $line = $this->conn->prepare(
                "INSERT INTO order_items (order_id, menu_item_id, item_name, unit_price, quantity, line_total)
                 VALUES (:oid, :mid, :name, :price, :qty, :line_total)"
            );
            foreach ($items as $it) {
                $line->execute([
                    ':oid' => $orderId,
                    ':mid' => $it['menu_item_id'],
                    ':name' => $it['item_name'],
                    ':price' => $it['unit_price'],
                    ':qty' => $it['quantity'],
                    ':line_total' => $it['unit_price'] * $it['quantity']
                ]);
            }

            $this->conn->commit();
            return [$orderId, $total];
        } catch (Exception $e) {
            $this->conn->rollBack();
            throw $e;
        }
    }


	public function listOrders(?string $dateStart, ?string $dateEnd): array {
		$query = "SELECT id, user_id, total_amount, created_at FROM orders";
		$conditions = [];
		$params = [];
		if (!empty($dateStart)) {
			$conditions[] = "DATE(created_at) >= :ds";
			$params[':ds'] = $dateStart;
		}
		if (!empty($dateEnd)) {
			$conditions[] = "DATE(created_at) <= :de";
			$params[':de'] = $dateEnd;
		}
		if (!empty($conditions)) {
			$query .= ' WHERE ' . implode(' AND ', $conditions);
		}
		$query .= ' ORDER BY created_at DESC, id DESC';
		$stmt = $this->conn->prepare($query);
		$stmt->execute($params);
		return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
	}
}


