<?php

declare(strict_types=1);

/*
 * getting-access.php: the "Getting access" block is the stack's single
 * source of truth in docs/getting-access.md, repeated word for word in the
 * READMEs of the stack repos. These tests run the tool against a repo copy
 * staged in a temp dir (the committed file is left alone): a clean check,
 * the drift exit code, the --write rewrite, a missing sibling skipped, a
 * marker-less sibling reported and left alone, and the usage errors.
 */

function gaRoot(): string
{
    return dirname(__DIR__, 2);
}

function gaTempDir(): string
{
    $dir = sys_get_temp_dir().'/getting-access-'.bin2hex(random_bytes(8));
    mkdir($dir, 0755, true);

    return $dir;
}

function gaRemoveDir(string $dir): void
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

/** The committed Getting access block, markers included, LF-normalised. */
function gaBlockText(): string
{
    $text = (string) file_get_contents(gaRoot().'/docs/getting-access.md');
    $start = strpos($text, '<!-- getting-access:start -->');
    $end = $start === false ? false : strpos($text, '<!-- getting-access:end -->', $start);
    expect($start !== false && $end !== false)
        ->toBeTrue('the committed docs/getting-access.md lost its getting-access markers');
    $lineBreak = strpos($text, "\n", $end);
    $stop = $lineBreak === false ? strlen($text) : $lineBreak;

    return str_replace("\r\n", "\n", substr($text, $start, $stop - $start));
}

/**
 * Stage a repo copy in a temp dir: docs/getting-access.md from the committed
 * file, and a README.md holding the block. With $drift, one line of the
 * block in the README is changed so the check has something to find.
 */
function gaStage(bool $drift = false): string
{
    $dir = gaTempDir();
    mkdir($dir.'/docs', 0755, true);
    copy(gaRoot().'/docs/getting-access.md', $dir.'/docs/getting-access.md');
    $readme = "# WELD\n\n".gaBlockText()."\n\nThe end.\n";
    if ($drift) {
        $readme = (string) str_replace('GlobalProtect', 'GlobalProtect VPN client', $readme);
    }
    file_put_contents($dir.'/README.md', $readme);

    return $dir;
}

/** Run the committed script with its working directory at $cwd. */
function gaRun(string $cwd, array $args): array
{
    $process = proc_open(
        array_merge([PHP_BINARY, gaRoot().'/bin/getting-access.php'], $args),
        [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        $cwd
    );
    expect(is_resource($process))->toBeTrue('could not start bin/getting-access.php');
    $output = (string) stream_get_contents($pipes[1]).(string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $code = proc_close($process);

    return [$code, $output];
}

it('passes when every README holds the block', function (): void {
    $dir = gaStage();

    try {
        [$code, $output] = gaRun($dir, ['--check']);
        expect($code)->toBe(0, $output);
        expect($output)->toContain('matches');
    } finally {
        gaRemoveDir($dir);
    }
});

it('exits 1 from --check when a README drifts, listing the file', function (): void {
    $dir = gaStage(drift: true);

    try {
        [$code, $output] = gaRun($dir, ['--check']);
        expect($code)->toBe(1, $output);
        expect($output)->toContain('README.md');
    } finally {
        gaRemoveDir($dir);
    }
});

it('rewrites a drifted README with --write, and --check passes after', function (): void {
    $dir = gaStage(drift: true);

    try {
        [$code, $output] = gaRun($dir, ['--write']);
        expect($code)->toBe(0, $output);
        expect((string) file_get_contents($dir.'/README.md'))
            ->toBe("# WELD\n\n".gaBlockText()."\n\nThe end.\n");

        [$code, $output] = gaRun($dir, ['--check']);
        expect($code)->toBe(0, $output);
    } finally {
        gaRemoveDir($dir);
    }
});

it('skips a missing sibling and stays clean', function (): void {
    $dir = gaStage();

    try {
        [$code, $output] = gaRun($dir, ['--check', '../no-such-sibling']);
        expect($code)->toBe(0, $output);
        expect($output)->toContain('skipped: ../no-such-sibling');
    } finally {
        gaRemoveDir($dir);
    }
});

it('reports a sibling README without markers, leaves it alone and exits 0 from --write', function (): void {
    $dir = gaStage();
    mkdir($dir.'/sibling', 0755, true);
    $bare = "# Sourdough\n\nNo block here.\n";
    file_put_contents($dir.'/sibling/README.md', $bare);

    try {
        [$code, $output] = gaRun($dir, ['--write', 'sibling']);
        expect($code)->toBe(0, $output);
        expect($output)->toContain('no markers: sibling/README.md');
        expect((string) file_get_contents($dir.'/sibling/README.md'))->toBe($bare);
    } finally {
        gaRemoveDir($dir);
    }
});

it('counts a marker-less sibling as drift from --check', function (): void {
    $dir = gaStage();
    mkdir($dir.'/sibling', 0755, true);
    file_put_contents($dir.'/sibling/README.md', "# Sourdough\n\nNo block here.\n");

    try {
        [$code, $output] = gaRun($dir, ['--check', 'sibling']);
        expect($code)->toBe(1, $output);
        expect($output)->toContain('sibling/README.md');
    } finally {
        gaRemoveDir($dir);
    }
});

it('exits 2 on a usage error', function (): void {
    $dir = gaStage();

    try {
        [$code, $output] = gaRun($dir, []);
        expect($code)->toBe(2, $output);

        [$code, $output] = gaRun($dir, ['--check', '--write']);
        expect($code)->toBe(2, $output);
    } finally {
        gaRemoveDir($dir);
    }
});
