<?php

declare(strict_types=1);

/*
 * getting-access.php: keep the "Getting access" block in step across the stack.
 *
 * The block between the <!-- getting-access:start --> and
 * <!-- getting-access:end --> markers in docs/getting-access.md is the
 * stack's single source of truth; the READMEs of the stack repos repeat it
 * word for word. This script rewrites the marked block in a README from the
 * source instead of hand-copying it, and --check makes composer ci fail when
 * a copy drifts.
 *
 * Usage:
 *   php bin/getting-access.php --check [DIR ...]  write nothing, list the drifted READMEs
 *   php bin/getting-access.php --write [DIR ...]  rewrite the marked block in each README
 *
 * Run from the repo root: with no DIR it looks at WELD's own README.md; each
 * DIR is a sibling clone (for example ../sourdough) whose README.md is held
 * to the same block. A missing DIR or README prints "skipped: <dir>" and is
 * not an error. A README without the markers is reported as
 * "no markers: <file>" and left alone; in --check it counts as drift.
 *
 * Exit codes: 0 clean (or the READMEs were rewritten), 1 a README drifts
 * (--check only), 2 usage error. Plain PHP 8.3, no Composer packages, so it
 * runs on Windows, macOS and Linux the same way.
 */

const GA_START = '<!-- getting-access:start -->';

const GA_END = '<!-- getting-access:end -->';

$usage = "Usage: php bin/getting-access.php --check [DIR ...]\n"
    ."       php bin/getting-access.php --write [DIR ...]\n"
    ."       php bin/getting-access.php --help\n";

$check = false;
$write = false;
$dirs = [];

$i = 1;
$argc = count($argv);
while ($i < $argc) {
    $arg = $argv[$i];
    if ($arg === '--check') {
        $check = true;
    } elseif ($arg === '--write') {
        $write = true;
    } elseif ($arg === '--help' || $arg === '-h') {
        fwrite(STDOUT, $usage);
        exit(0);
    } elseif (str_starts_with($arg, '--')) {
        fwrite(STDERR, $usage);
        exit(2);
    } else {
        $dirs[] = $arg;
    }
    $i++;
}

if ($check === $write) {
    // Neither mode (nothing to do) or both modes (which wins?) is a usage error.
    fwrite(STDERR, $usage);
    exit(2);
}

/**
 * Byte offsets of the marked region in $text: from the beginning of the line
 * that holds the start marker to the newline after the line that holds the
 * end marker (exclusive), or null when either marker is missing or off its
 * own line.
 *
 * @return array{0: int, 1: int}|null
 */
function gaRegion(string $text): ?array
{
    $start = strpos($text, GA_START);
    if ($start === false) {
        return null;
    }
    $lineBreak = strrpos(substr($text, 0, $start), "\n");
    $regionStart = $lineBreak === false ? 0 : $lineBreak + 1;
    if ($regionStart !== $start) {
        return null;
    }
    $end = strpos($text, GA_END, $start);
    if ($end === false) {
        return null;
    }
    $afterEnd = $end + strlen(GA_END);
    $nextBreak = strpos($text, "\n", $afterEnd);
    $tail = $nextBreak === false ? substr($text, $afterEnd) : substr($text, $afterEnd, $nextBreak - $afterEnd);
    if ($tail !== '' && $tail !== "\r") {
        return null;
    }

    return [$regionStart, $nextBreak === false ? strlen($text) : $nextBreak];
}

/** The marked region of $text with CRLF normalised to LF, or null. */
function gaBlockOf(string $text): ?string
{
    $region = gaRegion($text);
    if ($region === null) {
        return null;
    }

    return str_replace("\r\n", "\n", substr($text, $region[0], $region[1] - $region[0]));
}

$root = getcwd();
$sourcePath = $root.'/docs/getting-access.md';
if (! is_file($sourcePath)) {
    fwrite(STDERR, 'getting-access: docs/getting-access.md is missing from the working directory.'."\n");
    exit(2);
}

$block = gaBlockOf((string) file_get_contents($sourcePath));
if ($block === null) {
    fwrite(STDERR, 'getting-access: docs/getting-access.md has no getting-access markers.'."\n");
    exit(2);
}

// WELD's own README first, then one target per DIR given.
$targets = [['label' => 'README.md', 'path' => $root.'/README.md', 'dir' => '.']];
foreach ($dirs as $dir) {
    $dir = rtrim(str_replace('\\', '/', $dir), '/');
    $targets[] = ['label' => $dir.'/README.md', 'path' => $dir.'/README.md', 'dir' => $dir];
}

$drifted = [];
$written = 0;
foreach ($targets as $target) {
    if (! is_dir(dirname($target['path'])) || ! is_file($target['path'])) {
        if ($target['dir'] === '.') {
            fwrite(STDERR, 'getting-access: README.md is missing from the working directory.'."\n");
            exit(2);
        }
        fwrite(STDOUT, 'skipped: '.$target['dir']."\n");

        continue;
    }

    $text = (string) file_get_contents($target['path']);
    $actual = gaBlockOf($text);
    if ($check) {
        if ($actual !== $block) {
            $drifted[] = $target['label'];
        }

        continue;
    }
    if ($actual === null) {
        fwrite(STDOUT, 'no markers: '.$target['label']."\n");

        continue;
    }
    if ($actual === $block) {
        continue;
    }
    $region = gaRegion($text);
    $eol = str_contains($text, "\r\n") ? "\r\n" : "\n";
    $newText = substr($text, 0, $region[0]).str_replace("\n", $eol, $block).substr($text, $region[1]);
    if (file_put_contents($target['path'], $newText) === false) {
        fwrite(STDERR, 'getting-access: cannot write '.$target['path']."\n");
        exit(2);
    }
    $written++;
    fwrite(STDOUT, $target['label'].' updated'."\n");
}

if ($check) {
    foreach ($drifted as $label) {
        fwrite(STDOUT, $label."\n");
    }
    if ($drifted !== []) {
        exit(1);
    }
    fwrite(STDOUT, 'The Getting access block matches in every README checked.'."\n");
    exit(0);
}

fwrite(STDOUT, 'Wrote '.$written." README(s).\n");
exit(0);
