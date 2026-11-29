<?php
declare(strict_types=1);
/**
 * 選抜予測メーカー（『病能探偵』非公式ファンメイド）の「みんなの予測」集計。
 *
 *   GET  api.php            集計結果を返す
 *   POST api.php  {t,g,o}   予測を1件登録する（同じ t なら上書き）
 *   POST api.php  {t,del:1} 自分の予測を取り消す
 *
 * 受け取るのは振り分けの内容だけ（名前・ひとことは受け取らない）。
 *   t: 端末ごとのランダムな文字列（16進32桁）。同じ人の二重集計を防ぐためだけに使う
 *   g: 12人ぶんの振り分け。l=生き残る d=脱落する w=狼 -=未定
 *   o: 12人ぶんの「気になる」。1 か 0
 * 12人の並び順はツール側の CAST と同じ（下の IDS）。順番を変えると集計が壊れるので変えない。
 */

const IDS = ['lyle','lena','eirys','fayse','raze','silas','cotari','hyper','elian','kizuna','alice','dada'];
const N = 12;
const MAX_ROWS = 300000;          // これ以上は新しい端末を受け付けない
const MAX_NEW_PER_IP_PER_DAY = 30; // 同じ接続元から1日に登録できる新しい端末の数
const ALLOWED_ORIGINS = [
    'https://subara3.github.io',
    'http://127.0.0.1:8765',
    'http://localhost:8765',
];

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, ALLOWED_ORIGINS, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
}
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Max-Age: 86400');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function fail(int $code, string $msg): void
{
    http_response_code($code);
    echo json_encode(['ok' => false, 'error' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}

function db(): PDO
{
    $dir = __DIR__ . '/data';
    if (!is_dir($dir)) {
        mkdir($dir, 0705, true);
    }
    // データのフォルダは外から直接読めないようにする
    $ht = $dir . '/.htaccess';
    if (!is_file($ht)) {
        file_put_contents($ht, "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nOrder deny,allow\nDeny from all\n</IfModule>\n");
    }
    $pdo = new PDO('sqlite:' . $dir . '/preds.sqlite');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('PRAGMA busy_timeout = 3000');
    $pdo->exec('PRAGMA journal_mode = WAL');
    $pdo->exec('CREATE TABLE IF NOT EXISTS preds (
        token TEXT PRIMARY KEY,
        g     TEXT NOT NULL,
        o     TEXT NOT NULL,
        ts    INTEGER NOT NULL,
        iph   TEXT NOT NULL
    )');
    $pdo->exec('CREATE INDEX IF NOT EXISTS preds_iph_ts ON preds (iph, ts)');
    $pdo->exec('CREATE TABLE IF NOT EXISTS meta (k TEXT PRIMARY KEY, v TEXT NOT NULL)');
    return $pdo;
}

function meta(PDO $pdo, string $k): ?string
{
    $st = $pdo->prepare('SELECT v FROM meta WHERE k = ?');
    $st->execute([$k]);
    $v = $st->fetchColumn();
    return $v === false ? null : (string)$v;
}

function setMeta(PDO $pdo, string $k, string $v): void
{
    $pdo->prepare('INSERT INTO meta (k, v) VALUES (?, ?) ON CONFLICT(k) DO UPDATE SET v = excluded.v')->execute([$k, $v]);
}

/** 接続元を、元に戻せない短い文字列に変える（IPアドレスそのものは保存しない） */
function ipHash(PDO $pdo): string
{
    $salt = meta($pdo, 'salt');
    if ($salt === null) {
        $salt = bin2hex(random_bytes(16));
        setMeta($pdo, 'salt', $salt);
    }
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    return substr(hash('sha256', $salt . '|' . $ip), 0, 16);
}

function computeStats(PDO $pdo): array
{
    $z = array_fill(0, N, 0);
    $s = ['v' => 1, 'ids' => IDS, 'n' => 0, 'l' => $z, 'd' => $z, 'w' => $z, 'o' => $z, 'at' => time()];
    foreach ($pdo->query('SELECT g, o FROM preds') as $row) {
        $s['n']++;
        for ($i = 0; $i < N; $i++) {
            $c = $row['g'][$i];
            if ($c === 'l' || $c === 'd' || $c === 'w') {
                $s[$c][$i]++;
            }
            if ($row['o'][$i] === '1') {
                $s['o'][$i]++;
            }
        }
    }
    return $s;
}

function refreshStats(PDO $pdo): array
{
    $s = computeStats($pdo);
    setMeta($pdo, 'stats', json_encode($s));
    return $s;
}

function cachedStats(PDO $pdo): array
{
    $j = meta($pdo, 'stats');
    $s = $j ? json_decode($j, true) : null;
    if (!is_array($s) || ($s['v'] ?? 0) !== 1) {
        $s = refreshStats($pdo);
    }
    return $s;
}

try {
    $pdo = db();

    if ($method === 'GET') {
        header('Cache-Control: public, max-age=30');
        echo json_encode(['ok' => true, 'stats' => cachedStats($pdo)]);
        exit;
    }

    if ($method !== 'POST') {
        fail(405, 'method');
    }

    $raw = file_get_contents('php://input', false, null, 0, 2048);
    $in = json_decode($raw ?: '', true);
    if (!is_array($in)) {
        fail(400, 'json');
    }
    $token = (string)($in['t'] ?? '');
    if (!preg_match('/^[0-9a-f]{32}$/', $token)) {
        fail(400, 'token');
    }

    if (!empty($in['del'])) {
        $pdo->prepare('DELETE FROM preds WHERE token = ?')->execute([$token]);
        echo json_encode(['ok' => true, 'stats' => refreshStats($pdo)]);
        exit;
    }

    $g = (string)($in['g'] ?? '');
    $o = (string)($in['o'] ?? '');
    if (!preg_match('/^[ldw-]{12}$/', $g) || !preg_match('/^[01]{12}$/', $o)) {
        fail(400, 'shape');
    }
    if (strlen(str_replace('-', '', $g)) < 3) {
        fail(400, 'few');
    }

    $iph = ipHash($pdo);
    $st = $pdo->prepare('SELECT 1 FROM preds WHERE token = ?');
    $st->execute([$token]);
    $exists = (bool)$st->fetchColumn();
    if (!$exists) {
        if ((int)$pdo->query('SELECT COUNT(*) FROM preds')->fetchColumn() >= MAX_ROWS) {
            fail(503, 'full');
        }
        $st = $pdo->prepare('SELECT COUNT(*) FROM preds WHERE iph = ? AND ts > ?');
        $st->execute([$iph, time() - 86400]);
        if ((int)$st->fetchColumn() >= MAX_NEW_PER_IP_PER_DAY) {
            fail(429, 'slow');
        }
    }

    $pdo->prepare('INSERT INTO preds (token, g, o, ts, iph) VALUES (?, ?, ?, ?, ?)
        ON CONFLICT(token) DO UPDATE SET g = excluded.g, o = excluded.o, ts = excluded.ts, iph = excluded.iph')
        ->execute([$token, $g, $o, time(), $iph]);

    echo json_encode(['ok' => true, 'stats' => refreshStats($pdo)]);
} catch (Throwable $e) {
    error_log('[byonou api] ' . $e->getMessage());
    fail(500, 'server');
}
