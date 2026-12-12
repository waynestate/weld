<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\FileMap;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * FileMap against inline fixtures, then the real map and its wiring into the
 * docs builder. Extends PHPUnit's own TestCase, not the framework one, because
 * the class under test is plain PHP. The real tree is matched by
 * `composer docs:check`, which runs bin/file-map.php through git; these tests
 * need no git, so they run in every php-test image.
 */
class FileMapTest extends TestCase
{
    private const MAP = <<<'JSON'
    {
        "entries": [
            { "path": "site/", "owner": "weld", "what": "The front page." },
            { "path": "site/docs/", "owner": "weld", "what": "The built docs." },
            { "path": "app/Models/User.php", "owner": "sourdough", "what": "The user model." },
            { "path": "app/", "owner": "app", "what": "The rest of the app." },
            { "path": "README.md", "owner": "weld", "what": "The front door." }
        ]
    }
    JSON;

    public function test_it_reads_the_entries_in_file_order(): void
    {
        $entries = FileMap::entries(self::MAP);

        $this->assertCount(5, $entries);
        $this->assertSame(['path' => 'site/', 'owner' => 'weld', 'what' => 'The front page.'], $entries[0]);
        $this->assertSame('README.md', $entries[4]['path']);
    }

    public function test_the_exact_path_beats_a_folder_and_the_deepest_folder_wins(): void
    {
        $entries = FileMap::entries(self::MAP);

        $this->assertSame('app/Models/User.php', FileMap::cover($entries, 'app/Models/User.php'));
        $this->assertSame('app/', FileMap::cover($entries, 'app/Models/Post.php'));
        $this->assertSame('site/docs/', FileMap::cover($entries, 'site/docs/index.html'));
        $this->assertSame('site/', FileMap::cover($entries, 'site/index.html'));
        $this->assertNull(FileMap::cover($entries, 'routes/web.php'));
        // A folder entry covers what is under it, never a file that only starts with the same letters.
        $this->assertNull(FileMap::cover($entries, 'site.md'));
    }

    public function test_it_builds_rows_by_owner_sorted_by_path(): void
    {
        $files = ['README.md', 'app/Http/Kernel.php', 'app/Models/User.php', 'site/docs/a.html', 'site/index.html', 'site/start/index.html'];

        $map = FileMap::build(FileMap::entries(self::MAP), $files);

        $this->assertSame([], $map['findings']);
        $this->assertSame(FileMap::OWNERS, array_keys($map['rows']));
        $this->assertSame([], $map['rows']['squire']);
        $this->assertSame(
            [
                ['path' => 'README.md', 'what' => 'The front door.'],
                ['path' => 'site/', 'what' => 'The front page. 2 files.'],
                ['path' => 'site/docs/', 'what' => 'The built docs. 1 file.'],
            ],
            $map['rows']['weld'],
        );
        $this->assertSame([['path' => 'app/', 'what' => 'The rest of the app. 1 file.']], $map['rows']['app']);
        $this->assertSame([['path' => 'app/Models/User.php', 'what' => 'The user model.']], $map['rows']['sourdough']);
    }

    public function test_a_file_with_no_entry_is_a_finding(): void
    {
        $map = FileMap::build(FileMap::entries(self::MAP), ['README.md', 'app/Models/User.php', 'app/x.php', 'site/a', 'site/docs/b', 'routes/web.php']);

        $this->assertSame(
            ['routes/web.php is in no entry of docs/file-map.json: add it, or a folder above it ending in /, then run composer docs.'],
            $map['findings'],
        );
    }

    public function test_an_entry_that_covers_no_file_is_a_finding(): void
    {
        // site/docs/ has its own entry, so a site/ with nothing else under it covers nothing.
        $map = FileMap::build(FileMap::entries(self::MAP), ['README.md', 'app/Models/User.php', 'app/x.php', 'site/docs/b']);

        $this->assertSame(['docs/file-map.json lists site/, which covers no file: fix the path or drop the entry.'], $map['findings']);
        $this->assertSame(['README.md', 'site/docs/'], array_column($map['rows']['weld'], 'path'));
    }

