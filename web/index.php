<?php
declare(strict_types=1);
// Six read-only reports. SQL lives in reports.php; no result rows are hardcoded.
ini_set('display_errors', '0');
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; base-uri 'none'; frame-ancestors 'none'; form-action 'none'");
$reports = require __DIR__ . '/reports.php';
$results = [];
$connectionError = false;
$localTest = getenv('APP_ENV') === 'local-test';
$generated = gmdate('Y-m-d H:i:s') . ' UTC';

function h($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function connect_database(): mysqli {
    if (!extension_loaded('mysqli')) {
        throw new RuntimeException('The mysqli extension is required.');
    }
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    // Shared hosting: copy config.example.php to config.php and fill it in.
    // Environment variables override config.php. Never commit real credentials.
    $config = is_file(__DIR__ . '/config.php') ? require __DIR__ . '/config.php' : [];
    $settings = [];
    foreach (['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASSWORD', 'DB_PORT'] as $key) {
        $env = getenv($key);
        $settings[$key] = $env !== false ? $env : ($config[$key] ?? null);
    }
    if (!$settings['DB_NAME'] || !$settings['DB_USER']) {
        throw new RuntimeException('Set the database name and username.');
    }
    $db = mysqli_init();
    $db->options(MYSQLI_OPT_CONNECT_TIMEOUT, 5);
    $db->real_connect($settings['DB_HOST'] ?: 'localhost', $settings['DB_USER'],
        $settings['DB_PASSWORD'] ?? '', $settings['DB_NAME'], (int)($settings['DB_PORT'] ?: 3306));
    $db->set_charset('utf8mb4');
    $db->query('SET SESSION group_concat_max_len = 65535');
    return $db;
}

function display_value(string $field, $value): string {
    if ($value === null) {
        return 'Not recorded';
    }
    if ($field === 'duration_seconds') {
        return sprintf('%d:%02d', intdiv((int)$value, 60), (int)$value % 60);
    }
    if (is_numeric($value) && !in_array($field, ['song_id', 'most_recent_streaming_year'], true)) {
        $decimals = str_contains($field, 'average_') && $field !== 'average_duration' ? 2 : 0;
        return number_format((float)$value, $decimals);
    }
    return (string)$value;
}

function field_label(string $field): string {
    return match ($field) {
        'duration_seconds' => 'Duration (m:ss)',
        'average_duration' => 'Average Duration (h:mm:ss)',
        'most_recent_streaming_year' => 'Latest Recorded Year',
        default => ucwords(str_replace('_', ' ', $field)),
    };
}

try {
    $db = connect_database();
    $db->query('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
    $db->begin_transaction(MYSQLI_TRANS_START_READ_ONLY | MYSQLI_TRANS_START_WITH_CONSISTENT_SNAPSHOT);
    foreach ($reports as $i => $report) {
        try {
            $result = $db->query($report['sql']);
            $results[$i] = ['fields' => $result->fetch_fields(), 'rows' => $result->fetch_all(MYSQLI_ASSOC)];
            $result->free();
        } catch (Throwable $e) {
            error_log('Music Trends report ' . ($i + 1) . ': ' . $e->getMessage());
            $results[$i] = ['error' => true];
            http_response_code(500);
        }
    }
    $db->commit();
    $db->close();
} catch (Throwable $e) {
    error_log('Music Trends connection: ' . $e->getMessage());
    $connectionError = true;
    http_response_code(503);
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Music Trends Database | Michael Yan</title>
<style>
*{box-sizing:border-box}html{scroll-behavior:smooth}body{margin:0;background:#f3f4f5;color:#191919;font:15px/1.5 Arial,sans-serif}
header{background:white;border-bottom:2px solid #191919;padding:32px max(24px,5vw)}
h1{font-size:30px;margin:4px 0 8px;letter-spacing:-1px}.eyebrow{font-size:12px;letter-spacing:2px;text-transform:uppercase}
.subtitle,.meta{color:#555;margin:6px 0}.meta{font-size:12px}nav{display:flex;gap:9px;flex-wrap:wrap;margin-top:18px}
a{color:inherit}nav a{border:1px solid #bbb;border-radius:4px;padding:6px 12px;text-decoration:none;font-size:13px}
main{max-width:1500px;margin:auto;padding:20px 24px 40px}section{background:white;padding:24px;margin:24px 0;border:1px solid #ccc;scroll-margin-top:15px}
h2{font-size:21px;margin:0 0 7px}.note{font-size:13px;color:#444;max-width:1050px}.count{font-size:12px;color:#555;margin:12px 0}
.table-wrap{overflow-x:auto}table{border-collapse:collapse;width:100%;font-size:12px}
th,td{border-bottom:1px solid #ccc;text-align:left;padding:9px 10px;vertical-align:top;overflow-wrap:anywhere}
th{background:#eee;border-top:1px solid #aaa;font-size:11px;text-transform:uppercase;letter-spacing:.3px}
tbody tr:nth-child(even){background:#fafafa}.numeric{text-align:right;font-variant-numeric:tabular-nums;white-space: nowrap}
.notice,.error{border:1px solid #555;padding:12px;margin-top:16px;font-size:13px}.error{border-width:2px}
footer{font-size:12px;color:#555;margin:20px 0}.back{font-size:12px;margin-top:14px;display:inline-block}
@media screen and (max-width:700px){table{min-width:850px}.table-wrap{padding-bottom:8px}}
@media print{@page{size:A4 landscape;margin:12mm}body{background:white;font-size:10px}header{padding:0 0 12px}h1{font-size:24px}nav,.back{display:none}main{padding:0}section{border:0;padding:0;margin:18px 0;break-before:page}section:first-child{break-before:auto}h2{font-size:17px}.table-wrap{overflow:visible}table{font-size:9px}th{font-size:8px}th,td{padding:5px}thead{display:table-header-group}tr{break-inside:avoid}h2,.note,.count{break-after:avoid }}
</style>
</head>
<body>
<header id="top">
<div class="eyebrow">CSCI 3287 / Final project / Michael Yan</div>
<h1>Music Trends Database</h1>
<p class="subtitle">Musical characteristics and commercial performance - six analytical reports</p>
<p class="meta">Fictional dataset · Reporting years 2024-2026 · Generated <?= h($generated) ?></p>
<?php if ($localTest): ?><p class="notice">Local execution test - PHP connected to MySQL. Course-server deployment and its final browser capture are still required.</p><?php endif; ?>
<nav aria-label="Reports"><?php foreach ($reports as $i => $report): ?><a href="#report-<?= $i + 1 ?>">Report <?= $i + 1 ?></a><?php endforeach; ?></nav>
</header>
<main>
<?php if ($connectionError): ?>
<div class="error" role="alert">Database connection unavailable. Configure config.php (or DB_* environment variables), import schema.sql and seed.sql, and reload. Details are in the server error log.</div>
<?php else: ?>
<?php foreach ($reports as $i => $report): $data = $results[$i]; ?>
<section id="report-<?= $i + 1 ?>" aria-labelledby="heading-<?= $i + 1 ?>">
<h2 id="heading-<?= $i + 1 ?>"><?= $i + 1 ?>. <?= h($report['title']) ?></h2>
<p class="note"><?= h($report['note']) ?></p>
<?php if (isset($data['error'])): ?>
<div class="error" role="alert">This report could not run. Verify MySQL 8.0.31 or newer, imported views, and database permissions. See the server error log.</div>
<?php else: ?>
<p class="count"><?= count($data['rows']) ?> result rows · All rows displayed</p>
<div class="table-wrap"><table><thead><tr>
<?php foreach ($data['fields'] as $field): ?>
<th scope="col"><?= h(field_label($field->name)) ?></th>
<?php endforeach; ?>
</tr></thead><tbody>
<?php foreach ($data['rows'] as $row): ?><tr>
<?php foreach ($row as $field => $value): ?>
<td class="<?= is_numeric($value) ? 'numeric' : '' ?>"><?= h(display_value($field, $value)) ?></td>
<?php endforeach; ?></tr><?php endforeach; ?>
<?php if (!$data['rows']): ?><tr><td colspan="<?= count($data['fields']) ?>">No matching records.</td></tr><?php endif; ?>
</tbody></table></div>
<?php endif; ?>
<a class="back" href="#top">Back to reports</a>
</section>
<?php endforeach; ?>
<?php endif; ?>
<footer>Reports are calculated by SQL at request time. Streaming and sales totals are derived from annual records. Use your browser's Print command to save the complete report.</footer>
</main>
</body></html>
