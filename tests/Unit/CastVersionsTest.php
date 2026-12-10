<?php

declare(strict_types=1);

/*
 * cast-versions.php: the front page and the README name every part's latest
 * release by hand, so they drift on every tag (11-19: CREED, SESAME,
 * Preflight). These tests run the tool against copies of site/index.html and
 * README.md with the fixture tags file: the rewrite, the Stable stamp of each
 * row, the fine-print "checked on" date, an idempotent second run, the
 * --check exit codes, the --today stamp on the "checked" date and the
 * pins-them-at sentence it must never touch. The committed page is left
 * alone; the lead runs the real regen.
 */

function castVerRoot(): string
{
    return dirname(__DIR__, 2);
}

function castVerTempDir(): string
{
    $dir = sys_get_temp_dir().'/cast-versions-'.bin2hex(random_bytes(8));
    mkdir($dir, 0755, true);

    return $dir;
}

function castVerRemoveDir(string $dir): void
{
    if (! is_dir($dir)) {
        return;
    }
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST,
    );
    foreach ($iterator as $item) {
        $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
    }
    rmdir($dir);
}

/** Copy the front page and the README into a temp dir the tool may rewrite. */
function castVerStage(): string
{
    $dir = castVerTempDir();
    copy(castVerRoot().'/site/index.html', $dir.'/index.html');
    copy(castVerRoot().'/README.md', $dir.'/README.md');

    return $dir;
}

/**
 * Stage the named part's row in the staged copy to show $version and carry
 * $stamp, whatever the committed page says. Lets a test stage a row state the
 * committed page no longer carries (Parity's 0.x Pilot row, since 1.0.0).
 * Callbacks build the replacement, so a version like 0.2.0 can never be read
 * as a $10 group reference; the row is read back and the test fails when it
 * is not staged whole.
 */
function castVerStageRow(string $dir, string $part, string $version, string $stamp): void
{
    $path = $dir.'/index.html';
    $html = (string) file_get_contents($path);
    $new = (string) preg_replace_callback(
        '#<li class="joint[^"]*"[^>]*>.*?</li>#s',
        static function (array $m) use ($part, $version, $stamp): string {
            if (preg_match('#<h3 class="joint__name">\s*([^<]+?)\s*</h3>#', $m[0], $name) !== 1 || trim($name[1]) !== $part) {
                return $m[0];
            }
            $row = (string) preg_replace_callback(
                '#<p class="joint__rel"><span class="wsu-sr-only">Release </span>[^<]+</p>#',
                static fn (): string => '<p class="joint__rel"><span class="wsu-sr-only">Release </span>'.$version.'</p>',
                $m[0],
                1
            );

            return (string) preg_replace_callback(
                '#<p class="joint__stamp[^"]*"><span class="wsu-sr-only">Inspection: </span>[^<]+</p>#',
                static fn (): string => $stamp,
                $row,
                1
            );
        },
        $html
    );
    file_put_contents($path, $new);

    $staged = (string) file_get_contents($path);
    $rows = [];
    preg_match_all('#<li class="joint[^"]*"[^>]*>(.*?)</li>#s', $staged, $matches);
    foreach ($matches[1] as $row) {
        if (preg_match('#<h3 class="joint__name">\s*([^<]+?)\s*</h3>#', $row, $name) === 1 && trim($name[1]) === $part) {
            $rows[] = $row;
        }
    }
    expect(count($rows))->toBe(1, 'the staged page does not hold exactly one '.$part.' row');
    expect(preg_match('#<p class="joint__rel"><span class="wsu-sr-only">Release </span>([^<]+)</p>#', $rows[0], $label))
        ->toBe(1, 'the staged '.$part.' row has no whole release label');
    expect($label[1])->toBe($version, 'the staged '.$part.' row shows '.$label[1].' instead of '.$version);
    expect(castVerLogStamps($staged)[$part] ?? null)->toBe($stamp, 'the staged '.$part.' row lost its stamp');
}

function castVerTags(): array
{
    $tags = json_decode((string) file_get_contents(castVerRoot().'/tests/fixtures/cast-tags.json'), true);
    expect(is_array($tags))->toBeTrue('the fixture tags file must decode to a JSON object');

    return $tags;
}

