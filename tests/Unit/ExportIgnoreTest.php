<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Composer's export-ignore patterns are relative to the repository root only
 * when they start with a slash. Without it, git archive and composer
 * create-project drop every README.md in the tree, including the one Squire
 * ships under deploy/.squire/fallback/patches/php8.6/.
 */
class ExportIgnoreTest extends TestCase
{
    public function test_every_export_ignore_pattern_is_anchored_to_the_root(): void
    {
        $patterns = $this->exportIgnorePatterns();

        $this->assertNotEmpty($patterns, '.gitattributes names no export-ignore patterns');

        foreach ($patterns as $pattern) {
            $this->assertStringStartsWith(
                '/',
                $pattern,
                'export-ignore pattern '.$pattern.' is not anchored to the root; prefix it with /',
            );
        }
    }

    public function test_the_root_readme_and_changelog_are_ignored(): void
    {
        $patterns = $this->exportIgnorePatterns();

        $this->assertContains('/README.md', $patterns, '.gitattributes does not ignore /README.md');
        $this->assertContains('/CHANGELOG.md', $patterns, '.gitattributes does not ignore /CHANGELOG.md');
    }

    public function test_the_squire_php_8_6_fallback_readme_still_ships(): void
    {
        $this->assertFileExists(
            $this->root().'/deploy/.squire/fallback/patches/php8.6/README.md',
            'deploy/.squire/fallback/patches/php8.6/README.md is missing from the repo',
        );
    }

    private function root(): string
    {
        return dirname(__DIR__, 2);
    }

    /**
     * @return array<int, string>
     */
    private function exportIgnorePatterns(): array
    {
        $attributes = $this->root().'/.gitattributes';
        $this->assertFileExists($attributes, '.gitattributes is missing from the repo root');
        $raw = (string) file_get_contents($attributes);
        $lines = explode("\n", str_replace("\r\n", "\n", $raw));
        $patterns = [];

        foreach ($lines as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            if (! str_contains($line, 'export-ignore')) {
                continue;
            }

            $parts = preg_split('/\s+/', $line) ?: [];
            $pattern = $parts[0] ?? '';

            if ($pattern !== '') {
                $patterns[] = $pattern;
            }
        }

        return $patterns;
    }
}
