<?php
declare(strict_types=1);
/**
 * 選抜予測メーカー（『病能探偵』非公式ファンメイド）の「みんなの予測」集計。
 *
 *   GET  api.php            集計結果を返す
 *   POST api.php  {t,g,o}   予測を1件登録する（同じ t なら上書き）
 *   POST api.php  {t,del:1} 自分の予測を取り消す
 *   POST api.php  {hit:1,l,f,s,r} 開いた数を1つ数える（画面には出さない。下の「開いた数」を参照）
 *   GET  api.php?visits=合言葉  開いた数を日ごとに返す（合言葉は secret.php に書く。無ければ使えない）
 *
 * 受け取るのは振り分けの内容だけ（名前・ひとことは受け取らない）。
 *   t: 端末ごとのランダムな文字列（16進32桁）。同じ人の二重集計を防ぐためだけに使う
 *   g: 12人ぶんの振り分け。l=生き残る d=脱落する w=狼 -=未定
 *   o: 12人ぶんの「気になる」。1 か 0
 *   p: 「進行度」の欄（任意）。0=選ばない 1=プレイ前 2=体験版後 3=その他
 *   px: p=3 のときの自由記述（40字まで）
 *   p と px は画面の集計には使わず、合言葉つきの読み出しでだけ見る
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
    // 「いま」の欄は後から足した列。古いデータベースには足しておく（それまでの分は 0＝選ばない）
    $cols = array_column($pdo->query('PRAGMA table_info(preds)')->fetchAll(PDO::FETCH_ASSOC), 'name');
    if (!in_array('stage', $cols, true)) {
        $pdo->exec('ALTER TABLE preds ADD COLUMN stage INTEGER NOT NULL DEFAULT 0');
        $pdo->exec("ALTER TABLE preds ADD COLUMN stage_note TEXT NOT NULL DEFAULT ''");
    }
    $pdo->exec('CREATE TABLE IF NOT EXISTS meta (k TEXT PRIMARY KEY, v TEXT NOT NULL)');
    // 開いた数。日付・言語・入ってきた先ごとの件数だけを持つ（端末を見分ける情報は持たない）
    $pdo->exec('CREATE TABLE IF NOT EXISTS visits (
        day  TEXT NOT NULL,
        lang TEXT NOT NULL,
        ref  TEXT NOT NULL,
        hits INTEGER NOT NULL DEFAULT 0,
        news INTEGER NOT NULL DEFAULT 0,
        shares INTEGER NOT NULL DEFAULT 0,
        PRIMARY KEY (day, lang, ref)
    )');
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

function computeStats(PDO $pdo, string $where = ''): array
{
    $z = array_fill(0, N, 0);
    $s = ['v' => 1, 'ids' => IDS, 'n' => 0, 'l' => $z, 'd' => $z, 'w' => $z, 'o' => $z, 'at' => time()];
    foreach ($pdo->query('SELECT g, o FROM preds' . $where) as $row) {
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

/** 開いた数の読み出し用の合言葉。secret.php（リポジトリには入れない）に return '...'; と書く */
function visitsKey(): string
{
    $f = __DIR__ . '/secret.php';
    if (!is_file($f)) {
        return '';
    }
    $k = include $f;
    return is_string($k) && strlen($k) >= 16 ? $k : '';
}

try {
    $pdo = db();

    if ($method === 'GET' && isset($_GET['visits'])) {
        $key = visitsKey();
        if ($key === '' || !hash_equals($key, (string)$_GET['visits'])) {
            fail(404, 'none');
        }
        header('Cache-Control: no-store');
        $rows = $pdo->query('SELECT day, lang, ref, hits, news, shares FROM visits ORDER BY day, lang, ref')->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode([
            'ok' => true,
            'visits' => $rows,
            'stages' => [
                computeStats($pdo, ' WHERE stage = 0'),
                computeStats($pdo, ' WHERE stage = 1'),
                computeStats($pdo, ' WHERE stage = 2'),
                computeStats($pdo, ' WHERE stage = 3'),
            ],
            'notes' => $pdo->query("SELECT stage_note FROM preds WHERE stage = 3 AND stage_note <> '' ORDER BY ts")->fetchAll(PDO::FETCH_COLUMN),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'GET') {
        header('Cache-Control: public, max-age=30');
        echo json_encode(['ok' => true, 'stats' => cachedStats($pdo)]);
        exit;
    }

    if ($method !== 'POST') {
        fail(405, 'method');
    }

    $raw = file_get_contents('php://input', false, null, 0, 4096);
    $in = json_decode($raw ?: '', true);
    if (!is_array($in)) {
        fail(400, 'json');
    }
    // 開いた数を1つ数える。端末ごとに1日1回だけ送られてくる（ツール側で間引く）
    if (!empty($in['hit'])) {
        $lang = (string)($in['l'] ?? '');
        if (!in_array($lang, ['ja', 'zhs', 'zht', 'en', 'ko'], true)) {
            $lang = '?';
        }
        $ref = strtolower((string)($in['r'] ?? ''));
        if (!preg_match('/^[a-z0-9.-]{1,60}$/', $ref)) {
            $ref = '';
        }
        $pdo->prepare('INSERT INTO visits (day, lang, ref, hits, news, shares) VALUES (?, ?, ?, 1, ?, ?)
            ON CONFLICT(day, lang, ref) DO UPDATE SET hits = hits + 1, news = news + excluded.news, shares = shares + excluded.shares')
            ->execute([gmdate('Y-m-d', time() + 9 * 3600), $lang, $ref, empty($in['f']) ? 0 : 1, empty($in['s']) ? 0 : 1]);
        http_response_code(204);
        exit;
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

    $stage = (int)($in['p'] ?? 0);
    if ($stage < 0 || $stage > 3) {
        $stage = 0;
    }
    $note = '';
    if ($stage === 3) {
        $note = trim(preg_replace('/[\x00-\x1f\x7f]+/u', ' ', (string)($in['px'] ?? '')) ?? '');
        $note = mb_substr($note, 0, 40, 'UTF-8');
    }
    $pdo->prepare('INSERT INTO preds (token, g, o, ts, iph, stage, stage_note) VALUES (?, ?, ?, ?, ?, ?, ?)
        ON CONFLICT(token) DO UPDATE SET g = excluded.g, o = excluded.o, ts = excluded.ts, iph = excluded.iph,
            stage = excluded.stage, stage_note = excluded.stage_note')
        ->execute([$token, $g, $o, time(), $iph, $stage, $note]);

    echo json_encode(['ok' => true, 'stats' => refreshStats($pdo)]);
} catch (Throwable $e) {
    error_log('[byonou api] ' . $e->getMessage());
    fail(500, 'server');
}