function castVerRun(string $dir, array $extra = [], ?string $tagsFile = null): array
{
    $args = array_merge(
        ['--tags', $tagsFile ?? castVerRoot().'/tests/fixtures/cast-tags.json', '--site', $dir.'/index.html', '--readme', $dir.'/README.md'],
        $extra,
    );
    $command = PHP_BINARY.' '.escapeshellarg(castVerRoot().'/bin/cast-versions.php').' '.implode(' ', array_map('escapeshellarg', $args)).' 2>&1';
    exec($command, $output, $code);

    return [$code, implode("\n", $output)];
}

function castVerLogRows(string $html): array
{
    $rows = [];
    preg_match_all('#<li class="joint[^"]*"[^>]*>(.*?)</li>#s', $html, $matches);
    foreach ($matches[1] as $row) {
        if (preg_match('#<h3 class="joint__name">\s*([^<]+?)\s*</h3>#', $row, $name) === 1
            && preg_match('#<p class="joint__rel"><span class="wsu-sr-only">Release </span>([^<]+)</p>#', $row, $version) === 1) {
            $rows[trim($name[1])] = $version[1];
        }
    }

    return $rows;
}

function castVerCastCards(string $html): array
{
    $cards = [];
    preg_match_all('#<article class="cast-card[^"]*"[^>]*>(.*?)</article>#s', $html, $matches);
    foreach ($matches[1] as $card) {
        if (preg_match('#<a class="cast-card__link"[^>]*>\s*([^<]+?)\s*</a>#', $card, $name) === 1
            && preg_match('#<span class="chip chip--version">([^<]+)</span>#', $card, $version) === 1) {
            $cards[trim($name[1])] = $version[1];
        }
    }

    return $cards;
}

function castVerLogStamps(string $html): array
{
    $stamps = [];
    preg_match_all('#<li class="joint[^"]*"[^>]*>(.*?)</li>#s', $html, $matches);
    foreach ($matches[1] as $row) {
        if (preg_match('#<h3 class="joint__name">\s*([^<]+?)\s*</h3>#', $row, $name) === 1
            && preg_match('#<p class="joint__stamp[^"]*"><span class="wsu-sr-only">Inspection: </span>[^<]+</p>#', $row, $stamp) === 1) {
            $stamps[trim($name[1])] = $stamp[0];
        }
    }

    return $stamps;
}

function castVerFinePrintDate(string $html): ?string
{
    if (preg_match('#checked on ([A-Z][a-z]+ \d{1,2}, \d{4})\.#', $html, $match) !== 1) {
        return null;
    }

    return $match[1];
}

/**
 * The day after the committed page's fine-print date, in the two spellings
 * the tool writes: `F j, Y` for the page and `Y-m-d` for --today. It never
 * equals the committed date, so an assertion on it proves the move (or its
 * absence) no matter when the suite runs.
 *
 * @return array{0: string, 1: string}
 */
function castVerNextCheckedDate(): array
{
    $date = castVerFinePrintDate((string) file_get_contents(castVerRoot().'/site/index.html'));
    expect($date)->not->toBeNull('the committed front page has no fine-print checked date');
    $next = (new DateTimeImmutable($date, new DateTimeZone('UTC')))->modify('+1 day');

    return [$next->format('F j, Y'), $next->format('Y-m-d')];
}

it('rewrites the weld log, the cast cards and the README list from the tags', function (): void {
    $dir = castVerStage();
    $tags = castVerTags();

    try {
        [$code, $output] = castVerRun($dir);
        expect($code)->toBe(0, $output);

        $html = (string) file_get_contents($dir.'/index.html');
        foreach ($tags as $name => $version) {
            expect(castVerLogRows($html)[$name] ?? null)->toBe($version, $name.': the weld log still does not show '.$version);
        }
        foreach ($tags as $name => $version) {
            expect(castVerCastCards($html)[$name] ?? null)->toBe($version, $name.': the cast card still does not show '.$version);
        }

        $readme = (string) file_get_contents($dir.'/README.md');
        expect(preg_match('#\*\*Current versions\*\* \(checked [0-9]{4}-[0-9]{2}-[0-9]{2}\): (.+?)\. These are the latest releases#', $readme, $list))
            ->toBe(1, 'the README "Current versions" list is gone');
        $shown = [];
        foreach (explode(', ', $list[1]) as $pair) {
            [$name, $version] = array_pad(explode(' ', $pair, 2), 2, '');
            $shown[$name] = $version;
        }
        // Every part the list names must now show its fixture tag; parts the
        // list does not name (Sourdough, Booster, Rollcall, Drawbridge) stay out.
        expect(count($shown))->toBeGreaterThan(0);
        foreach ($shown as $name => $version) {
            expect($version)->toBe($tags[$name], $name.': the README list still does not show '.$tags[$name]);
        }

        // WELD's own row is the docs builder's (data-docs-version), not this
        // tool's: whatever release the page shows, the run leaves it as it was.
        expect(preg_match('#<span data-docs-version>(\d+\.\d+\.\d+)</span>#', (string) file_get_contents(castVerRoot().'/site/index.html'), $own))
            ->toBe(1, 'the committed front page has no data-docs-version label');
        expect($html)->toContain('<span data-docs-version>'.$own[1].'</span>');
    } finally {
        castVerRemoveDir($dir);
    }
});

