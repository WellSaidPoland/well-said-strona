<?php
/* Jednorazowy skrypt: usuwa głos Weroniki (STANAG 1, poniedziałek 18:00 + środa 18:00). Do skasowania po użyciu. */
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$f = dirname(__DIR__, 2) . '/wellsaid-grupy/zgloszenia.json';
if (!is_file($f)) { echo json_encode(['ok' => false, 'error' => 'brak pliku']); exit; }
$fh = fopen($f, 'c+'); flock($fh, LOCK_EX);
$entries = json_decode(stream_get_contents($fh) ?: '[]', true) ?: [];
$isMine = static fn(string $e): bool => $e === 'kontakt@well-said.pl' || str_starts_with($e, 'szerlagweronika@');
$target = static fn(array $p): bool => (($p[0] === 'Pn' && $p[2] === 'Śr') || ($p[0] === 'Śr' && $p[2] === 'Pn')) && (int)$p[1] === 18 && (int)$p[3] === 18;
$removed = 0; $out = [];
foreach ($entries as $en) {
    if ((int)$en['level'] === 1 && $isMine((string)$en['email'])) {
        $before = count($en['pairs']);
        $en['pairs'] = array_values(array_filter($en['pairs'], static fn($p) => !$target($p)));
        $removed += $before - count($en['pairs']);
        if (!$en['pairs']) continue;
    }
    $out[] = $en;
}
if ($removed > 0) {
    copy($f, $f . '.bak-' . date('Ymd-His'));
    ftruncate($fh, 0); rewind($fh);
    fwrite($fh, json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    fflush($fh);
}
flock($fh, LOCK_UN); fclose($fh);
echo json_encode(['ok' => true, 'usuniete_glosy' => $removed, 'zgloszen_przed' => count($entries), 'zgloszen_po' => count($out)]);
