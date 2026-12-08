<?php
declare(strict_types=1);

class Media
{
    public static function carImageUrl(?string $dbPath): string
    {
        $clean = trim((string) $dbPath);
        if ($clean !== '') {
            $fullDiskPath = __DIR__ . '/../../public/' . ltrim($clean, '/');
            if (is_file($fullDiskPath)) {
                return htmlspecialchars($clean);
            }
        }

        // SVG data URI fallback igaragaza ifoto y'imodoka nta 404 / broken image
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="320" height="180" viewBox="0 0 320 180">'
             . '<rect width="320" height="180" fill="#e2e8f0"/>'
             . '<rect x="55" y="88" width="210" height="44" rx="10" fill="#1b4965"/>'
             . '<polygon points="95,88 122,56 198,56 225,88" fill="#2a9d8f"/>'
             . '<circle cx="105" cy="134" r="16" fill="#102a43"/>'
             . '<circle cx="215" cy="134" r="16" fill="#102a43"/>'
             . '<text x="160" y="168" font-family="Arial,sans-serif" font-size="13" fill="#334e68" text-anchor="middle">CarWash Vehicle Photo</text>'
             . '</svg>';

        return 'data:image/svg+xml;charset=UTF-8,' . rawurlencode($svg);
    }
}