it('is idempotent: a second run changes nothing', function (): void {
    $dir = castVerStage();

    try {
        [$firstCode, $firstOutput] = castVerRun($dir);
        expect($firstCode)->toBe(0, $firstOutput);
        $afterFirst = [md5_file($dir.'/index.html'), md5_file($dir.'/README.md')];

        [$secondCode, $secondOutput] = castVerRun($dir);
        expect($secondCode)->toBe(0, $secondOutput);
        expect([md5_file($dir.'/index.html'), md5_file($dir.'/README.md')])->toBe($afterFirst, 'the second run rewrote the files');
        expect($secondOutput)->toContain('nothing to update');
    } finally {
        castVerRemoveDir($dir);
    }
});

it('exits 1 from --check while the labels are stale, listing each stale label', function (): void {
    $dir = castVerStage();
    $tags = castVerTags();

    try {
        [$code, $output] = castVerRun($dir, ['--check']);
        expect($code)->toBe(1, $output);
        // Each name must stay stale: the fixture disagrees with the committed page for it.
        foreach (['CREED', 'PROCTOR', 'Pinstripe', 'SESAME'] as $name) {
            expect($output)->toContain($name.': shown ');
            expect($output)->toContain($tags[$name]);
        }
        // --check writes nothing.
        expect(md5_file($dir.'/index.html'))->toBe(md5_file(castVerRoot().'/site/index.html'));
        expect(md5_file($dir.'/README.md'))->toBe(md5_file(castVerRoot().'/README.md'));
    } finally {
        castVerRemoveDir($dir);
    }
});

it('exits 0 from --check once the rewrite has caught the labels up', function (): void {
    $dir = castVerStage();

    try {
        [$firstCode] = castVerRun($dir);
        expect($firstCode)->toBe(0);

        [$code, $output] = castVerRun($dir, ['--check']);
        expect($code)->toBe(0, $output);
    } finally {
        castVerRemoveDir($dir);
    }
});

it('never touches the pins-them-at sentence or the README pinning note', function (): void {
    $dir = castVerStage();

    try {
        [$code, $output] = castVerRun($dir);
        expect($code)->toBe(0, $output);

        $html = (string) file_get_contents($dir.'/index.html');
        $readme = (string) file_get_contents($dir.'/README.md');

        expect($html)->toContain("WELD's pipeline pins them at 0.15.0 for the tests on PHP 8.3, 8.4, 8.5 and 8.6");
        expect($readme)->toContain('These are the latest releases, not what this repo pins: CI and `deploy/.squire.json` hold those.');
    } finally {
        castVerRemoveDir($dir);
    }
});

it('stamps the checked date from --today when it rewrites a label', function (): void {
    $dir = castVerStage();
    $tags = castVerTags();
    [, $nextIso] = castVerNextCheckedDate();

    try {
        [$code, $output] = castVerRun($dir, ['--today', $nextIso]);
        expect($code)->toBe(0, $output);

        $readme = (string) file_get_contents($dir.'/README.md');
        expect($readme)->toContain('**Current versions** (checked '.$nextIso.'): ');
        expect(preg_match('#\*\*Current versions\*\* \(checked [0-9]{4}-[0-9]{2}-[0-9]{2}\): (.+?)\. These are the latest releases#', $readme, $list))
            ->toBe(1, 'the README "Current versions" list is gone');
        foreach (explode(', ', $list[1]) as $pair) {
            [$name, $version] = array_pad(explode(' ', $pair, 2), 2, '');
            expect($version)->toBe($tags[$name], $name.': the README list still does not show '.$tags[$name]);
        }
    } finally {
        castVerRemoveDir($dir);
    }
});