    public function test_it_marks_what_composer_create_project_leaves_out(): void
    {
        $files = ['README.md', 'app/Models/User.php', 'app/x.php', 'site/a', 'site/b', 'site/docs/c', 'site/docs/d'];
        $leftOut = ['README.md' => true, 'site/a' => true, 'site/docs/c' => true, 'site/docs/d' => true];

        $rows = FileMap::build(FileMap::entries(self::MAP), $files, $leftOut)['rows']['weld'];

        $this->assertSame('The front door. Clone only: `composer create-project` leaves it out.', $rows[0]['what']);
        $this->assertSame('The front page. 2 files. `composer create-project` leaves out 1 of them.', $rows[1]['what']);
        $this->assertSame('The built docs. 2 files. Clone only: `composer create-project` leaves them out.', $rows[2]['what']);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function malformedMaps(): array
    {
        return [
            'no entries list' => ['{"entries": {"a": 1}}', 'needs an "entries" list'],
            'not JSON' => ['{', 'needs an "entries" list'],
            'absolute path' => ['{"entries": [{"path": "/app/", "owner": "app", "what": "x"}]}', '"path" must be a relative path'],
            'dot dot' => ['{"entries": [{"path": "app/../x", "owner": "app", "what": "x"}]}', '"path" must be a relative path'],
            'backslash' => ['{"entries": [{"path": "app\\\\x.php", "owner": "app", "what": "x"}]}', '"path" must be a relative path'],
            'unknown owner' => ['{"entries": [{"path": "app/", "owner": "laravel", "what": "x"}]}', '"owner" must be one of sourdough, app, squire, preflight, weld'],
            'no line' => ['{"entries": [{"path": "app/", "owner": "app", "what": "  "}]}', '"what" needs one line'],
            'twice' => ['{"entries": [{"path": "app/", "owner": "app", "what": "x"}, {"path": "app/", "owner": "weld", "what": "y"}]}', 'app/ is listed twice'],
        ];
    }

    #[DataProvider('malformedMaps')]
    public function test_it_refuses_a_malformed_map(string $json, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        FileMap::entries($json);
    }

    public function test_the_real_map_is_well_formed_and_uses_every_owner(): void
    {
        $root = dirname(__DIR__, 2);
        $entries = FileMap::entries((string) file_get_contents($root.'/'.FileMap::SOURCE));

        $this->assertSame(FileMap::OWNERS, array_values(array_intersect(FileMap::OWNERS, array_unique(array_column($entries, 'owner')))));
        foreach ($entries as $entry) {
            $this->assertDoesNotMatchRegularExpression('/[\x{2013}\x{2014}]/u', $entry['what'], $entry['path'].' carries a dash the stack does not use');
            $this->assertStringNotContainsString('|', $entry['what'], $entry['path'].': a bar would split the table cell');
        }
    }

    public function test_the_docs_builder_fills_one_table_per_owner_on_the_file_map_page(): void
    {
        $root = dirname(__DIR__, 2);
        $docs = json_decode((string) file_get_contents($root.'/docs/docs.json'), true);
        $nav = (string) file_get_contents($root.'/docs/nav.json');
        $page = (string) file_get_contents($root.'/docs/reference/file-map.md');

        $this->assertIsArray($docs);
        foreach (FileMap::OWNERS as $owner) {
            $block = $docs['blocks']['file-map-'.$owner] ?? null;
            $this->assertIsArray($block, 'docs.json has no file-map-'.$owner.' block');
            $this->assertSame('json-table', $block['type']);
            $this->assertSame('php bin/file-map.php --owner '.$owner, $block['run']);
            $this->assertSame('rows', $block['path']);
            $this->assertSame(1, substr_count($page, '<!-- generated:file-map-'.$owner.' -->'), 'the page places file-map-'.$owner.' once');
        }
        $this->assertStringContainsString('"path": "reference/file-map"', $nav);
    }
}
