<?php
class Course {
    public static function all($status = 'published') {
        return self::search(['status' => $status]);
    }

    public static function search(array $params = []) {
        $q = $params['q'] ?? null;
        $category = $params['category'] ?? null;
        $limit = isset($params['limit']) ? (int)$params['limit'] : 100;
        $status = $params['status'] ?? 'published';

        if (!empty($GLOBALS['pdo'])) {
            try {
                $sql = 'SELECT c.id,c.title,c.description,c.youtube_link,c.date_added,c.status,cat.name as category FROM courses c LEFT JOIN categories cat ON c.category_id = cat.id';
                $where = [];
                $bind = [];
                
                if ($status && $status !== 'all') {
                    $where[] = 'c.status = :status';
                    $bind[':status'] = $status;
                }

                if ($q) {
                    $where[] = '(c.title LIKE :q OR c.description LIKE :q)';
                    $bind[':q'] = '%'.$q.'%';
                }
                if ($category) {
                    $where[] = 'c.category_id = :cat';
                    $bind[':cat'] = (int)$category;
                }
                if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
                $sql .= ' ORDER BY c.date_added DESC LIMIT :lim';
                $stmt = $GLOBALS['pdo']->prepare($sql);
                foreach ($bind as $k=>$v) $stmt->bindValue($k, $v);
                $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
                $stmt->execute();
                return $stmt->fetchAll();
            } catch (Exception $e) {
            }
        }
        return [];
    }
}
