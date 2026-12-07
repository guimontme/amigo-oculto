<?php
declare(strict_types=1);

namespace App\Admin;

use App\Names;

/** Lê a lista de cadastro em lote: uma pessoa por linha, "Nome, email". */
final class BulkParser
{
    public const MAX_LINES = 100;

    public static function validEmail(string $email): bool
    {
        return strlen($email) <= 190 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * @param string[] $existingNames nomes já cadastrados
     * @param string[] $existingEmails e-mails já cadastrados
     * @return array{ok: list<array{0:string,1:string}>, skipped: list<string>}
     */
    public static function parse(string $text, array $existingNames, array $existingEmails = []): array
    {
        $seen = array_fill_keys(array_map([Names::class, 'key'], $existingNames), true);
        $emails = array_fill_keys(array_map('mb_strtolower', $existingEmails), true);
        $ok = [];
        $skipped = [];
        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', $text)), fn($l) => $l !== ''));
        foreach (array_slice($lines, 0, self::MAX_LINES) as $line) {
            $parts = preg_split('/[,;\t]/', $line, 2);
            $name = Names::clean($parts[0]);
            $email = mb_strtolower(trim($parts[1] ?? '', " \t,;"));
            $label = mb_strimwidth($line, 0, 60, '…');
            if ($name === '' || mb_strlen($name) > 120) {
                $skipped[] = "$label (nome inválido)";
            } elseif ($email === '') {
                $skipped[] = "$label (falta o e-mail)";
            } elseif (!self::validEmail($email)) {
                $skipped[] = "$label (e-mail inválido)";
            } elseif (isset($seen[Names::key($name)])) {
                $skipped[] = "$label (nome repetido)";
            } elseif (isset($emails[$email])) {
                $skipped[] = "$label (e-mail repetido)";
            } else {
                $seen[Names::key($name)] = true;
                $emails[$email] = true;
                $ok[] = [$name, $email];
            }
        }
        if (count($lines) > self::MAX_LINES) {
            $skipped[] = (count($lines) - self::MAX_LINES) . ' linha(s) além do limite de ' . self::MAX_LINES;
        }
        return ['ok' => $ok, 'skipped' => $skipped];
    }
}
