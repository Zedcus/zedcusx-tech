<?php
class Resource {
    public static function all($status = 'published') {
        return self::search(['status' => $status]);
    }

    public static function search(array $params = []) {
        $q = $params['q'] ?? null;
        $category = $params['category'] ?? null;
        $limit = isset($params['limit']) ? (int)$params['limit'] : 200;
        $status = $params['status'] ?? 'published';

        if (!empty($GLOBALS['pdo'])) {
            try {
                $sql = 'SELECT r.id,r.title,r.description,r.file_path,r.downloads,r.date_uploaded,r.status,cat.name as category FROM resources r LEFT JOIN categories cat ON r.category_id = cat.id';
                $where = [];
                $bind = [];

                if ($status && $status !== 'all') {
                    $where[] = 'r.status = :status';
                    $bind[':status'] = $status;
                }

                if ($q) {
                    $where[] = '(r.title LIKE :q OR r.description LIKE :q)';
                    $bind[':q'] = '%'.$q.'%';
                }
                if ($category) {
                    $where[] = 'r.category_id = :cat';
                    $bind[':cat'] = (int)$category;
                }
                if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
                $sql .= ' ORDER BY r.date_uploaded DESC LIMIT :lim';
                $stmt = $GLOBALS['pdo']->prepare($sql);
                foreach ($bind as $k=>$v) $stmt->bindValue($k, $v);
                $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
                $stmt->execute();
                return $stmt->fetchAll();
            } catch (Exception $e) {}
        }
        return [];
    }
}