it('leaves the README byte-identical, old date kept, when no label changes', function (): void {
    $dir = castVerStage();
    [, $nextIso] = castVerNextCheckedDate();

    try {
        // The current fixture matches the committed page, so nothing may move.
        [$code, $output] = castVerRun($dir, ['--today', $nextIso], castVerRoot().'/tests/fixtures/cast-tags-current.json');
        expect($code)->toBe(0, $output);
        expect($output)->toContain('nothing to update');
        expect(file_get_contents($dir.'/README.md'))->toBe((string) file_get_contents(castVerRoot().'/README.md'));
        expect(file_get_contents($dir.'/index.html'))->toBe((string) file_get_contents(castVerRoot().'/site/index.html'));
    } finally {
        castVerRemoveDir($dir);
    }
});

it('refuses a --today value that is not a real YYYY-MM-DD date', function (): void {
    $dir = castVerStage();

    try {
        [$code, $output] = castVerRun($dir, ['--today', '2026-13-40']);
        expect($code)->toBe(2, $output);
        expect($output)->toContain('Usage: php bin/cast-versions.php');
        // The usage error happens before any file is read or written.
        expect(md5_file($dir.'/index.html'))->toBe(md5_file(castVerRoot().'/site/index.html'));
        expect(md5_file($dir.'/README.md'))->toBe(md5_file(castVerRoot().'/README.md'));
    } finally {
        castVerRemoveDir($dir);
    }
});

it('stamps a row at 1.0 or later Stable: a 1.0.0 row flips In use to Stable', function (): void {
    $dir = castVerStage();
    $stable = '<p class="joint__stamp joint__stamp--stable"><span class="wsu-sr-only">Inspection: </span>Stable</p>';

    try {
        [$code, $output] = castVerRun($dir);
        expect($code)->toBe(0, $output);

        $stamps = castVerLogStamps((string) file_get_contents($dir.'/index.html'));
        expect($stamps['SESAME'])->toBe($stable, 'SESAME 1.0.0 still reads In use');
        // Rows already at 1.0 or later keep the stamp they earned.
        expect($stamps['WayneUI'])->toBe($stable);
        expect($stamps['HELMET'])->toBe($stable);
        expect($stamps['Booster'])->toBe($stable);
        expect($stamps['Rollcall'])->toBe($stable);
    } finally {
        castVerRemoveDir($dir);
    }
});

it('leaves a 0.x row alone: In use stays In use and Pilot stays Pilot', function (): void {
    $dir = castVerStage();
    $tags = castVerTags();
    $inUse = '<p class="joint__stamp"><span class="wsu-sr-only">Inspection: </span>In use</p>';
    $pilot = '<p class="joint__stamp joint__stamp--pilot"><span class="wsu-sr-only">Inspection: </span>Pilot</p>';

    try {
        // The committed page names Parity at 1.0.0, so stage the 0.x Pilot row
        // this test is about; the run rewrites its label to the fixture tag.
        castVerStageRow($dir, 'Parity', '0.2.0', $pilot);

        [$code, $output] = castVerRun($dir);
        expect($code)->toBe(0, $output);

        $html = (string) file_get_contents($dir.'/index.html');
        // The run must have processed the staged row, not skipped it.
        expect(castVerLogRows($html)['Parity'])->toBe($tags['Parity'], 'the run left the staged Parity label alone');
        $stamps = castVerLogStamps($html);
        expect($stamps['CREED'])->toBe($inUse, 'CREED 0.1.15 lost its In use stamp');
        expect($stamps['Pinstripe'])->toBe($inUse);
        expect($stamps['Parity'])->toBe($pilot, 'Parity 0.2.1 lost its Pilot stamp');
        expect($stamps['Drawbridge'])->toBe($pilot);
    } finally {
        castVerRemoveDir($dir);
    }
});

it('takes a 0.x row marked Stable back to In use', function (): void {
    $dir = castVerStage();
    $inUse = '<p class="joint__stamp"><span class="wsu-sr-only">Inspection: </span>In use</p>';

    try {
        [$code, $output] = castVerRun($dir);
        expect($code)->toBe(0, $output);

        $stamps = castVerLogStamps((string) file_get_contents($dir.'/index.html'));
        expect($stamps['PROCTOR'])->toBe($inUse, 'PROCTOR 0.17.1 still reads Stable');
        expect($stamps['Sourdough'])->toBe($inUse, 'Sourdough 0.4.3 still reads Stable');
    } finally {
        castVerRemoveDir($dir);
    }
});

