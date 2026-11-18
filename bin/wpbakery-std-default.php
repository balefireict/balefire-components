<?php
/**
 * WPBakery 9.2 deprecates a param's 'std' key in favor of settings['default'].
 * A param that carries both is not reported, and older WPBakery still reads
 * 'std'. This adds 'settings' => ['default' => <same value>] after every
 * 'std' => <value> in the given PHP files. Idempotent: arrays that already
 * have a 'settings' key are skipped and listed.
 *
 * Usage: php bin/wpbakery-std-default.php [--dry] file.php ...
 */
$dry = false; $files = [];
foreach (array_slice($argv, 1) as $a) { if ($a === '--dry') $dry = true; else $files[] = $a; }
$total = 0; $skipped = [];
foreach ($files as $file) {
    $src = file_get_contents($file);
    $t = token_get_all($src);
    $n = count($t);
    $txt = static fn ($tok) => is_array($tok) ? $tok[1] : $tok;
    $open = ['[' => 1, '(' => 1, '{' => 1]; $close = [']' => 1, ')' => 1, '}' => 1];
    $inserts = []; // token index => text to insert after it
    for ($i = 0; $i < $n; $i++) {
        if (!is_array($t[$i]) || $t[$i][0] !== T_CONSTANT_ENCAPSED_STRING || !in_array($t[$i][1], ["'std'", '"std"'], true)) continue;
        // next significant token must be =>
        $j = $i + 1; while ($j < $n && is_array($t[$j]) && $t[$j][0] === T_WHITESPACE) $j++;
        if (!is_array($t[$j]) || $t[$j][0] !== T_DOUBLE_ARROW) continue;
        // value: tokens until top-level ',' or the enclosing array's closer
        $k = $j + 1; $depth = 0; $valStart = null; $valEnd = null;
        for (; $k < $n; $k++) {
            $s = $txt($t[$k]);
            if (!is_array($t[$k])) {
                if (isset($open[$s])) $depth++;
                elseif (isset($close[$s])) { if ($depth === 0) break; $depth--; }
                elseif ($s === ',' && $depth === 0) break;
            }
            if (is_array($t[$k]) && in_array($t[$k][0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) continue;
            $valStart ??= $k; $valEnd = $k;
        }
        if ($valStart === null) continue;
        $value = ''; for ($m = $valStart; $m <= $valEnd; $m++) $value .= $txt($t[$m]);
        // does the enclosing array already have a top-level 'settings' key?
        $has = false;
        foreach ([-1, 1] as $dir) {
            $d = 0;
            for ($m = $i + $dir; $m >= 0 && $m < $n; $m += $dir) {
                $s = $txt($t[$m]);
                if (!is_array($t[$m])) {
                    $isOpen = isset($open[$s]); $isClose = isset($close[$s]);
                    if ($dir === 1 ? $isOpen : $isClose) $d++;
                    elseif ($dir === 1 ? $isClose : $isOpen) { if ($d === 0) break; $d--; }
                }
                if ($d === 0 && is_array($t[$m]) && $t[$m][0] === T_CONSTANT_ENCAPSED_STRING && in_array($t[$m][1], ["'settings'", '"settings"'], true)) { $has = true; break 2; }
            }
        }
        if ($has) { $skipped[] = "$file:{$t[$i][2]}"; continue; }
        // layout: own line (multi-line array) or inline
        $before = $i > 0 ? $txt($t[$i - 1]) : '';
        if (is_array($t[$i - 1] ?? null) && $t[$i - 1][0] === T_WHITESPACE && str_contains($before, "\n")) {
            $indent = substr($before, strrpos($before, "\n") + 1);
            // keep the arrows lined up the way the 'std' line has them
            $gap = ''; for ($m = $i + 1; $m < $j; $m++) $gap .= $txt($t[$m]);
            $pad = max(1, strlen("'std'" . $gap) - strlen("'settings'"));
            $ins = ",\n" . $indent . "'settings'" . str_repeat(' ', $pad) . "=> ['default' => " . $value . "]";
        } else {
            $ins = ", 'settings' => ['default' => " . $value . "]";
        }
        $inserts[$valEnd] = $ins;
        $total++;
    }
    if (!$inserts) continue;
    $out = '';
    foreach ($t as $idx => $tok) { $out .= $txt($tok); if (isset($inserts[$idx])) $out .= $inserts[$idx]; }
    echo ($dry ? '[dry] ' : '') . "$file: " . count($inserts) . "\n";
    if (!$dry) file_put_contents($file, $out);
}
echo "total added: $total\n";
if ($skipped) echo "skipped (already has settings):\n  " . implode("\n  ", $skipped) . "\n";
