<?php

// Who writes .mcp.json in WELD, and in which form. ADVISOR writes it
// (`advisor install --client=claude --write`); bin/weld.ps1 and bin/weld.sh
// never do, since `up` became a Parity pointer (D-087, held by
// LocalStackTest). Because this folder has a compose.yaml, ADVISOR picks its
// Docker form: the MCP client starts the server inside the app service, so a
// computer with no PHP of its own still gets a working advisor. The host form
// (`php vendor/bin/advisor mcp`) is what an AskWayne onboarding walk found
// failing on exactly that computer. These tests print the config without
// writing it, and hold the one thing WELD owns in that form: the service it
// names must exist here and carry PHP. A spark gap of one service name.

$root = dirname(__DIR__, 2);

/**
 * Run `php vendor/bin/advisor install` from the repository root without --write; return [exit code, the advisor
 * entry it prints, the raw output].
 *
 * @param  list<string>  $extra
 * @return array{0: int, 1: array<string, mixed>, 2: string}
 */
function weldAdvisorInstall(string $root, array $extra = []): array
{
    $argv = array_merge([PHP_BINARY, 'vendor/bin/advisor', 'install', '--client=claude', '--path='.$root], $extra);
    $process = proc_open($argv, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root);
    if (! is_resource($process)) {
        throw new RuntimeException('could not start vendor/bin/advisor');
    }
    $out = (string) stream_get_contents($pipes[1]);
    $err = (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $code = proc_close($process);

    // The first line is a comment naming the file; the rest is the JSON it would write.
    $json = implode("\n", array_filter(explode("\n", $out), fn (string $line): bool => ! str_starts_with($line, '#')));
    $config = json_decode($json, true);
    $entry = is_array($config) ? ($config['mcpServers']['advisor'] ?? []) : [];

    return [$code, is_array($entry) ? $entry : [], $out.$err];
}

it('writes the Docker form here, so the advisor starts inside the app service', function () use ($root) {
    [$code, $entry, $out] = weldAdvisorInstall($root);

    expect($code)->toBe(0, $out)
        ->and($entry['command'] ?? null)->toBe('docker', $out);

    $args = $entry['args'];
    expect(array_slice($args, 0, 2))->toBe(['compose', 'run'])
        ->and($args)->toContain('-T')
        ->and($args)->toContain('ADVISOR_ENABLED=1')
        ->and(array_slice($args, -3))->toBe(['php', 'vendor/bin/advisor', 'mcp']);
});

it('names a compose service that exists here and runs an image with PHP', function () use ($root) {
    [, $entry] = weldAdvisorInstall($root);
    $args = $entry['args'] ?? [];
    // The service is the argument just before the command: ... <service> php vendor/bin/advisor mcp.
    $service = $args[count($args) - 4] ?? '';

    $compose = (string) file_get_contents($root.'/compose.yaml');
    expect(preg_match('/^  '.preg_quote($service, '/').':\n(?<body>(?:    .*\n|\n)+)/m', $compose, $m))->toBe(1, 'compose.yaml has no "'.$service.'" service')
        // The Composer image is PHP plus Composer, the one CI and bin/weld test run.
        ->and($m['body'])->toMatch('/^    image: composer:\d/m');
});

it('still writes the host form on request, for a computer with PHP', function () use ($root) {
    [$code, $entry, $out] = weldAdvisorInstall($root, ['--runner=php']);

    expect($code)->toBe(0, $out)
        ->and($entry['command'] ?? null)->toBe('php')
        ->and($entry['args'] ?? null)->toBe(['vendor/bin/advisor', 'mcp']);
});
