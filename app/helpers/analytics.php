<?php
// Simple analytics helper — records visits to DB when available, otherwise to a log file.
function record_visit(string $path): void {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $ref = $_SERVER['HTTP_REFERER'] ?? '';

    if (!empty($GLOBALS['pdo'])) {
        try {
            $stmt = $GLOBALS['pdo']->prepare('INSERT INTO visitors (path, ip, user_agent, referer) VALUES (:p,:ip,:ua,:ref)');
            $stmt->execute([':p' => $path, ':ip' => $ip, ':ua' => $ua, ':ref' => $ref]);
            return;
        } catch (Exception $e) {
            // fallthrough to file logging
        }
    }

    // Fallback file logging
    $storage = __DIR__ . '/../../storage';
    if (!is_dir($storage)) {@mkdir($storage, 0755, true);} 
    $line = sprintf("%s\t%s\t%s\t%s\t%s\n", date('c'), $path, $ip, str_replace("\n", ' ', $ua), $ref);
    file_put_contents($storage . '/visitors.log', $line, FILE_APPEND | LOCK_EX);
}

function get_visit_summary(int $days = 7): array {
    $summary = ['total' => 0, 'by_day' => []];
    if (!empty($GLOBALS['pdo'])) {
        try {
            $stmt = $GLOBALS['pdo']->prepare('SELECT COUNT(*) as c FROM visitors WHERE created_at >= DATE_SUB(NOW(), INTERVAL :d DAY)');
            $stmt->execute([':d' => $days]);
            $summary['total'] = (int)$stmt->fetchColumn();

            $stmt = $GLOBALS['pdo']->prepare("SELECT DATE(created_at) as d, COUNT(*) as c FROM visitors WHERE created_at >= DATE_SUB(NOW(), INTERVAL :d DAY) GROUP BY DATE(created_at) ORDER BY DATE(created_at) DESC");
            $stmt->execute([':d' => $days]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $summary['by_day'][$r['d']] = (int)$r['c'];
            }
            return $summary;
        } catch (Exception $e) {
            // fallback
        }
    }

    // File fallback: rough parsing
    $storage = __DIR__ . '/../../storage/visitors.log';
    if (!file_exists($storage)) return $summary;
    $lines = array_reverse(array_slice(file($storage, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES), -500));
    $cut = strtotime("-{$days} days");
    foreach ($lines as $ln) {
        [$time, $path] = explode("\t", $ln, 3);
        $t = strtotime($time);
        if ($t >= $cut) {
            $d = date('Y-m-d', $t);
            $summary['total']++;
            $summary['by_day'][$d] = ($summary['by_day'][$d] ?? 0) + 1;
        }
    }
    return $summary;
}
