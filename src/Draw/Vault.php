<?php
declare(strict_types=1);

namespace App\Draw;

/**
 * Criptografia do sorteio.
 *
 * Cada participante tem um par de chaves X25519. A chave secreta é guardada
 * cifrada com uma chave derivada (Argon2id) da senha dele. O resultado do
 * sorteio é cifrado com a chave pública (sealed box): só quem sabe a senha
 * consegue abrir. Admins não têm acesso à senha.
 */
final class Vault
{
    private static function derive(string $password, string $salt): string
    {
        return sodium_crypto_pwhash(
            SODIUM_CRYPTO_SECRETBOX_KEYBYTES, $password, $salt,
            SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE,
            SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE,
            SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13
        );
    }

    /** @return array{0:string,1:string,2:string} [publicKey, salt, encryptedSecret] */
    public static function newKeyring(string $password): array
    {
        $kp = sodium_crypto_box_keypair();
        $pub = sodium_crypto_box_publickey($kp);
        $sec = sodium_crypto_box_secretkey($kp);
        [$salt, $enc] = self::rewrap($sec, $password);
        sodium_memzero($sec);
        return [$pub, $salt, $enc];
    }

    /**
     * Cifra a chave secreta com uma senha (salt novo). O par de chaves não muda,
     * então um sorteio já feito continua legível após a troca de senha.
     *
     * @return array{0:string,1:string} [salt, encryptedSecret]
     */
    public static function rewrap(string $secretKey, string $password): array
    {
        $salt = random_bytes(SODIUM_CRYPTO_PWHASH_SALTBYTES);
        $key = self::derive($password, $salt);
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $enc = $nonce . sodium_crypto_secretbox($secretKey, $nonce, $key);
        sodium_memzero($key);
        return [$salt, $enc];
    }

    /** Devolve a chave secreta, ou null se a senha estiver errada. */
    public static function unlock(string $password, string $salt, string $enc): ?string
    {
        $key = self::derive($password, $salt);
        $n = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
        $sec = sodium_crypto_secretbox_open(substr($enc, $n), substr($enc, 0, $n), $key);
        sodium_memzero($key);
        return $sec === false ? null : $sec;
    }

    public static function seal(string $message, string $publicKey): string
    {
        return sodium_crypto_box_seal($message, $publicKey);
    }

    public static function open(string $sealed, string $secretKey, string $publicKey): ?string
    {
        $kp = sodium_crypto_box_keypair_from_secretkey_and_publickey($secretKey, $publicKey);
        $r = sodium_crypto_box_seal_open($sealed, $kp);
        return $r === false ? null : $r;
    }
}
