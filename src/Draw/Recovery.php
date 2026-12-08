<?php
declare(strict_types=1);

namespace App\Draw;

/**
 * Cópia de recuperação de cada resultado, cifrada com a chave do servidor (APP_KEY,
 * que fica fora do banco). Permite trocar a senha de quem a esqueceu sem refazer o sorteio.
 */
final class Recovery
{
    private const MIN_KEY = 32;

    public static function configured(): bool
    {
        return strlen((string) getenv('APP_KEY')) >= self::MIN_KEY;
    }

    private static function key(): string
    {
        if (!self::configured()) throw new \RuntimeException('Configure a APP_KEY (mínimo de ' . self::MIN_KEY . ' caracteres) no servidor.');
        return sodium_crypto_generichash((string) getenv('APP_KEY'), '', SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
    }

    public static function seal(int $giver, int $receiver): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        return $nonce . sodium_crypto_secretbox("$giver:$receiver", $nonce, self::key());
    }

    /** Devolve quem recebe, ou null se a chave mudou ou a cópia não é desse participante. */
    public static function open(string $sealed, int $giver): ?int
    {
        $n = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
        $plain = sodium_crypto_secretbox_open(substr($sealed, $n), substr($sealed, 0, $n), self::key());
        if ($plain === false) return null;
        [$g, $r] = explode(':', $plain);
        return (int) $g === $giver ? (int) $r : null;
    }
}
