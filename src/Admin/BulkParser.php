<?php
declare(strict_types=1);

namespace App\Admin;

use App\Names;

/** Lê a lista de cadastro em lote: uma pessoa por linha, "Nome" ou "Nome, email". */
final class BulkParser
{
    public const MAX_LINES = 100;

    /**
     * @param string[] $existingNames nomes já cadastrados
     * @return array{ok: list<array{0:string,1:?string}>, skipped: list<string>}
     */
    public static function parse(string $text, array $existingNames): array
    {
        $seen = array_fill_keys(array_map([Names::class, 'key'], $existingNames), true);
        $ok = [];
        $skipped = [];
        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', $text)), fn($l) => $l !== ''));
        foreach (array_slice($lines, 0, self::MAX_LINES) as $line) {
            $parts = preg_split('/[,;\t]/', $line, 2);
            $name = Names::clean($parts[0]);
            $email = trim($parts[1] ?? '', " \t,;");
            $label = mb_strimwidth($line, 0, 60, '…');
            if ($name === '' || mb_strlen($name) > 120) {
                $skipped[] = "$label (nome inválido)";
            } elseif ($email !== '' && (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
                $skipped[] = "$label (e-mail inválido)";
            } elseif (isset($seen[Names::key($name)])) {
                $skipped[] = "$label (nome repetido)";
            } else {
                $seen[Names::key($name)] = true;
                $ok[] = [$name, $email ?: null];
            }
        }
        if (count($lines) > self::MAX_LINES) {
            $skipped[] = (count($lines) - self::MAX_LINES) . ' linha(s) além do limite de ' . self::MAX_LINES;
        }
        return ['ok' => $ok, 'skipped' => $skipped];
    }
}
