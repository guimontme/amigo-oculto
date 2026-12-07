<?php
declare(strict_types=1);

namespace App\Admin;

final class InviteMessage
{
    /** Texto de convite para o admin copiar e enviar em conversa privada. */
    public static function build(string $name, ?string $email, bool $active, string $link, array $event, string $base): string
    {
        $title = $event['name'];
        if (!str_contains($title, (string) $event['year'])) $title .= ' ' . $event['year'];

        $lines = [
            "🎄 Olá, $name!",
            "Você está no Amigo Oculto: $title 🎁",
            '',
            '💰 Presente: ' . money($event['price_min']) . ' a ' . money($event['price_max']),
        ];
        if ($event['reveal_date']) $lines[] = '📅 Revelação: ' . date('d/m/Y', strtotime($event['reveal_date']));
        $lines[] = '';
        $lines[] = '🔗 Seu link pessoal (não compartilhe):';
        $lines[] = $link;
        $lines[] = '';
        if ($active) {
            $lines[] = $email ? "Entre pelo link ou em $base/ com o e-mail $email e a sua senha." : 'Entre por esse link com a sua senha.';
        } else {
            $lines[] = '1. Abra o link e crie a sua senha (mínimo de 8 caracteres).';
            $lines[] = '2. Monte a sua lista de desejos.';
            $lines[] = $email ? "3. Depois, é só entrar em $base/ com o e-mail $email e a senha." : '3. Guarde este link: é por ele que você volta.';
        }
        return implode("\n", $lines);
    }
}
