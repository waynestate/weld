<?php

declare(strict_types=1);

/*
 * start-here-pdf.php: the Start here page as a PDF, made with PEREGRINE.
 *
 * site/start/index.html is the page. bin/agent-ready.php writes its Markdown
 * twin, site/start/index.md. This script turns that twin into a PEREGRINE
 * document (its own front matter, without the web-only lines) and renders
 * site/start/weld-start-here.pdf from it, so the PDF says exactly what the page
 * says. resources/start-here-pdf.json records the twin and the PDF it was
 * rendered from, and --check (in composer ci) fails when the page has changed
 * since: one page, two shapes, no drift. A weld should hold under load.
 *
 * Usage:
 *   php bin/start-here-pdf.php --check   compare the twin and the PDF with the record
 *   php bin/start-here-pdf.php --source  print the PEREGRINE source to stdout
 *   php bin/start-here-pdf.php --render  render the PDF and write the record
 *   php bin/start-here-pdf.php --help
 *
 * --render needs PEREGRINE and its typesetter, Typst 0.14.2. PEREGRINE is
 * found at $PEREGRINE_BIN, then vendor/bin/peregrine, then a sibling clone at
 * ../peregrine/bin/peregrine (it is not a WELD dependency: it lives on
 * git.wayne.edu only). The steps are in docs/guides/start-here.md.
 *
 * Exit codes: 0 clean (or rendered), 1 the PDF is stale or missing (--check)
 * or the render failed, 2 usage error. Plain PHP 8.3, no Composer packages.
 */

const SH_TWIN = 'site/start/index.md';

const SH_PDF = 'site/start/weld-start-here.pdf';

const SH_RECORD = 'resources/start-here-pdf.json';

/** PEREGRINE's own front matter: the cover, the lockup and the template. */
const SH_FRONT_MATTER = <<<'YAML'
---
title: Start here
subtitle: Four journeys through the Wayne State app stack
template: user-guide
org: [Computing and Information Technology, Enterprise Applications]
lang: en
---
YAML;

$usage = "Usage: php bin/start-here-pdf.php --check | --source | --render | --help\n";

$mode = $argv[1] ?? '';
if ($mode === '--help' || $mode === '-h') {
    fwrite(STDOUT, $usage);
    exit(0);
}
if (! in_array($mode, ['--check', '--source', '--render'], true) || count($argv) > 2) {
    fwrite(STDERR, $usage);
    exit(2);
}

$root = dirname(__DIR__);

/** The twin's bytes with line endings made LF, so a Windows checkout hashes the same. */
function sh_twin(string $root): string
{
    $path = $root.'/'.SH_TWIN;
    if (! is_file($path)) {
        fwrite(STDERR, SH_TWIN." is missing: run composer site:agent-ready first.\n");
        exit(1);
    }

    return str_replace("\r\n", "\n", (string) file_get_contents($path));
}

/**
 * The PEREGRINE document: the twin without its agent front matter, the
 * eyebrow, the page title (the cover carries it) and the link to this PDF.
 */
function sh_source(string $twin): string
{
    $body = (string) preg_replace('/\A---\n.*?\n---\n/s', '', $twin);
    $lines = explode("\n", $body);
    $out = [];
    $seenTitle = false;
    $inFence = false;
    foreach ($lines as $line) {
        if (! $seenTitle) {
            if (str_starts_with($line, '# ')) {
                $seenTitle = true;
            }

            continue;
        }
        if (preg_match('/^\s*```/', $line) === 1) {
            $inFence = ! $inFence;
        }
        if (! $inFence && str_contains($line, 'weld-start-here.pdf')) {
            continue;
        }
        // The cover holds the title, so the page's h2s are the PDF's first
        // level (PDF/UA-1 wants the first heading at level 1).
        if (! $inFence && preg_match('/^##+ /', $line) === 1) {
            $line = substr($line, 1);
        }
        $out[] = $line;
    }
    if (! $seenTitle) {
        fwrite(STDERR, SH_TWIN." has no # title line; is it the Start here twin?\n");
        exit(1);
    }
    $text = trim(implode("\n", $out));
    $text = (string) preg_replace("/\n{3,}/", "\n\n", $text);

    return SH_FRONT_MATTER."\n\n".$text."\n";
}

