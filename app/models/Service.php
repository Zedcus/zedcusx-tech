<?php
class Service {
    public static function all() {
        if (!empty($GLOBALS['pdo'])) {
            try {
                $stmt = $GLOBALS['pdo']->query('SELECT id,name,description,price,icon_class,subservices,created_at FROM services ORDER BY id ASC');
                return $stmt->fetchAll();
            } catch (Exception $e) {
            }
        }
        return [];
    }
}
