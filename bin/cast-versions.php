<?php

declare(strict_types=1);

/*
 * cast-versions.php: rewrite the cast's version labels from each project's latest tag.
 *
 * The front page (site/index.html) and the README name every part's latest
 * release by hand: once in the weld log (joint__rel), once on the cast card
 * (chip--version) and, for the parts the README lists, in its "Current
 * versions" list. They drift on every tag, so this tool rewrites them from
 * the tags. WELD's own row is not one of them: it carries data-docs-version,
 * which the docs builder keeps current.
 *
 * Each weld log row also carries an inspection stamp (joint__stamp): the
 * legend says Stable means released at 1.0 or later, so a row whose release
 * is 1.0.0 or later must read Stable, and a row below 1.0 that reads Stable
 * goes back to In use (In use and Pilot are a human judgement and stay).
 * The fine print under the log names the day the releases were checked; a
 * run that changes any label or stamp moves it to --today.
 *
 * Usage:
 *   php bin/cast-versions.php [--tags <file>] [--site <file>] [--readme <file>] [--today <YYYY-MM-DD>] [--check]
 *
 * Tag source, in order: --tags <file>, a JSON object of part name to version
 * (for tests and offline runs), else `git ls-remote --tags --refs` against
 * git@git.wayne.edu:enterprise-apps/<repo>.git, one call per part, spaced
 * because git.wayne.edu throttles bursts. A part whose remote cannot be
 * reached is warned about and keeps its current label; the write never fails
 * on that.
 *
 * --check writes nothing and exits 1 listing each stale label (part, shown,
 * tag), each stale stamp and a stale fine-print date. It is deliberately not
 * part of `composer ci`: it fails on every new tag until someone runs the
 * rewrite, so it is a release step, not a gate.
 *
 * --today <YYYY-MM-DD> is the date a rewrite stamps in the README's
 * "(checked ...)" line and, in the site's fine print, in its "checked on ..."
 * clause; the default is today in America/Detroit. A value that is not a real
 * calendar date in that exact shape is a usage error. --check never reports
 * or rewrites the README date, and a run that changes no label or stamp
 * leaves both dates alone too.
 *
 * The "pins them at" sentence on the Preflight card is never touched: it
 * names the release WELD pins, not the latest tag.
 *
 * PEREGRINE is deliberately absent from CAST_PARTS. It is in development,
 * private and has no release, and this file is public: until it releases, the
 * public pages may carry its name and one line about it, never its
 * repository address, which an entry here would spell out. Its weld log row is
 * "Tacked", and its release cell (joint__rel--none) is not the plain
 * joint__rel this tool reads, so a run passes the row by even when handed a
 * PEREGRINE tag. When it releases and goes public, make its row an ordinary
 * one (release, stamp, Site and Docs links) and add it here.
 * tests/Unit/CastVersionsTest.php holds both halves of that.
 *
 * Exit codes: 0 current or rewritten, 1 stale labels or stamps (--check),
 * 2 usage error. Plain PHP 8.3, no Composer packages, so it runs on Windows,
 * macOS and Linux the same way.
 */

/** Part name as written on the page, to the repository under enterprise-apps/. */
const CAST_PARTS = [
    'WayneUI' => 'wayne-ui',
    'CREED' => 'creed',
    'PROCTOR' => 'proctor',
    'Pinstripe' => 'pinstripe',
    'Preflight' => 'preflight',
    'HELMET' => 'helmet',
    'SESAME' => 'sesame',
    'Sourdough' => 'sourdough',
    'Squire' => 'squire',
    'Parity' => 'parity',
    'Booster' => 'booster',
    'Rollcall' => 'rollcall',
    'Drawbridge' => 'drawbridge',
    'ADVISOR' => 'advisor',
];

const CAST_REMOTE_BASE = 'git@git.wayne.edu:enterprise-apps/';

/** Space the polls: git.wayne.edu throttles bursts (WORKER_CONTEXT, 2026-11-19). */
const CAST_GIT_SPACING_SECONDS = 60;

