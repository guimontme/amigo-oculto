<?php
declare(strict_types=1);

namespace App\Participant;

use App\Db;
use App\Draw\Vault;
use App\Wishlist;

final class ParticipantController
{
    private const MAX_FAILS = 5;

    private static function me(): array
    {
        $id = $_SESSION['pid'] ?? null;
        $p = $id ? Db::one('SELECT * FROM participants WHERE id = ?', [$id]) : null;
        if (!$p) {
            flash('error', 'Abra o seu link pessoal para entrar.');
            redirect('/');
        }
        return $p;
    }

    private static function event(array $p): array
    {
        return Db::one('SELECT * FROM events WHERE id = ?', [$p['event_id']]);
    }

    // ---------- acesso por link + PIN ----------
    public static function accessForm(string $token): void
    {
        $p = Db::one('SELECT id, name, public_key FROM participants WHERE token = ?', [$token]);
        if (!$p) {
            http_response_code(404);
            render('error', ['title' => 'Link inválido', 'message' => 'Este link não é válido. Peça um novo ao administrador.']);
            return;
        }
        render('participant/access', ['title' => 'Entrar', 'p' => $p, 'first' => $p['public_key'] === null]);
    }

    public static function access(string $token): void
    {
        $p = Db::one('SELECT * FROM participants WHERE token = ?', [$token]);
        if (!$p) redirect('/');
        $back = '/p/' . $token;
        $pin = (string) ($_POST['pin'] ?? '');

        if ($p['locked_until'] && strtotime($p['locked_until']) > time()) {
            flash('error', 'Acesso bloqueado por tentativas erradas. Tente de novo em alguns minutos.');
            redirect($back);
        }

        if ($p['public_key'] === null) { // primeiro acesso: criar PIN
            if (!preg_match('/^\d{6}$/', $pin)) {
                flash('error', 'O PIN deve ter exatamente 6 números.');
                redirect($back);
            }
            if ($pin !== (string) ($_POST['pin2'] ?? '')) {
                flash('error', 'Os dois PINs não são iguais.');
                redirect($back);
            }
            [$pub, $salt, $enc] = Vault::newKeyring($pin);
            Db::exec('UPDATE participants SET public_key=?, key_salt=?, enc_secret=? WHERE id=?', [$pub, $salt, $enc, $p['id']]);
            session_regenerate_id(true);
            $_SESSION['pid'] = (int) $p['id'];
            unset($_SESSION['giftee']);
            flash('ok', 'PIN criado! Guarde-o: ninguém consegue recuperá-lo. Agora monte a sua lista de desejos.');
            redirect('/meu/lista');
        }

        $secret = Vault::unlock($pin, $p['key_salt'], $p['enc_secret']);
        if ($secret === null) {
            $fails = (int) $p['pin_failures'] + 1;
            if ($fails >= self::MAX_FAILS) {
                Db::exec('UPDATE participants SET pin_failures=0, locked_until=(NOW() + INTERVAL 15 MINUTE) WHERE id=?', [$p['id']]);
            } else {
                Db::exec('UPDATE participants SET pin_failures=? WHERE id=?', [$fails, $p['id']]);
            }
            flash('error', 'PIN incorreto.');
            redirect($back);
        }
        Db::exec('UPDATE participants SET pin_failures=0, locked_until=NULL WHERE id=?', [$p['id']]);

        session_regenerate_id(true);
        $_SESSION['pid'] = (int) $p['id'];
        unset($_SESSION['giftee']);
        $row = Db::one('SELECT sealed FROM draw_results WHERE participant_id = ?', [$p['id']]);
        if ($row) {
            $id = Vault::open($row['sealed'], $secret, $p['public_key']);
            if ($id !== null) $_SESSION['giftee'] = (int) $id;
        }
        sodium_memzero($secret);
        redirect($row ? '/meu/amigo' : '/meu/lista');
    }

    public static function logout(): void
    {
        unset($_SESSION['pid'], $_SESSION['giftee']);
        session_regenerate_id(true);
        redirect('/');
    }

