<?php

declare(strict_types=1);

/*
 * file-map.php: the tables on the File map page (docs/reference/file-map.md).
 *
 * Every file a new WELD app gets is a file git tracks here, so the map is
 * built from `git ls-files`, matched against the entries in
 * docs/file-map.json (App\Support\FileMap). A file with no entry, or an
 * entry that covers no file, fails the run, so the page cannot drift from
 * the tree. The docs builder runs `--owner <owner>` once per table through
 * the json-table blocks in docs/docs.json, which is how `composer docs`
 * rewrites the page and `composer docs:check` fails when it is stale.
 *
 * `composer create-project` installs Packagist's archive, which leaves out
 * every path whose own or parent folder's .gitattributes says export-ignore;
 * those rows say "Clone only". git answers that question (check-attr), with
 * core.ignorecase off so Windows reads the patterns the way Linux CI does.
 *
 * Usage:
 *   php bin/file-map.php                  check the map against the tree
 *   php bin/file-map.php --check          the same
 *   php bin/file-map.php --owner <owner>  one owner's rows as JSON, for the docs builder
 *
 * Exit codes: 0 the map covers the tree, 1 it does not (each finding on
 * stderr), 2 usage error, a malformed map, or git could not run here.
 */

use App\Support\FileMap;

require dirname(__DIR__).'/vendor/autoload.php';

$usage = "Usage: php bin/file-map.php [--check]\n"
    .'       php bin/file-map.php --owner <'.implode('|', FileMap::OWNERS).">\n";

$root = dirname(__DIR__);
$owner = null;

$i = 1;
$argc = count($argv);
while ($i < $argc) {
    $arg = $argv[$i];
    if ($arg === '--check') {
        $i++;

        continue;
    }
    if ($arg === '--owner' && isset($argv[$i + 1]) && in_array($argv[$i + 1], FileMap::OWNERS, true)) {
        $owner = $argv[$i + 1];
        $i += 2;

        continue;
    }
    if ($arg === '--help' || $arg === '-h') {
        fwrite(STDOUT, $usage);
        exit(0);
    }
    fwrite(STDERR, $usage);
    exit(2);
}

/**
 * Run git in the repo root and return its stdout; any failure exits 2. Input goes through a temporary file, so a
 * long path list can never fill a pipe while git waits to write its answer.
 *
 * @param  list<string>  $args
 */
function fileMapGit(string $root, array $args, string $input = ''): string
{
    $argv = array_merge(['git', '-c', 'safe.directory=*', '-c', 'core.quotepath=off', '-c', 'core.ignorecase=false'], $args);
    $in = tmpfile();
    if ($in === false) {
        fwrite(STDERR, "file-map: cannot make a temporary file for git's input.\n");
        exit(2);
    }
    fwrite($in, $input);
    rewind($in);
    $process = proc_open($argv, [0 => $in, 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root);
    if (! is_resource($process)) {
        fwrite(STDERR, "file-map: cannot run git. The map lists the files git tracks, so it needs git on the PATH.\n");
        exit(2);
    }
    $out = (string) stream_get_contents($pipes[1]);
    $err = (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $code = proc_close($process);
    fclose($in);
    if ($code !== 0) {
        fwrite(STDERR, 'file-map: git '.implode(' ', $args)." failed with exit code {$code}. The map lists the files git tracks, so it needs a git checkout.\n");
        if (trim($err) !== '') {
            fwrite(STDERR, trim($err)."\n");
        }
        exit(2);
    }

    return $out;
}

$mapPath = $root.'/'.FileMap::SOURCE;
if (! is_file($mapPath)) {
    fwrite(STDERR, 'file-map: '.FileMap::SOURCE." is missing.\n");
    exit(2);
}
try {
    $entries = FileMap::entries((string) file_get_contents($mapPath));
} catch (InvalidArgumentException $e) {
    fwrite(STDERR, 'file-map: '.$e->getMessage()."\n");
    exit(2);
}

$files = array_values(array_filter(explode("\0", fileMapGit($root, ['ls-files', '-z'])), fn (string $f): bool => $f !== ''));
sort($files, SORT_STRING);

// Ask git about each file and each folder above it: export-ignore on a folder drops the whole folder from the archive.
$paths = [];
foreach ($files as $file) {
    $paths[$file] = true;
    $parts = explode('/', $file);
    array_pop($parts);
    $folder = '';
    foreach ($parts as $part) {
        $folder = $folder === '' ? $part : $folder.'/'.$part;
        $paths[$folder] = true;
    }
}
$answer = explode("\0", fileMapGit($root, ['check-attr', '-z', '--stdin', 'export-ignore'], implode("\0", array_keys($paths))."\0"));
$ignored = [];
for ($j = 0; $j + 2 < count($answer); $j += 3) {
    if ($answer[$j + 2] === 'set') {
        $ignored[$answer[$j]] = true;
    }
}
$leftOut = [];
foreach ($files as $file) {
    $path = $file;
    while (true) {
        if (isset($ignored[$path])) {
            $leftOut[$file] = true;

            break;
        }
        $cut = strrpos($path, '/');
        if ($cut === false) {
            break;
        }
        $path = substr($path, 0, $cut);
    }
}

$map = FileMap::build($entries, $files, $leftOut);
foreach ($map['findings'] as $finding) {
    fwrite(STDERR, 'file-map: '.$finding."\n");
}
if ($map['findings'] !== []) {
    exit(1);
}

if ($owner !== null) {
    fwrite(STDOUT, json_encode(['rows' => $map['rows'][$owner]], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n");
    exit(0);
}

fwrite(STDOUT, 'File map: '.count($files).' files in '.count($entries)." entries, every file covered once.\n");
exit(0);