const CAST_GIT_TIMEOUT_SECONDS = 30;

/** The stamps the tool itself writes; In use and Pilot are a human judgement. */
const CAST_STAMP_IN_USE = '<p class="joint__stamp"><span class="wsu-sr-only">Inspection: </span>In use</p>';

const CAST_STAMP_STABLE = '<p class="joint__stamp joint__stamp--stable"><span class="wsu-sr-only">Inspection: </span>Stable</p>';

$usage = "Usage: php bin/cast-versions.php [--tags <file>] [--site <file>] [--readme <file>] [--today <YYYY-MM-DD>] [--check]\n"
    ."       php bin/cast-versions.php --help\n";

$tagsFile = null;
$siteArg = null;
$readmeArg = null;
$todayArg = null;
$check = false;

$i = 1;
while ($i < count($argv)) {
    $arg = $argv[$i];
    if ($arg === '--tags' || str_starts_with($arg, '--tags=')) {
        $value = str_starts_with($arg, '--tags=') ? substr($arg, 7) : ($argv[++$i] ?? null);
        if (! is_string($value) || $value === '') {
            fwrite(STDERR, $usage);
            exit(2);
        }
        $tagsFile = $value;
    } elseif ($arg === '--site' || str_starts_with($arg, '--site=')) {
        $value = str_starts_with($arg, '--site=') ? substr($arg, 7) : ($argv[++$i] ?? null);
        if (! is_string($value) || $value === '') {
            fwrite(STDERR, $usage);
            exit(2);
        }
        $siteArg = $value;
    } elseif ($arg === '--readme' || str_starts_with($arg, '--readme=')) {
        $value = str_starts_with($arg, '--readme=') ? substr($arg, 9) : ($argv[++$i] ?? null);
        if (! is_string($value) || $value === '') {
            fwrite(STDERR, $usage);
            exit(2);
        }
        $readmeArg = $value;
    } elseif ($arg === '--today' || str_starts_with($arg, '--today=')) {
        $value = str_starts_with($arg, '--today=') ? substr($arg, 8) : ($argv[++$i] ?? null);
        if (! is_string($value) || $value === '' || ! castVersionsIsDate($value)) {
            fwrite(STDERR, $usage);
            exit(2);
        }
        $todayArg = $value;
    } elseif ($arg === '--check') {
        $check = true;
    } elseif ($arg === '--help' || $arg === '-h') {
        fwrite(STDOUT, $usage);
        exit(0);
    } else {
        fwrite(STDERR, $usage);
        exit(2);
    }
    $i++;
}

$today = $todayArg ?? (new DateTimeImmutable('now', new DateTimeZone('America/Detroit')))->format('Y-m-d');

$root = dirname(__DIR__);
$sitePath = $siteArg !== null ? $siteArg : $root.'/site/index.html';
$readmePath = $readmeArg !== null ? $readmeArg : $root.'/README.md';

if (! is_file($sitePath)) {
    fwrite(STDERR, "cast-versions: site file $sitePath does not exist.\n");
    exit(2);
}
if (! is_file($readmePath)) {
    fwrite(STDERR, "cast-versions: README file $readmePath does not exist.\n");
    exit(2);
}

$siteHtml = (string) file_get_contents($sitePath);
$readmeText = (string) file_get_contents($readmePath);

