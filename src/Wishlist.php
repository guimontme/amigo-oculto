<?php
declare(strict_types=1);

namespace App;

final class Wishlist
{
    public const MAX_LINKS = 5;

    /** Itens com seus links. */
    public static function forParticipant(int $pid): array
    {
        $items = Db::all("SELECT * FROM wishlist_items WHERE participant_id = ?
                          ORDER BY FIELD(priority,'alta','media','baixa'), id", [$pid]);
        foreach ($items as &$it) {
            $it['links'] = array_column(Db::all('SELECT url FROM wishlist_links WHERE item_id = ? ORDER BY id', [$it['id']]), 'url');
        }
        return $items;
    }

    /** Extrai URLs http/https válidas (uma por linha). */
    public static function parseLinks(string $text): array
    {
        $out = [];
        foreach (preg_split('/\R/', $text) as $line) {
            $line = trim($line);
            if ($line === '') continue;
            if (!preg_match('#^https?://#i', $line)) $line = 'https://' . $line;
            $scheme = strtolower((string) parse_url($line, PHP_URL_SCHEME));
            if (filter_var($line, FILTER_VALIDATE_URL) && in_array($scheme, ['http', 'https'], true) && strlen($line) <= 2000) {
                $out[] = $line;
            }
        }
        return array_slice(array_values(array_unique($out)), 0, self::MAX_LINKS);
    }

    public static function saveLinks(int $itemId, array $urls): void
    {
        Db::exec('DELETE FROM wishlist_links WHERE item_id = ?', [$itemId]);
        foreach ($urls as $u) Db::exec('INSERT INTO wishlist_links (item_id, url) VALUES (?, ?)', [$itemId, $u]);
    }
}
