<?php
declare(strict_types=1);

namespace App\Participant;

use App\Names;

/** Regras para senhas novas de participantes. PINs antigos continuam valendo no login. */
final class Password
{
    public const MIN = 8;
    public const MAX = 64;

    private const COMMON = [
        'password', 'password1', 'senha123', 'senha1234', 'minhasenha', 'mudar123', 'abc12345', 'abcd1234',
        'qwerty123', '12341234', '11223344', '12121212', '123123123', 'amigooculto', 'amigosecreto',
        'feliznatal', 'natal2025', 'natal2026', 'natal2027', 'papainoel',
    ];

    private const SEQUENCES = [
        '012345678901234567890123456789', '987654321098765432109876543210',
        'abcdefghijklmnopqrstuvwxyz', 'zyxwvutsrqponmlkjihgfedcba', 'qwertyuiop', 'asdfghjkl',
    ];

    /** Devolve a mensagem de erro, ou null se a senha é aceitável. */
    public static function validate(string $password, string $name): ?string
    {
        $len = mb_strlen($password);
        if ($len < self::MIN || $len > self::MAX) {
            return 'A senha precisa ter de ' . self::MIN . ' a ' . self::MAX . ' caracteres.';
        }
        $p = mb_strtolower($password);
        $weak = preg_match('/^(.)\1*$/u', $p) === 1 || in_array($p, self::COMMON, true);
        foreach (self::SEQUENCES as $s) $weak = $weak || str_contains($s, $p);
        if ($weak) return 'Essa senha é fácil de adivinhar. Escolha outra.';

        $compact = str_replace(' ', '', Names::key($password));
        $full = str_replace(' ', '', Names::key($name));
        $first = explode(' ', Names::key($name))[0];
        foreach ([$full, $first] as $n) {
            if ($n !== '' && preg_match('/^' . preg_quote($n, '/') . '\d*$/u', $compact)) {
                return 'Não use o seu nome como senha.';
            }
        }
        return null;
    }
}