$tags = [];
if ($tagsFile !== null) {
    if (! is_file($tagsFile)) {
        fwrite(STDERR, "cast-versions: tags file $tagsFile does not exist.\n");
        exit(2);
    }
    $decoded = json_decode((string) file_get_contents($tagsFile), true);
    if (! is_array($decoded) || $decoded === []) {
        fwrite(STDERR, "cast-versions: $tagsFile must be a JSON object of part name to version.\n");
        exit(2);
    }
    foreach ($decoded as $name => $version) {
        if (! is_string($version) || ! castVersionsIsVersion($version)) {
            fwrite(STDERR, "cast-versions: $name in $tagsFile is not a version: $version\n");
            exit(2);
        }
        $tags[(string) $name] = $version;
    }
} else {
    $spaced = false;
    foreach (CAST_PARTS as $name => $slug) {
        if ($spaced) {
            usleep(CAST_GIT_SPACING_SECONDS * 1_000_000);
        }
        $spaced = true;
        $url = CAST_REMOTE_BASE.$slug.'.git';
        $remoteTags = castVersionsLsRemote($url);
        if ($remoteTags === null) {
            fwrite(STDERR, "cast-versions: warning: could not reach $url; keeping the current label for $name.\n");

            continue;
        }
        $latest = castVersionsLatest($remoteTags);
        if ($latest === null) {
            fwrite(STDERR, "cast-versions: warning: no semver tag on $url; keeping the current label for $name.\n");

            continue;
        }
        $tags[$name] = $latest;
    }
}

if ($check) {
    [$staleLabels, $staleStamps, $staleDate] = castVersionsStale($siteHtml, $readmeText, $tags, $today);
    if ($staleLabels === [] && $staleStamps === [] && $staleDate === null) {
        fwrite(STDOUT, 'cast-versions: every label and stamp matches its latest tag.'."\n");
        exit(0);
    }
    if ($staleLabels !== []) {
        fwrite(STDERR, 'cast-versions: stale labels (run without --check to rewrite them):'."\n");
        foreach ($staleLabels as [$part, $shown, $tag, $where]) {
            fwrite(STDERR, "  $part: shown $shown, tag $tag ($where)\n");
        }
    }
    if ($staleStamps !== []) {
        fwrite(STDERR, 'cast-versions: stale stamps (run without --check to rewrite them):'."\n");
        foreach ($staleStamps as [$part, $shown, $tag, $where]) {
            fwrite(STDERR, "  $part: shown $shown, tag $tag ($where)\n");
        }
    }
    if ($staleDate !== null) {
        fwrite(STDERR, 'cast-versions: stale fine-print date (run without --check to rewrite it):'."\n");
        fwrite(STDERR, "  checked on $staleDate, today ".castVersionsLongDate($today)."\n");
    }
    exit(1);
}

[$newSite, $siteChanges] = castVersionsRewriteSite($siteHtml, $tags);
[$newReadme, $readmeChanges] = castVersionsRewriteReadme($readmeText, $tags, $today);

$changes = array_merge($siteChanges, $readmeChanges);
if ($changes !== []) {
    $newSite = castVersionsRewriteFinePrint($newSite, $today);
}

if ($newSite !== $siteHtml) {
    file_put_contents($sitePath, $newSite);
}
if ($newReadme !== $readmeText) {
    file_put_contents($readmePath, $newReadme);
}

if ($changes === []) {
    fwrite(STDOUT, 'cast-versions: nothing to update; every label and stamp already matches its latest tag.'."\n");
    exit(0);
}

$byPart = [];
$parts = [];
foreach ($changes as $change) {
    $key = $change['part'].'|'.$change['kind'];
    $byPart[$key]['part'] = $change['part'];
    $byPart[$key]['from'] = $change['from'];
    $byPart[$key]['to'] = $change['to'];
    $byPart[$key]['where'][] = $change['where'];
    $parts[$change['part']] = true;
}
foreach ($byPart as $change) {
    fwrite(STDOUT, "{$change['part']}: {$change['from']} -> {$change['to']} (".implode(', ', $change['where']).")\n");
}
fwrite(STDOUT, 'cast-versions: rewrote '.count($parts).' part(s).'."\n");
exit(0);

function castVersionsIsVersion(string $value): bool
{
    return preg_match('/^[0-9]+\.[0-9]+\.[0-9]+([.-][0-9A-Za-z.-]+)?$/', $value) === 1;
}

/** True when the value is a real calendar date written exactly YYYY-MM-DD. */
function castVersionsIsDate(string $value): bool
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('America/Detroit'));

    return $date instanceof DateTimeImmutable && $date->format('Y-m-d') === $value;
}

