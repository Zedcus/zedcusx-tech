<?php
// CSRF and simple rate limiter helpers
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    $t = htmlspecialchars(csrf_token(), ENT_QUOTES);
    return "<input type=\"hidden\" name=\"_csrf\" value=\"{$t}\">";
}

function validate_csrf(): bool {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['_csrf'] ?? '';
        return hash_equals($_SESSION['csrf_token'] ?? '', $token);
    }
    return true;
}

// very small file-based rate limiter
function rate_limit_check(string $key, int $limit = 5, int $seconds = 300): bool {
    $dir = __DIR__ . '/../../storage';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $file = $dir . '/ratelimit_' . md5($key) . '.json';
    $data = ['ts'=>time(), 'count'=>0, 'window'=>[]];
    if (file_exists($file)) {
        $data = json_decode(file_get_contents($file), true) ?: $data;
        // prune
        $now = time();
        $data['window'] = array_filter($data['window'], function($t) use ($now, $seconds){return ($t + $seconds) >= $now;});
        $data['count'] = count($data['window']);
    }
    if ($data['count'] >= $limit) return false;
    $data['window'][] = time();
    $data['count'] = count($data['window']);
    file_put_contents($file, json_encode($data));
    return true;
}

/**
 * Converts standard YouTube URLs to Embed URLs automatically.
 */
function format_youtube_url(string $url): string {
    if (empty($url)) return '';
    if (strpos($url, 'youtube.com/embed/') !== false) {
        if (strpos($url, 'rel=0') !== false) return $url;
        return $url . (strpos($url, '?') === false ? '?rel=0' : '&rel=0');
    }

    $pattern = '/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/ ]{11})/i';
    if (preg_match($pattern, $url, $matches)) {
        return "https://www.youtube.com/embed/" . $matches[1] . "?rel=0";
    }
    return $url;
}
