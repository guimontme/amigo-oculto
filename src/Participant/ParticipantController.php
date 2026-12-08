<?php
declare(strict_types=1);

namespace App\Participant;

use App\Db;
use App\Draw\DrawService;
use App\Draw\Vault;
use App\Wishlist;

final class ParticipantController
{
    private const MAX_FAILS = 5;
    private const MAX_IP_FAILS = 20; // entrada pela página inicial; família pode dividir o mesmo IP

    private static function me(): array
    {
        $id = $_SESSION['pid'] ?? null;
        $p = $id ? Db::one('SELECT * FROM participants WHERE id = ?', [$id]) : null;
        if (!$p) {
            flash('error', 'Entre com o seu e-mail e senha, ou abra o seu link pessoal.');
            redirect('/');
        }
        return $p;
    }

    private static function event(array $p): array
    {
        return Db::one('SELECT * FROM events WHERE id = ?', [$p['event_id']]);
    }

    // ---------- autenticação ----------
    private static function isLocked(array $p): bool
    {
        // Comparação feita no banco, para não depender do fuso do PHP e do MySQL serem iguais.
        return (bool) Db::one('SELECT 1 FROM participants WHERE id = ? AND locked_until > NOW()', [$p['id']]);
    }

    /** Devolve a chave secreta se a senha confere; conta as falhas e bloqueia após o limite. */
    private static function unlock(array $p, string $password): ?string
    {
        $secret = Vault::unlock($password, $p['key_salt'], $p['enc_secret']);
        if ($secret === null) {
            Db::exec('UPDATE participants SET pin_failures = pin_failures + 1 WHERE id = ?', [$p['id']]);
            Db::exec('UPDATE participants SET pin_failures = 0, locked_until = (NOW() + INTERVAL 15 MINUTE)
                      WHERE id = ? AND pin_failures >= ?', [$p['id'], self::MAX_FAILS]);
            return null;
        }
        Db::exec('UPDATE participants SET pin_failures=0, locked_until=NULL WHERE id=?', [$p['id']]);
        return $secret;
    }

    /** Abre a sessão e, se já houve sorteio, o resultado. Devolve para onde ir. */
    private static function startSession(array $p, string $secret): string
    {
        session_regenerate_id(true);
        $_SESSION['pid'] = (int) $p['id'];
        unset($_SESSION['giftee']);
        $row = Db::one('SELECT sealed FROM draw_results WHERE participant_id = ?', [$p['id']]);
        if ($row) {
            $id = Vault::open($row['sealed'], $secret, $p['public_key']);
            if ($id !== null) {
                $_SESSION['giftee'] = (int) $id;
                DrawService::backfill((int) $p['id'], (int) $id);
            }
        }
        sodium_memzero($secret);
        return $row ? '/meu/amigo' : '/meu/lista';
    }

    private static function newPasswordError(string $name): ?string
    {
        $password = (string) ($_POST['password'] ?? '');
        if ($password !== (string) ($_POST['password2'] ?? '')) return 'As duas senhas não são iguais.';
        return Password::validate($password, $name);
    }

    // ---------- página inicial: e-mail + senha ----------
    public static function home(): void
    {
        $event = Db::one('SELECT * FROM events ORDER BY id LIMIT 1');
        if (!$event) redirect('/setup');
        if (!empty($_SESSION['pid']) && Db::one('SELECT id FROM participants WHERE id = ?', [$_SESSION['pid']])) {
            redirect('/meu/amigo');
        }
        render('home', ['title' => 'Início', 'event' => $event]);
    }

    public static function login(): void
    {
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        // Chave própria na tabela de tentativas, para não interferir no login do admin.
        $ipKey = 'p' . substr(hash('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? '0')), 0, 40);
        $recent = Db::one('SELECT COUNT(*) c FROM login_attempts WHERE ip = ? AND created_at > (NOW() - INTERVAL 15 MINUTE)', [$ipKey]);
        if ((int) $recent['c'] >= self::MAX_IP_FAILS) {
            flash('error', 'Muitas tentativas. Aguarde 15 minutos ou use o seu link pessoal.');
            redirect('/');
        }

        $event = Db::one('SELECT id FROM events ORDER BY id LIMIT 1');
        $people = $event ? Db::all('SELECT * FROM participants WHERE event_id = ? AND public_key IS NOT NULL', [$event['id']]) : [];
        $tried = false;
        foreach ($people as $p) {
            if ($email === '' || mb_strtolower((string) $p['email']) !== $email || self::isLocked($p)) continue;
            $tried = true;
            if (($secret = self::unlock($p, $password)) !== null) redirect(self::startSession($p, $secret));
        }
        // Gasta o mesmo tempo quando o e-mail não existe, para não revelar quem participa.
        if (!$tried) Vault::unlock($password, random_bytes(SODIUM_CRYPTO_PWHASH_SALTBYTES), random_bytes(72));

        Db::exec('INSERT INTO login_attempts (ip) VALUES (?)', [$ipKey]);
        flash('error', 'E-mail ou senha incorretos. No primeiro acesso, use o seu link pessoal. Após 5 erros o acesso fica bloqueado por 15 minutos.');
        redirect('/');
    }

    // ---------- acesso por link ----------
    public static function accessForm(string $token): void
    {
        $p = Db::one('SELECT id, name, email, public_key FROM participants WHERE token = ?', [$token]);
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
        $password = (string) ($_POST['password'] ?? '');

        if ($p['public_key'] === null) { // primeiro acesso ou senha resetada: criar a senha
            if ($err = self::newPasswordError($p['name'])) {
                flash('error', $err);
                redirect($back);
            }
            [$pub, $salt, $enc] = Vault::newKeyring($password);
            try {
                $done = Db::transaction(function () use ($p, $pub, $salt, $enc) {
                    // Trava o evento para um sorteio não ser feito ou desfeito no meio.
                    Db::one('SELECT id FROM events WHERE id = ? FOR UPDATE', [$p['event_id']]);
                    // "public_key IS NULL" impede que dois envios simultâneos troquem a senha um do outro.
                    $done = Db::exec('UPDATE participants SET public_key=?, key_salt=?, enc_secret=? WHERE id=? AND public_key IS NULL',
                        [$pub, $salt, $enc, $p['id']]);
                    if ($done) DrawService::reseal((int) $p['id'], $pub);
                    return $done;
                });
            } catch (\RuntimeException $e) {
                flash('error', $e->getMessage());
                redirect($back);
            }
            if (!$done) redirect($back);
            flash('ok', 'Senha criada! Guarde-a. Confira também a sua lista de desejos.');
            $p['public_key'] = $pub;
            redirect(self::startSession($p, Vault::unlock($password, $salt, $enc)));
        }

        if (self::isLocked($p)) {
            flash('error', 'Acesso bloqueado por tentativas erradas. Tente de novo em alguns minutos.');
            redirect($back);
        }
        if (($secret = self::unlock($p, $password)) === null) {
            flash('error', 'Senha incorreta.');
            redirect($back);
        }
        redirect(self::startSession($p, $secret));
    }

    public static function changePassword(): void
    {
        $me = self::me();
        if (self::isLocked($me)) {
            flash('error', 'Acesso bloqueado por tentativas erradas. Tente de novo em alguns minutos.');
        } elseif ($err = self::newPasswordError($me['name'])) {
            flash('error', $err);
        } elseif (($secret = self::unlock($me, (string) ($_POST['current'] ?? ''))) === null) {
            flash('error', 'A senha atual está incorreta.');
        } else {
            [$salt, $enc] = Vault::rewrap($secret, (string) $_POST['password']);
            sodium_memzero($secret);
            Db::exec('UPDATE participants SET key_salt=?, enc_secret=? WHERE id=?', [$salt, $enc, $me['id']]);
            session_regenerate_id(true);
            flash('ok', 'Senha alterada.');
        }
        redirect('/meu/lista');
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
