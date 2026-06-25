<?php
class Category {
    public static function all($type = null) {
        if (!empty($GLOBALS['pdo'])) {
            try {
                if ($type) {
                    $stmt = $GLOBALS['pdo']->prepare('SELECT id,name FROM categories WHERE type = :t ORDER BY name');
                    $stmt->execute([':t'=>$type]);
                    return $stmt->fetchAll();
                }
                $stmt = $GLOBALS['pdo']->query('SELECT id,name,type FROM categories ORDER BY type,name');
                return $stmt->fetchAll();
            } catch (Exception $e) {}
        }
        return [];
    }

    /**
     * Fetches only categories that have at least one published post associated with them.
     */
    public static function getCategoriesWithPosts() {
        if (!empty($GLOBALS['pdo'])) {
            try {
                $sql = "SELECT DISTINCT c.id, c.name FROM categories c 
                        INNER JOIN posts p ON c.id = p.category_id 
                        WHERE p.status = 'published' ORDER BY c.name ASC";
                return $GLOBALS['pdo']->query($sql)->fetchAll();
            } catch (Exception $e) {}
        }
        return [];
    }
}