    // ---------- meu amigo oculto ----------
    public static function friend(): void
    {
        $me = self::me();
        $event = self::event($me);
        $friend = null;
        $items = [];
        if ($event['drawn_at'] && isset($_SESSION['giftee'])) {
            $friend = Db::one('SELECT * FROM participants WHERE id = ? AND event_id = ?', [$_SESSION['giftee'], $me['event_id']]);
            if ($friend) {
                $items = Wishlist::forParticipant((int) $friend['id']);
                Db::exec('UPDATE participants SET viewed_at = COALESCE(viewed_at, NOW()) WHERE id = ?', [$me['id']]);
            }
        }
        render('participant/friend', [
            'title' => 'Meu amigo oculto', 'me' => $me, 'event' => $event, 'friend' => $friend, 'items' => $items,
            'needsRelogin' => $event['drawn_at'] && !$friend,
        ]);
    }

    // ---------- minha lista ----------
    public static function list(): void
    {
        $me = self::me();
        render('participant/list', ['title' => 'Minha lista', 'me' => $me, 'event' => self::event($me), 'items' => Wishlist::forParticipant((int) $me['id'])]);
    }

    public static function profile(): void
    {
        $me = self::me();
        $min = parse_money($_POST['pref_min'] ?? '');
        $max = parse_money($_POST['pref_max'] ?? '');
        if ($min !== null && $max !== null && $max < $min) {
            flash('error', 'O valor máximo deve ser maior ou igual ao mínimo.');
            redirect('/meu/lista');
        }
        Db::exec('UPDATE participants SET prefers_surprise=?, pref_min=?, pref_max=? WHERE id=?',
            [empty($_POST['prefers_surprise']) ? 0 : 1, $min, $max, $me['id']]);
        flash('ok', 'Preferências salvas.');
        redirect('/meu/lista');
    }

    private static function readItem(): ?array
    {
        $title = trim($_POST['title'] ?? '');
        if ($title === '' || mb_strlen($title) > 160) {
            flash('error', 'Informe o nome do presente (até 160 caracteres).');
            return null;
        }
        $prio = in_array($_POST['priority'] ?? '', ['alta', 'media', 'baixa'], true) ? $_POST['priority'] : 'media';
        return [
            'title' => $title,
            'notes' => mb_substr(trim($_POST['notes'] ?? ''), 0, 500) ?: null,
            'priority' => $prio,
            'surprise' => empty($_POST['surprise']) ? 0 : 1,
            'links' => Wishlist::parseLinks((string) ($_POST['links'] ?? '')),
        ];
    }

    public static function addItem(): void
    {
        $me = self::me();
        if ($d = self::readItem()) {
            $id = Db::insert('INSERT INTO wishlist_items (participant_id, title, notes, priority, surprise) VALUES (?,?,?,?,?)',
                [$me['id'], $d['title'], $d['notes'], $d['priority'], $d['surprise']]);
            Wishlist::saveLinks($id, $d['links']);
            flash('ok', 'Item adicionado.');
        }
        redirect('/meu/lista');
    }

    private static function ownItem(array $me, string $id): array
    {
        $it = Db::one('SELECT * FROM wishlist_items WHERE id = ? AND participant_id = ?', [(int) $id, $me['id']]);
        if (!$it) redirect('/meu/lista');
        return $it;
    }

    public static function editItemForm(string $id): void
    {
        $me = self::me();
        $it = self::ownItem($me, $id);
        $it['links'] = array_column(Db::all('SELECT url FROM wishlist_links WHERE item_id = ? ORDER BY id', [$it['id']]), 'url');
        render('participant/edit', ['title' => 'Editar item', 'me' => $me, 'item' => $it]);
    }

    public static function editItem(string $id): void
    {
        $me = self::me();
        $it = self::ownItem($me, $id);
        if ($d = self::readItem()) {
            Db::exec('UPDATE wishlist_items SET title=?, notes=?, priority=?, surprise=? WHERE id=?',
                [$d['title'], $d['notes'], $d['priority'], $d['surprise'], $it['id']]);
            Wishlist::saveLinks((int) $it['id'], $d['links']);
            flash('ok', 'Item atualizado.');
        }
        redirect('/meu/lista');
    }

    public static function deleteItem(string $id): void
    {
        $me = self::me();
        $it = self::ownItem($me, $id);
        Db::exec('DELETE FROM wishlist_items WHERE id = ?', [$it['id']]);
        flash('ok', 'Item removido.');
        redirect('/meu/lista');
    }
}
