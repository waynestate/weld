<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

/**
 * The file map: every file a new WELD app gets, who owns it and what it is for.
 *
 * docs/file-map.json holds the entries, each a path (a file, or a folder
 * ending in /), an owner and one line. build() matches the files git tracks
 * against them: a file belongs to the entry with its exact path, else to the
 * deepest folder entry above it. A file no entry covers, and an entry that
 * covers no file, are findings, so the map cannot fall behind the tree in
 * either direction. bin/file-map.php feeds it the files and the docs builder
 * turns its rows into the tables on docs/reference/file-map.md.
 *
 * Plain PHP with no framework calls, like PracticesSync: the unit tests run
 * it against inline fixtures. A map of the bead, joint by joint.
 */
final class FileMap
{
    /** The owners, in the order the page lists them. */
    public const OWNERS = ['sourdough', 'app', 'squire', 'preflight', 'weld'];

    /** Where the entries live, for the messages. */
    public const SOURCE = 'docs/file-map.json';

    /**
     * The entries from the map's JSON, in file order, each one checked.
     *
     * @return list<array{path: string, owner: string, what: string}>
     *
     * @throws InvalidArgumentException when the JSON or an entry is malformed
     */
    public static function entries(string $json): array
    {
        $data = json_decode($json, true);
        if (! is_array($data) || ! isset($data['entries']) || ! is_array($data['entries']) || ! array_is_list($data['entries'])) {
            throw new InvalidArgumentException(self::SOURCE.' needs an "entries" list.');
        }

        $out = [];
        $seen = [];
        foreach ($data['entries'] as $index => $entry) {
            $where = self::SOURCE.' entry '.($index + 1);
            if (! is_array($entry)) {
                throw new InvalidArgumentException($where.' is not an object.');
            }
            $path = $entry['path'] ?? null;
            $owner = $entry['owner'] ?? null;
            $what = $entry['what'] ?? null;
            if (! is_string($path) || ! self::validPath($path)) {
                throw new InvalidArgumentException($where.': "path" must be a relative path with forward slashes; a folder ends in /.');
            }
            if (! is_string($owner) || ! in_array($owner, self::OWNERS, true)) {
                throw new InvalidArgumentException($where.' ('.$path.'): "owner" must be one of '.implode(', ', self::OWNERS).'.');
            }
            if (! is_string($what) || trim($what) === '') {
                throw new InvalidArgumentException($where.' ('.$path.'): "what" needs one line saying what it is for.');
            }
            if (isset($seen[$path])) {
                throw new InvalidArgumentException($where.': '.$path.' is listed twice.');
            }
            $seen[$path] = true;
            $out[] = ['path' => $path, 'owner' => $owner, 'what' => trim($what)];
        }

        return $out;
    }

    /**
     * The entry path that covers a file: the file's own entry, else the
     * deepest folder entry above it, else null.
     *
     * @param  list<array{path: string, owner: string, what: string}>  $entries
     */
    public static function cover(array $entries, string $file): ?string
    {
        $best = null;
        foreach ($entries as $entry) {
            $path = $entry['path'];
            if ($path === $file) {
                return $path;
            }
            if (str_ends_with($path, '/') && str_starts_with($file, $path) && ($best === null || strlen($path) > strlen($best))) {
                $best = $path;
            }
        }

        return $best;
    }

    /**
     * The page's rows, by owner and sorted by path, and the findings that
     * keep the map honest.
     *
     * @param  list<array{path: string, owner: string, what: string}>  $entries
     * @param  list<string>  $files  every file git tracks, relative, with forward slashes
     * @param  array<string, true>  $leftOut  the files `composer create-project` leaves out
     * @return array{rows: array<string, list<array{path: string, what: string}>>, findings: list<string>}
     */
    public static function build(array $entries, array $files, array $leftOut = []): array
    {
        $covered = [];
        $findings = [];
        foreach ($files as $file) {
            $path = self::cover($entries, $file);
            if ($path === null) {
                $findings[] = $file.' is in no entry of '.self::SOURCE.': add it, or a folder above it ending in /, then run composer docs.';

                continue;
            }
            $covered[$path][] = $file;
        }

        $rows = array_fill_keys(self::OWNERS, []);
        foreach ($entries as $entry) {
            $mine = $covered[$entry['path']] ?? [];
            if ($mine === []) {
                $findings[] = self::SOURCE.' lists '.$entry['path'].', which covers no file: fix the path or drop the entry.';

                continue;
            }
            $rows[$entry['owner']][] = ['path' => $entry['path'], 'what' => self::what($entry, $mine, $leftOut)];
        }
        foreach ($rows as $owner => $list) {
            usort($list, fn (array $a, array $b): int => strcasecmp($a['path'], $b['path']) ?: strcmp($a['path'], $b['path']));
            $rows[$owner] = $list;
        }

        return ['rows' => $rows, 'findings' => $findings];
    }

    /**
     * One row's text: the entry's line, the file count for a folder, and a
     * note when `composer create-project` leaves some or all of it out.
     *
     * @param  array{path: string, owner: string, what: string}  $entry
     * @param  list<string>  $files
     * @param  array<string, true>  $leftOut
     */
    private static function what(array $entry, array $files, array $leftOut): string
    {
        $text = $entry['what'];
        $count = count($files);
        $out = count(array_filter($files, fn (string $file): bool => isset($leftOut[$file])));
        $folder = str_ends_with($entry['path'], '/');

        if ($folder) {
            $text .= ' '.($count === 1 ? '1 file.' : $count.' files.');
        }
        if ($out === $count) {
            $text .= $folder
                ? ' Clone only: `composer create-project` leaves them out.'
                : ' Clone only: `composer create-project` leaves it out.';
        } elseif ($out > 0) {
            $text .= ' `composer create-project` leaves out '.$out.' of them.';
        }

        return $text;
    }

    /** A relative path with forward slashes and no empty, . or .. part; a folder ends in /. */
    private static function validPath(string $path): bool
    {
        if ($path === '' || str_starts_with($path, '/') || str_contains($path, '\\')) {
            return false;
        }
        foreach (explode('/', str_ends_with($path, '/') ? substr($path, 0, -1) : $path) as $part) {
            if ($part === '' || $part === '.' || $part === '..') {
                return false;
            }
        }

        return true;
    }
}