/**
 * The highest semver tag on the remote, a leading v stripped. Null when the
 * remote cannot be reached or times out.
 */
function castVersionsLsRemote(string $url): ?array
{
    $process = proc_open(['git', 'ls-remote', '--tags', '--refs', $url], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (! is_resource($process)) {
        return null;
    }
    fclose($pipes[0]);

    $stdout = '';
    $stderr = '';
    $timedOut = false;
    $deadline = microtime(true) + CAST_GIT_TIMEOUT_SECONDS;

    while (true) {
        $remaining = $deadline - microtime(true);
        if ($remaining <= 0) {
            $timedOut = true;
            break;
        }
        $read = [$pipes[1], $pipes[2]];
        $write = null;
        $except = null;
        $selected = @stream_select($read, $write, $except, (int) $remaining, (int) (($remaining - (int) $remaining) * 1_000_000));
        if ($selected === false) {
            // stream_select does not watch process pipes on Windows; read to EOF instead.
            $stdout .= (string) stream_get_contents($pipes[1]);
            $stderr .= (string) stream_get_contents($pipes[2]);
            break;
        }
        if ($selected === 0) {
            $timedOut = true;
            break;
        }
        foreach ($read as $stream) {
            $chunk = (string) fread($stream, 8192);
            if ($chunk === '') {
                continue;
            }
            if ($stream === $pipes[1]) {
                $stdout .= $chunk;
            } else {
                $stderr .= $chunk;
            }
        }
        if (feof($pipes[1]) && feof($pipes[2])) {
            break;
        }
    }

    if ($timedOut) {
        proc_terminate($process, 9);
        proc_close($process);

        return null;
    }

    $code = proc_close($process);
    if ($code !== 0) {
        return null;
    }

    $tags = [];
    foreach (explode("\n", $stdout) as $line) {
        $parts = explode("\t", trim($line), 2);
        if (count($parts) !== 2 || ! str_starts_with($parts[1], 'refs/tags/')) {
            continue;
        }
        $tags[] = substr($parts[1], strlen('refs/tags/'));
    }

    return $tags;
}

function castVersionsLatest(array $tags): ?string
{
    $latest = null;
    foreach ($tags as $tag) {
        $version = ltrim($tag, 'v');
        if (! castVersionsIsVersion($version)) {
            continue;
        }
        if ($latest === null || version_compare($version, $latest, '>')) {
            $latest = $version;
        }
    }

    return $latest;
}

/**
 * Rewrite the joint__rel value of each part's weld log row and the chip--version
 * value of its cast card, matched by the name in joint__name / cast-card__link,
 * and set each row's stamp from the version it shows: Stable at 1.0 or later,
 * a row below 1.0 that reads Stable back to In use. Returns [new html,
 * changes]; a change is ['part', 'from', 'to', 'kind', 'where'].
 */
function castVersionsRewriteSite(string $html, array $tags): array
{
    $changes = [];

    $html = preg_replace_callback('#<li class="joint[^"]*"[^>]*>.*?</li>#s', static function (array $m) use ($tags, &$changes): string {
        if (preg_match('#<h3 class="joint__name">\s*([^<]+?)\s*</h3>#', $m[0], $name) !== 1 || ! isset($tags[trim($name[1])])) {
            return $m[0];
        }
        $part = trim($name[1]);
        $row = $m[0];
        if (preg_match('#<p class="joint__rel"><span class="wsu-sr-only">Release </span>([^<]+)</p>#', $row, $old) !== 1) {
            return $row;
        }

        if ($old[1] !== $tags[$part]) {
            $changes[] = ['part' => $part, 'from' => $old[1], 'to' => $tags[$part], 'kind' => 'label', 'where' => 'weld log'];

            $row = (string) preg_replace_callback(
                '#(<p class="joint__rel"><span class="wsu-sr-only">Release </span>)[^<]+(</p>)#',
                static fn (array $mm): string => $mm[1].$tags[$part].$mm[2],
                $row,
                1
            );
        }

        if (preg_match('#<p class="joint__stamp[^"]*"><span class="wsu-sr-only">Inspection: </span>([^<]+)</p>#', $row, $stamp) === 1) {
            $expected = version_compare($tags[$part], '1.0.0', '>=') ? CAST_STAMP_STABLE : null;
            if ($expected !== null && $stamp[0] !== $expected) {
                $changes[] = ['part' => $part, 'from' => $stamp[1], 'to' => 'Stable', 'kind' => 'stamp', 'where' => 'weld log'];
                $row = str_replace($stamp[0], $expected, $row);
            } elseif ($expected === null && $stamp[1] === 'Stable') {
                $changes[] = ['part' => $part, 'from' => 'Stable', 'to' => 'In use', 'kind' => 'stamp', 'where' => 'weld log'];
                $row = str_replace($stamp[0], CAST_STAMP_IN_USE, $row);
            }
        }

        return $row;
    }, $html);

    $html = preg_replace_callback('#<article class="cast-card[^"]*"[^>]*>.*?</article>#s', static function (array $m) use ($tags, &$changes): string {
        if (preg_match('#<a class="cast-card__link"[^>]*>\s*([^<]+?)\s*</a>#', $m[0], $name) !== 1 || ! isset($tags[trim($name[1])])) {
            return $m[0];
        }
        $part = trim($name[1]);
        if (preg_match('#<span class="chip chip--version">([^<]+)</span>#', $m[0], $old) !== 1 || $old[1] === $tags[$part]) {
            return $m[0];
        }
        $changes[] = ['part' => $part, 'from' => $old[1], 'to' => $tags[$part], 'kind' => 'label', 'where' => 'cast card'];

        return (string) preg_replace_callback(
            '#(<span class="chip chip--version">)[^<]+(</span>)#',
            static fn (array $mm): string => $mm[1].$tags[$part].$mm[2],
            $m[0],
            1
        );
    }, $html);

    return [$html, $changes];
}

/**
 * Rewrite the versions in the README's "Current versions" list, keeping the
 * names, the order and the pinning note after the list. When a label
 * changes, the "(checked ...)" date becomes $today; when none changes, the
 * README comes back exactly as it was, old date and all.
 */
function castVersionsRewriteReadme(string $readme, array $tags, string $today): array
{
    $changes = [];
    $count = 0;
    $new = preg_replace_callback(
        '#(\*\*Current versions\*\* \(checked [0-9]{4}-[0-9]{2}-[0-9]{2}\): )(.+?)(\. These are the latest releases)#',
        static function (array $m) use ($tags, $today, &$changes): string {
            $pairs = explode(', ', $m[2]);
            $changed = false;
            foreach ($pairs as $i => $pair) {
                [$name, $shown] = array_pad(explode(' ', $pair, 2), 2, '');
                if (! isset($tags[$name]) || $shown === $tags[$name]) {
                    continue;
                }
                $changes[] = ['part' => $name, 'from' => $shown, 'to' => $tags[$name], 'kind' => 'label', 'where' => 'README'];
                $pairs[$i] = $name.' '.$tags[$name];
                $changed = true;
            }

            return $changed
                ? '**Current versions** (checked '.$today.'): '.implode(', ', $pairs).$m[3]
                : $m[0];
        },
        $readme,
        1,
        $count
    );

    if ($count !== 1) {
        fwrite(STDERR, "cast-versions: warning: could not find the README \"Current versions\" list; leaving it alone.\n");
    }

    return [(string) $new, $changes];
}

/** $today in the fine print's shape (F j, Y, America/Detroit), e.g. November 29, 2026. */
function castVersionsLongDate(string $today): string
{
    return (new DateTimeImmutable($today, new DateTimeZone('America/Detroit')))->format('F j, Y');
}

/** The date the fine print says the releases were checked on, or null when absent. */
function castVersionsFinePrintDate(string $html): ?string
{
    if (preg_match('#checked on ([A-Z][a-z]+ \d{1,2}, \d{4})\.#', $html, $match) !== 1) {
        return null;
    }

    return $match[1];
}

/**
 * Move the fine print's "checked on ..." date to $today. Called only when a
 * label or stamp changed; when the date is already $today the page comes back
 * byte for byte, and a missing sentence is warned about, like the README list.
 */
function castVersionsRewriteFinePrint(string $html, string $today): string
{
    $count = 0;
    $new = preg_replace(
        '#(checked on )[A-Z][a-z]+ \d{1,2}, \d{4}(\.)#',
        '$1'.castVersionsLongDate($today).'$2',
        $html,
        1,
        $count
    );
    if ($count !== 1) {
        fwrite(STDERR, "cast-versions: warning: could not find the fine-print \"checked on\" date; leaving it alone.\n");
    }

    return (string) $new;
}

/**
 * Each label that disagrees with the tags: [part, shown, tag, where]; each
 * stamp that disagrees with the tag's version, in the same shape; and the
 * fine-print date when a rewrite would move it (a stale label or stamp and a
 * date other than $today), or null.
 */
function castVersionsStale(string $html, string $readme, array $tags, string $today): array
{
    $staleLabels = [];
    $staleStamps = [];

    preg_match_all('#<li class="joint[^"]*"[^>]*>(.*?)</li>#s', $html, $joints);
    foreach ($joints[1] as $joint) {
        if (preg_match('#<h3 class="joint__name">\s*([^<]+?)\s*</h3>#', $joint, $name) !== 1
            || preg_match('#<p class="joint__rel"><span class="wsu-sr-only">Release </span>([^<]+)</p>#', $joint, $shown) !== 1) {
            continue;
        }
        $part = trim($name[1]);
        if (! isset($tags[$part])) {
            continue;
        }
        if ($shown[1] !== $tags[$part]) {
            $staleLabels[] = [$part, $shown[1], $tags[$part], 'weld log'];
        }
        if (preg_match('#<p class="joint__stamp[^"]*"><span class="wsu-sr-only">Inspection: </span>([^<]+)</p>#', $joint, $stamp) === 1) {
            $expected = version_compare($tags[$part], '1.0.0', '>=') ? CAST_STAMP_STABLE : null;
            if (($expected !== null && $stamp[0] !== $expected) || ($expected === null && $stamp[1] === 'Stable')) {
                $staleStamps[] = [$part, $stamp[1], $tags[$part], 'weld log'];
            }
        }
    }

    preg_match_all('#<article class="cast-card[^"]*"[^>]*>(.*?)</article>#s', $html, $cards);
    foreach ($cards[1] as $card) {
        if (preg_match('#<a class="cast-card__link"[^>]*>\s*([^<]+?)\s*</a>#', $card, $name) !== 1
            || preg_match('#<span class="chip chip--version">([^<]+)</span>#', $card, $shown) !== 1) {
            continue;
        }
        $part = trim($name[1]);
        if (isset($tags[$part]) && $shown[1] !== $tags[$part]) {
            $staleLabels[] = [$part, $shown[1], $tags[$part], 'cast card'];
        }
    }

    if (preg_match('#\*\*Current versions\*\* \(checked [0-9]{4}-[0-9]{2}-[0-9]{2}\): (.+?)\. These are the latest releases#', $readme, $list) === 1) {
        foreach (explode(', ', $list[1]) as $pair) {
            [$name, $shown] = array_pad(explode(' ', $pair, 2), 2, '');
            if (isset($tags[$name]) && $shown !== $tags[$name]) {
                $staleLabels[] = [$name, $shown, $tags[$name], 'README'];
            }
        }
    }

    $staleDate = null;
    if (($staleLabels !== [] || $staleStamps !== [])
        && ($pageDate = castVersionsFinePrintDate($html)) !== null
        && $pageDate !== castVersionsLongDate($today)) {
        $staleDate = $pageDate;
    }

    return [$staleLabels, $staleStamps, $staleDate];
}