it('moves the fine-print checked date to --today when a stamp changes, and leaves it when nothing changes', function (): void {
    $dir = castVerStage();
    $quiet = castVerStage();
    [$nextLong, $nextIso] = castVerNextCheckedDate();
    $committedLong = castVerFinePrintDate((string) file_get_contents(castVerRoot().'/site/index.html'));

    try {
        [$code, $output] = castVerRun($dir, ['--today', $nextIso]);
        expect($code)->toBe(0, $output);
        expect(castVerFinePrintDate((string) file_get_contents($dir.'/index.html')))
            ->toBe($nextLong, 'the fine print did not move to --today');

        // The current fixture matches the committed page, so nothing may move.
        [$code, $output] = castVerRun($quiet, ['--today', $nextIso], castVerRoot().'/tests/fixtures/cast-tags-current.json');
        expect($code)->toBe(0, $output);
        expect(castVerFinePrintDate((string) file_get_contents($quiet.'/index.html')))
            ->toBe($committedLong, 'the fine print moved although nothing changed');
    } finally {
        castVerRemoveDir($dir);
        castVerRemoveDir($quiet);
    }
});

it('lists a stale stamp and the stale fine-print date from --check', function (): void {
    $dir = castVerStage();
    [$nextLong, $nextIso] = castVerNextCheckedDate();
    $committedLong = castVerFinePrintDate((string) file_get_contents(castVerRoot().'/site/index.html'));

    try {
        [$code, $output] = castVerRun($dir, ['--check', '--today', $nextIso]);
        expect($code)->toBe(1, $output);
        expect($output)->toContain('stale stamps');
        expect($output)->toContain('SESAME: shown In use, tag 1.0.0 (weld log)');
        expect($output)->toContain('PROCTOR: shown Stable, tag 0.17.1 (weld log)');
        expect($output)->toContain('Sourdough: shown Stable, tag 0.4.3 (weld log)');
        expect($output)->toContain('stale fine-print date');
        expect($output)->toContain('checked on '.$committedLong.', today '.$nextLong);
        // --check writes nothing.
        expect(md5_file($dir.'/index.html'))->toBe(md5_file(castVerRoot().'/site/index.html'));
        expect(md5_file($dir.'/README.md'))->toBe(md5_file(castVerRoot().'/README.md'));
    } finally {
        castVerRemoveDir($dir);
    }
});

it('leaves PEREGRINE out of its parts list on purpose, and says why', function (): void {
    $source = (string) file_get_contents(castVerRoot().'/bin/cast-versions.php');

    // An entry would spell out the repository address of a part that is
    // private until it releases (the public pages carry its name only).
    expect(preg_match('#const CAST_PARTS = \[(.*?)\];#s', $source, $parts))->toBe(1, 'CAST_PARTS is gone');
    expect(stripos($parts[1], 'peregrine'))->toBeFalse('CAST_PARTS names PEREGRINE before it releases');
    expect($source)->toContain('PEREGRINE is deliberately absent from CAST_PARTS.');
});

it('passes the tacked PEREGRINE row by, even when handed a PEREGRINE tag', function (): void {
    $dir = castVerStage();
    $tagsFile = $dir.'/peregrine-tags.json';
    file_put_contents($tagsFile, json_encode(['PEREGRINE' => '0.1.0']));

    try {
        [$code, $output] = castVerRun($dir, [], $tagsFile);
        expect($code)->toBe(0, $output);
        expect($output)->toContain('nothing to update');
        expect(file_get_contents($dir.'/index.html'))->toBe((string) file_get_contents(castVerRoot().'/site/index.html'));
        expect(file_get_contents($dir.'/README.md'))->toBe((string) file_get_contents(castVerRoot().'/README.md'));

        [$code, $output] = castVerRun($dir, ['--check'], $tagsFile);
        expect($code)->toBe(0, $output);
    } finally {
        castVerRemoveDir($dir);
    }
});

it('is idempotent about stamps: a second run with a fresh --today changes nothing', function (): void {
    $dir = castVerStage();
    [, $nextIso] = castVerNextCheckedDate();

    try {
        [$firstCode, $firstOutput] = castVerRun($dir);
        expect($firstCode)->toBe(0, $firstOutput);
        $afterFirst = [md5_file($dir.'/index.html'), md5_file($dir.'/README.md')];

        [$secondCode, $secondOutput] = castVerRun($dir, ['--today', $nextIso]);
        expect($secondCode)->toBe(0, $secondOutput);
        expect([md5_file($dir.'/index.html'), md5_file($dir.'/README.md')])->toBe($afterFirst, 'the second run rewrote the files');
        expect($secondOutput)->toContain('nothing to update');
    } finally {
        castVerRemoveDir($dir);
    }
});
