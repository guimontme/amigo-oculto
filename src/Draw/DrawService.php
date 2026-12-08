<?php
declare(strict_types=1);

namespace App\Draw;

use App\Db;

/**
 * Único lugar que ESCREVE em draw_results. O código de admin chama run(), wipe()
 * e canRecover(), mas nunca recebe os resultados.
 */
final class DrawService
{
    public static function run(int $eventId): void
    {
        if (!Recovery::configured()) {
            throw new \RuntimeException('Antes de sortear, configure a APP_KEY no servidor: sem ela não é possível resetar senhas depois.');
        }
        Db::transaction(function () use ($eventId) {
            $event = Db::one('SELECT * FROM events WHERE id = ? FOR UPDATE', [$eventId]);
            if (!$event) throw new \RuntimeException('Evento não encontrado.');
            if ($event['drawn_at'] !== null) throw new \RuntimeException('O sorteio já foi realizado.');

            $people = Db::all('SELECT id, name, public_key FROM participants WHERE event_id = ?', [$eventId]);
            if (count($people) < 3) throw new \RuntimeException('Cadastre pelo menos 3 participantes.');
            $pending = array_filter($people, fn($p) => $p['public_key'] === null);
            if ($pending) {
                throw new \RuntimeException('Todos precisam abrir o link e criar a senha antes do sorteio. Faltam: '
                    . implode(', ', array_column($pending, 'name')) . '.');
            }

            $forbidden = [];
            $rows = Db::all('SELECT x.giver_id, x.receiver_id FROM exclusions x
                             JOIN participants p ON p.id = x.giver_id WHERE p.event_id = ?', [$eventId]);
            foreach ($rows as $r) $forbidden[(int) $r['giver_id']][] = (int) $r['receiver_id'];

            $pairs = Drawer::draw(array_map(fn($p) => (int) $p['id'], $people), $forbidden);
            if ($pairs === null) {
                throw new \RuntimeException('Não existe sorteio possível com essas restrições. Remova alguma restrição.');
            }

            $keys = array_column($people, 'public_key', 'id');
            foreach ($pairs as $giver => $receiver) {
                Db::exec('INSERT INTO draw_results (participant_id, sealed, recovery) VALUES (?, ?, ?)',
                    [$giver, Vault::seal((string) $receiver, $keys[$giver]), Recovery::seal($giver, $receiver)]);
            }
            Db::exec('UPDATE events SET drawn_at = NOW() WHERE id = ?', [$eventId]);
        });
    }

    /** O resultado deste participante sobrevive a uma troca de senha? */
    public static function canRecover(int $participantId): bool
    {
        if (!Recovery::configured()) return false;
        $row = Db::one('SELECT recovery FROM draw_results WHERE participant_id = ?', [$participantId]);
        return $row !== null && $row['recovery'] !== null && Recovery::open($row['recovery'], $participantId) !== null;
    }

    /** Depois de um reset: cifra o mesmo resultado para a chave pública nova. */
    public static function reseal(int $participantId, string $publicKey): void
    {
        $row = Db::one('SELECT recovery FROM draw_results WHERE participant_id = ?', [$participantId]);
        if (!$row) return; // ainda não houve sorteio
        $receiver = $row['recovery'] === null ? null : Recovery::open($row['recovery'], $participantId);
        if ($receiver === null) throw new \RuntimeException('Não foi possível recuperar o resultado. Avise o administrador.');
        Db::exec('UPDATE draw_results SET sealed = ? WHERE participant_id = ?',
            [Vault::seal((string) $receiver, $publicKey), $participantId]);
    }

    /** Sorteios anteriores à APP_KEY: cria a cópia quando o próprio participante abre o resultado. */
    public static function backfill(int $participantId, int $receiver): void
    {
        if (!Recovery::configured()) return;
        Db::exec('UPDATE draw_results SET recovery = ? WHERE participant_id = ? AND recovery IS NULL',
            [Recovery::seal($participantId, $receiver), $participantId]);
    }

    /** Apaga o sorteio (para refazer). */
    public static function wipe(int $eventId): void
    {
        Db::transaction(function () use ($eventId) {
            Db::exec('DELETE r FROM draw_results r JOIN participants p ON p.id = r.participant_id WHERE p.event_id = ?', [$eventId]);
            Db::exec('UPDATE participants SET viewed_at = NULL WHERE event_id = ?', [$eventId]);
            Db::exec('UPDATE events SET drawn_at = NULL WHERE id = ?', [$eventId]);
        });
    }
}
