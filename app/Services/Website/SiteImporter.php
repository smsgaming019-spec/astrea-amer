<?php

namespace App\Services\Website;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use ZipArchive;

/**
 * Imports an uploaded website design (one .html file or a .zip with index.html and its static files).
 *
 * Safety rules:
 * - Files go to the PRIVATE disk only (never public/), under a random folder. Nothing is ever executed on
 *   the server: only listed static types are kept; server code (.php, .phtml, .htaccess, …) is skipped.
 * - Paths are normalised; "..", absolute paths, drive letters, symlinks and hidden files are rejected.
 * - Limits on file count, single file size and total unpacked size (zip-bomb protection).
 * - The design is later served only inside the sandbox (opaque origin, no platform cookies).
 *
 * Returns a report the editor shows: entry file, file count, missing local files, root-relative paths,
 * external dependencies, forms (cannot submit in the sandbox), ASTREA slots and link names found.
 */
class SiteImporter
{
    public const MAX_HTML_BYTES = 2 * 1024 * 1024;

    public const MAX_ZIP_FILES = 400;

    public const MAX_FILE_BYTES = 15 * 1024 * 1024;

    public const MAX_TOTAL_BYTES = 60 * 1024 * 1024;

    /** Static file types a design may contain. Everything else is skipped and reported. */
    public const ALLOWED = [
        'html', 'htm', 'css', 'js', 'mjs', 'json', 'map', 'txt', 'xml', 'webmanifest',
        'svg', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'avif', 'ico', 'bmp',
        'woff', 'woff2', 'ttf', 'otf', 'eot',
        'mp4', 'webm', 'mp3', 'ogg', 'wav', 'vtt', 'pdf',
    ];

    /** Kinds that would run on a server elsewhere. They are never stored, and the report says so. */
    public const SERVER_CODE = ['php', 'phtml', 'php3', 'php4', 'php5', 'php7', 'phar', 'phps', 'asp', 'aspx', 'jsp', 'cgi', 'pl', 'py', 'rb', 'sh', 'bat', 'cmd', 'exe', 'dll', 'so', 'htaccess', 'htpasswd', 'ini', 'env', 'shtml'];

