<?php
class Post {
    /**
     * Fetches all posts, optionally filtered by status and limited.
     * Joins with admins table to get author username.
     */
    public static function all(array $params = []) {
        $status = $params['status'] ?? 'published';
        $limit = isset($params['limit']) ? (int)$params['limit'] : null;
        $offset = isset($params['offset']) ? (int)$params['offset'] : 0;
        $category = $params['category'] ?? null;
        $q = $params['q'] ?? null;
        $month = $params['month'] ?? null;
        $year = $params['year'] ?? null;

        if (!empty($GLOBALS['pdo'])) {
            try {
                $sql = 'SELECT p.*, a.username, cat.name as category_name,
                        (SELECT COUNT(*) FROM comments WHERE post_id = p.id AND status = "approved") as comment_count 
                        FROM posts p 
                        LEFT JOIN admins a ON p.created_by_admin_id = a.id 
                        LEFT JOIN categories cat ON p.category_id = cat.id';
                $bind = [];
                $where = [];

                if ($status && $status !== 'all') {
                    $where[] = 'p.status = :status';
                    $bind[':status'] = $status;
                }
                if ($category) {
                    $where[] = 'p.category_id = :cat';
                    $bind[':cat'] = (int)$category;
                }
                if ($q) {
                    $where[] = '(p.title LIKE :q OR p.content LIKE :q)';
                    $bind[':q'] = "%$q%";
                }
                if ($month && $year) {
                    $where[] = 'MONTH(p.created_at) = :month AND YEAR(p.created_at) = :year';
                    $bind[':month'] = (int)$month;
                    $bind[':year'] = (int)$year;
                }

                if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);

                $sql .= ' ORDER BY p.created_at DESC';

                if ($limit) {
                    $sql .= " LIMIT $limit OFFSET $offset";
                }

                $stmt = $GLOBALS['pdo']->prepare($sql);
                $stmt->execute($bind);
                return $stmt->fetchAll();
            } catch (Exception $e) {
                error_log("Post::all error: " . $e->getMessage());
            }
        }
        return [];
    }

    public static function count($params = []) {
        $status = $params['status'] ?? 'published';
        $category = $params['category'] ?? null;
        $q = $params['q'] ?? null;
        $month = $params['month'] ?? null;
        $year = $params['year'] ?? null;

        if (!empty($GLOBALS['pdo'])) {
            $sql = 'SELECT COUNT(*) FROM posts p';
            $where = [];
            $bind = [];
            if ($status && $status !== 'all') { $where[] = 'p.status = :status'; $bind[':status'] = $status; }
            if ($category) { $where[] = 'p.category_id = :cat'; $bind[':cat'] = (int)$category; }
            if ($q) { $where[] = '(p.title LIKE :q OR p.content LIKE :q)'; $bind[':q'] = "%$q%"; }
            if ($month && $year) { $where[] = 'MONTH(p.created_at) = :month AND YEAR(p.created_at) = :year'; $bind[':month'] = (int)$month; $bind[':year'] = (int)$year; }
            
            if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
            $stmt = $GLOBALS['pdo']->prepare($sql);
            $stmt->execute($bind);
            return (int)$stmt->fetchColumn();
        }
        return 0;
    }

    public static function getArchives() {
        if (!empty($GLOBALS['pdo'])) {
            return $GLOBALS['pdo']->query("SELECT DISTINCT MONTH(created_at) as month, YEAR(created_at) as year, DATE_FORMAT(created_at, '%M %Y') as label 
                                          FROM posts WHERE status = 'published' ORDER BY created_at DESC")->fetchAll();
        }
        return [];
    }

    /**
     * Finds a single post by its ID.
     */
    public static function find(int $id) {
        if (!empty($GLOBALS['pdo'])) {
            try {
                $stmt = $GLOBALS['pdo']->prepare('SELECT p.*, a.username, cat.name as category_name,
                        (SELECT COUNT(*) FROM comments WHERE post_id = p.id AND status = "approved") as comment_count 
                        FROM posts p 
                        LEFT JOIN admins a ON p.created_by_admin_id = a.id 
                        LEFT JOIN categories cat ON p.category_id = cat.id 
                        WHERE p.id = :id');
                $stmt->execute([':id' => (int)$id]);
                return $stmt->fetch();
            } catch (Exception $e) {
                error_log("Post::find error: " . $e->getMessage());
            }
        }
        return null;
    }

    public static function incrementLikes(int $id) {
        if (!empty($GLOBALS['pdo'])) {
            $stmt = $GLOBALS['pdo']->prepare("UPDATE posts SET likes = likes + 1 WHERE id = ?");
            return $stmt->execute([$id]);
        }
        return false;
    }

    public static function addComment(array $data) {
        if (!empty($GLOBALS['pdo'])) {
            $stmt = $GLOBALS['pdo']->prepare("INSERT INTO comments (post_id, name, comment) VALUES (?, ?, ?)");
            return $stmt->execute([
                (int)$data['post_id'],
                $data['name'],
                $data['comment']
            ]);
        }
        return false;
    }

    public static function getApprovedComments(int $post_id, int $limit = 10, int $offset = 0) {
        if (!empty($GLOBALS['pdo'])) {
            try {
                $stmt = $GLOBALS['pdo']->prepare("SELECT * FROM comments WHERE post_id = :pid AND status = 'approved' ORDER BY created_at DESC LIMIT :limit OFFSET :offset");
                $stmt->bindValue(':pid', $post_id, PDO::PARAM_INT);
                $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
                $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
                $stmt->execute();
                return $stmt->fetchAll();
            } catch (Exception $e) {
                return [];
            }
        }
        return [];
    }
}