/** @return array<string, string> */
function sh_record(string $root): array
{
    $path = $root.'/'.SH_RECORD;
    if (! is_file($path)) {
        return [];
    }
    $data = json_decode((string) file_get_contents($path), true);
    if (! is_array($data)) {
        return [];
    }
    $record = [];
    foreach ($data as $key => $value) {
        if (is_string($key) && is_string($value)) {
            $record[$key] = $value;
        }
    }

    return $record;
}

function sh_peregrine(string $root): string
{
    $candidates = array_filter([
        getenv('PEREGRINE_BIN') ?: null,
        $root.'/vendor/bin/peregrine',
        dirname($root).'/peregrine/bin/peregrine',
    ]);
    foreach ($candidates as $candidate) {
        if (is_file($candidate)) {
            return $candidate;
        }
    }
    fwrite(STDERR, "PEREGRINE was not found. Set PEREGRINE_BIN to its bin/peregrine, or clone\n"
        ."https://git.wayne.edu/enterprise-apps/peregrine.git beside this repo and run composer install in it.\n");
    exit(1);
}

$twin = sh_twin($root);
$twinHash = hash('sha256', $twin);

if ($mode === '--source') {
    fwrite(STDOUT, sh_source($twin));
    exit(0);
}

if ($mode === '--check') {
    $record = sh_record($root);
    $pdfPath = $root.'/'.SH_PDF;
    $problems = [];
    if ($record === []) {
        $problems[] = SH_RECORD.' is missing or unreadable';
    } elseif (($record['twin_sha256'] ?? '') !== $twinHash) {
        $problems[] = SH_TWIN.' has changed since '.SH_PDF.' was rendered';
    }
    if (! is_file($pdfPath)) {
        $problems[] = SH_PDF.' is missing';
    } elseif ($record !== [] && ($record['pdf_sha256'] ?? '') !== hash_file('sha256', $pdfPath)) {
        $problems[] = SH_PDF.' is not the PDF the record names';
    }
    if ($problems === []) {
        fwrite(STDOUT, "start-here-pdf: the PDF matches the page.\n");
        exit(0);
    }
    foreach ($problems as $problem) {
        fwrite(STDERR, "start-here-pdf: {$problem}.\n");
    }
    fwrite(STDERR, "Render it again with: composer start-here:pdf (docs/guides/start-here.md has the steps).\n");
    exit(1);
}

// --render
$peregrine = sh_peregrine($root);
$work = sys_get_temp_dir().'/weld-start-here-'.getmypid();
if (! is_dir($work) && ! mkdir($work, 0o700, true)) {
    fwrite(STDERR, "Cannot make {$work}.\n");
    exit(1);
}
$sourcePath = $work.'/weld-start-here.md';
file_put_contents($sourcePath, sh_source($twin));
$pdfPath = $root.'/'.SH_PDF;

$command = [PHP_BINARY, $peregrine, 'render', $sourcePath, '--out', $pdfPath];
$process = proc_open($command, [1 => STDOUT, 2 => STDERR], $pipes);
$code = is_resource($process) ? proc_close($process) : 1;
@unlink($sourcePath);
@rmdir($work);
if ($code !== 0 || ! is_file($pdfPath)) {
    fwrite(STDERR, "start-here-pdf: PEREGRINE did not render the PDF (exit {$code}).\n");
    exit(1);
}

$record = [
    'twin' => SH_TWIN,
    'twin_sha256' => $twinHash,
    'pdf' => SH_PDF,
    'pdf_sha256' => (string) hash_file('sha256', $pdfPath),
];
file_put_contents($root.'/'.SH_RECORD, json_encode($record, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
fwrite(STDOUT, 'start-here-pdf: wrote '.SH_PDF.' and '.SH_RECORD.".\n");
exit(0);