    /** @return array{0: string, 1: ?string, 2: array} [entry path on the private disk, asset root or null, report] */
    public function importHtml(int $businessId, UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, ['html', 'htm'], true) || $file->getSize() > self::MAX_HTML_BYTES) {
            throw ValidationException::withMessages(['file' => __('website.upload.html_invalid')]);
        }
        $html = (string) file_get_contents($file->getRealPath());
        if (trim($html) === '' || ! mb_check_encoding($html, 'UTF-8') || stripos($html, '<') === false) {
            throw ValidationException::withMessages(['file' => __('website.upload.html_invalid')]);
        }

        $path = "pages/{$businessId}/".Str::uuid().'.html';
        Storage::disk('local')->put($path, $html);

        $report = $this->analyse($html, null) + ['kind' => 'html', 'file' => $this->cleanName($file->getClientOriginalName()), 'files' => 1, 'bytes' => strlen($html), 'skipped' => []];

        return [$path, null, $report];
    }

    /** @return array{0: string, 1: string, 2: array} */
    public function importZip(int $businessId, UploadedFile $file): array
    {
        $zip = new ZipArchive;
        if (strtolower($file->getClientOriginalExtension()) !== 'zip' || $zip->open($file->getRealPath()) !== true) {
            throw ValidationException::withMessages(['file' => __('website.upload.zip_invalid')]);
        }

        try {
            [$entries, $skipped] = $this->readEntries($zip);
            $prefix = $this->commonFolder(array_keys($entries));
            $files = [];
            foreach ($entries as $name => $index) {
                $files[substr($name, strlen($prefix))] = $index;
            }
            // Report skipped files with the same short paths as the kept ones.
            $skipped = array_map(fn ($x) => $prefix !== '' && str_starts_with($x['file'], $prefix) ? ['file' => substr($x['file'], strlen($prefix))] + $x : $x, $skipped);

            $entry = $this->findEntry(array_keys($files));
            if ($entry === null) {
                throw ValidationException::withMessages(['file' => __('website.upload.zip_no_index')]);
            }

            $root = "sites/{$businessId}/".Str::uuid();
            $total = 0;
            foreach ($files as $relative => $index) {
                $stream = $zip->getStream($zip->getNameIndex($index));
                $body = $stream === false ? false : stream_get_contents($stream, self::MAX_FILE_BYTES + 1);
                if ($body === false || strlen($body) > self::MAX_FILE_BYTES) {
                    $skipped[] = ['file' => $relative, 'reason' => 'too_large'];

                    continue;
                }
                $total += strlen($body);
                if ($total > self::MAX_TOTAL_BYTES) {
                    Storage::disk('local')->deleteDirectory($root);
                    throw ValidationException::withMessages(['file' => __('website.upload.zip_too_big')]);
                }
                Storage::disk('local')->put($root.'/'.$relative, $body);
            }
        } finally {
            $zip->close();
        }

        $html = (string) Storage::disk('local')->get($root.'/'.$entry);
        $report = $this->analyse($html, array_keys($files), dirname($entry) === '.' ? '' : dirname($entry).'/') + [
            'kind' => 'zip', 'file' => $this->cleanName($file->getClientOriginalName()), 'entry' => $entry,
            'files' => count($files), 'bytes' => $total, 'skipped' => $skipped,
        ];

        return [$root.'/'.$entry, $root, $report];
    }

    /**
     * What the design contains and what will not work, in plain terms for the editor.
     *
     * @param  list<string>|null  $files  files in the ZIP (null for a single HTML file)
     */
    public function analyse(string $html, ?array $files, string $base = ''): array
    {
        $refs = [];
        // Links people click (<a href>) are not files the page loads: leave them out of the file check.
        $loaded = preg_replace('/<a\b[^>]*>/i', '<a>', $html) ?? $html;
        if (preg_match_all('/\b(?:src|href|poster|data-src)\s*=\s*(["\'])(.*?)\1/is', $loaded, $m)) {
            $refs = $m[2];
        }
        if (preg_match_all('/url\(\s*(["\']?)([^"\')]+)\1\s*\)/i', $html, $m)) {
            $refs = array_merge($refs, $m[2]);
        }
        if (preg_match_all('/\bsrcset\s*=\s*(["\'])(.*?)\1/is', $html, $m)) {
            foreach ($m[2] as $set) {
                foreach (explode(',', $set) as $part) {
                    $refs[] = strtok(trim($part), ' ');
                }
            }
        }

        $missing = $rootRelative = $external = [];
        foreach (array_unique(array_filter(array_map('trim', $refs))) as $ref) {
            if (preg_match('#^(\#|mailto:|tel:|sms:|javascript:|data:|blob:|about:|whatsapp:)#i', $ref) || str_contains($ref, '{{')) {
                continue;
            }
            if (preg_match('#^(https?:)?//#i', $ref)) {
                $host = parse_url(str_starts_with($ref, '//') ? 'https:'.$ref : $ref, PHP_URL_HOST);
                if ($host) {
                    $external[] = strtolower($host);
                }

                continue;
            }
            if (str_starts_with($ref, '/')) {
                $rootRelative[] = $ref;

                continue;
            }
            $clean = $this->normalise($base.preg_replace('/[?#].*$/', '', $ref));
            if ($clean === null || $clean === '') {
                continue;
            }
            if ($files === null || ! in_array($clean, $files, true)) {
                $missing[] = $clean;
            }
        }

        preg_match_all('/\bdata-astrea-slot\s*=\s*(["\'])([a-z0-9_-]+)\1/i', $html, $slots);
        preg_match_all('/\bdata-astrea-link\s*=\s*(["\'])([a-z0-9_-]+)\1/i', $html, $links);
        $slotNames = array_map('strtolower', $slots[2]);

        return [
            'missing' => array_values(array_slice(array_unique($missing), 0, 50)),
            'root_relative' => array_values(array_slice(array_unique($rootRelative), 0, 20)),
            'external' => array_values(array_unique($external)),
            'forms' => preg_match_all('/<form\b/i', $html),
            'slots' => array_values(array_unique($slotNames)),
            'duplicate_slots' => array_values(array_unique(array_diff_assoc($slotNames, array_unique($slotNames)))),
            'links' => array_values(array_unique(array_map('strtolower', $links[2]))),
        ];
    }

    /** @return array{0: array<string,int>, 1: list<array{file: string, reason: string}>} */
    private function readEntries(ZipArchive $zip): array
    {
        if ($zip->numFiles > self::MAX_ZIP_FILES * 2) {
            throw ValidationException::withMessages(['file' => __('website.upload.zip_too_many', ['max' => self::MAX_ZIP_FILES])]);
        }

        $entries = [];
        $skipped = [];
        $declared = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $raw = (string) ($stat['name'] ?? '');
            if ($raw === '' || str_ends_with($raw, '/')) {
                continue; // folder
            }
            // Symlinks (unix mode S_IFLNK) are never followed or stored.
            if ($zip->getExternalAttributesIndex($i, $os, $attr) && $os === ZipArchive::OPSYS_UNIX && (($attr >> 16) & 0170000) === 0120000) {
                $skipped[] = ['file' => $this->cleanName($raw), 'reason' => 'link'];

                continue;
            }
            $name = $this->normalise($raw);
            if ($name === null) {
                throw ValidationException::withMessages(['file' => __('website.upload.zip_bad_path')]);
            }
            if (str_starts_with($name, '__MACOSX/') || preg_match('#(^|/)\.#', $name)) {
                continue; // OS metadata and hidden files
            }
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (in_array($ext, self::SERVER_CODE, true) || in_array(strtolower(basename($name)), ['.htaccess', 'web.config'], true)) {
                $skipped[] = ['file' => $name, 'reason' => 'server_code'];

                continue;
            }
            if (! in_array($ext, self::ALLOWED, true)) {
                $skipped[] = ['file' => $name, 'reason' => 'type'];

                continue;
            }
            $declared += (int) ($stat['size'] ?? 0);
            if ($declared > self::MAX_TOTAL_BYTES) {
                throw ValidationException::withMessages(['file' => __('website.upload.zip_too_big')]);
            }
            $entries[$name] = $i;
            if (count($entries) > self::MAX_ZIP_FILES) {
                throw ValidationException::withMessages(['file' => __('website.upload.zip_too_many', ['max' => self::MAX_ZIP_FILES])]);
            }
        }

        return [$entries, array_slice($skipped, 0, 50)];
    }

    /** "my-site/index.html", "my-site/css/a.css" → "my-site/" (a ZIP of a folder), otherwise "". */
    private function commonFolder(array $names): string
    {
        if ($names === []) {
            return '';
        }
        $first = explode('/', $names[0])[0].'/';
        foreach ($names as $name) {
            if (! str_starts_with($name, $first)) {
                return '';
            }
        }

        return $first;
    }

    private function findEntry(array $files): ?string
    {
        foreach (['index.html', 'index.htm'] as $candidate) {
            if (in_array($candidate, $files, true)) {
                return $candidate;
            }
        }
        $html = array_values(array_filter($files, fn ($f) => preg_match('/\.html?$/i', $f) && ! str_contains($f, '/')));

        return count($html) === 1 ? $html[0] : null;
    }

    /** A safe relative path, or null when the path tries to leave the design folder. */
    public function normalise(string $path): ?string
    {
        $path = str_replace('\\', '/', rawurldecode($path));
        if (str_contains($path, "\0") || preg_match('#^([a-z]:|/)#i', $path)) {
            return null;
        }
        $parts = [];
        foreach (explode('/', $path) as $part) {
            if ($part === '' || $part === '.') {
                continue;
            }
            if ($part === '..') {
                if ($parts === []) {
                    return null;
                }
                array_pop($parts);

                continue;
            }
            $parts[] = $part;
        }

        return implode('/', $parts);
    }

    private function cleanName(string $name): string
    {
        return Str::limit(preg_replace('/[^\pL\pN._ -]/u', '', $name) ?: 'upload', 120, '');
    }
}
