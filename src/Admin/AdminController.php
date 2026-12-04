<?php
declare(strict_types=1);

namespace App\Admin;

use App\Db;
use App\Draw\DrawService;

/**
 * IMPORTANTE (privacidade): nada aqui pode ler a tabela de resultados do
 * sorteio. Só DrawService (escrita) toca nela. Há um teste que verifica isso.
 */
final class AdminController
{
    private const MAX_ADMINS = 3;

    // ---------- helpers ----------
    private static function admin(): array
    {
        $id = $_SESSION['aid'] ?? null;
        $a = $id ? Db::one('SELECT * FROM admins WHERE id = ?', [$id]) : null;
        if (!$a) redirect('/admin/login');
        return $a;
    }

    private static function event(array $admin): array
    {
        return Db::one('SELECT * FROM events WHERE id = ?', [$admin['event_id']]);
    }

    private static function audit(array $admin, string $action): void
    {
        Db::exec('INSERT INTO audit_log (event_id, admin_id, action) VALUES (?, ?, ?)', [$admin['event_id'], $admin['id'], $action]);
    }

    private static function validPrices(string $min, string $max): ?array
    {
        $a = parse_money($min);
        $b = parse_money($max);
        return ($a !== null && $b !== null && $b >= $a) ? [$a, $b] : null;
    }

    private static function ip(): string
    {
        return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0'), 0, 45);
    }

    // ---------- setup (só quando não existe evento) ----------
    public static function setupForm(): void
    {
        if (Db::one('SELECT id FROM events LIMIT 1')) redirect('/admin/login');
        render('admin/setup', ['title' => 'Configuração inicial']);
    }

    public static function setup(): void
    {
        if (Db::one('SELECT id FROM events LIMIT 1')) redirect('/admin/login');
        $name = trim($_POST['event_name'] ?? '');
        $year = (int) ($_POST['year'] ?? date('Y'));
        $prices = self::validPrices($_POST['price_min'] ?? '', $_POST['price_max'] ?? '');
        $adminName = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $pass = (string) ($_POST['password'] ?? '');

        $err = null;
        if ($name === '' || $adminName === '') $err = 'Preencha o nome do evento e o seu nome.';
        elseif (!$prices) $err = 'Faixa de preço inválida (o máximo deve ser maior ou igual ao mínimo).';
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'E-mail inválido.';
        elseif (strlen($pass) < 8) $err = 'A senha precisa ter pelo menos 8 caracteres.';
        if ($err) {
            flash('error', $err);
            redirect('/setup');
        }

        $adminId = Db::transaction(function () use ($name, $year, $prices, $adminName, $email, $pass) {
            $eid = Db::insert('INSERT INTO events (name, year, price_min, price_max) VALUES (?,?,?,?)', [$name, $year, $prices[0], $prices[1]]);
            return Db::insert('INSERT INTO admins (event_id, name, email, password_hash) VALUES (?,?,?,?)',
                [$eid, $adminName, $email, password_hash($pass, PASSWORD_ARGON2ID)]);
        });
        session_regenerate_id(true);
        $_SESSION['aid'] = $adminId;
        redirect('/admin');
    }

    // ---------- login ----------
    public static function loginForm(): void
    {
        if (!Db::one('SELECT id FROM events LIMIT 1')) redirect('/setup');
        render('admin/login', ['title' => 'Entrar (admin)']);
    }

    public static function login(): void
    {
        $ip = self::ip();
        $recent = Db::one('SELECT COUNT(*) c FROM login_attempts WHERE ip = ? AND created_at > (NOW() - INTERVAL 15 MINUTE)', [$ip]);
        if ((int) $recent['c'] >= 5) {
            flash('error', 'Muitas tentativas. Aguarde 15 minutos.');
            redirect('/admin/login');
        }
        $a = Db::one('SELECT * FROM admins WHERE email = ?', [strtolower(trim($_POST['email'] ?? ''))]);
        $hash = $a['password_hash'] ?? password_hash('x', PASSWORD_ARGON2ID); // tempo constante
        if (!password_verify((string) ($_POST['password'] ?? ''), $hash) || !$a) {
            Db::exec('INSERT INTO login_attempts (ip) VALUES (?)', [$ip]);
            flash('error', 'E-mail ou senha incorretos.');
            redirect('/admin/login');
        }
        Db::exec('DELETE FROM login_attempts WHERE ip = ?', [$ip]);
        session_regenerate_id(true);
        $_SESSION['aid'] = (int) $a['id'];
        redirect('/admin');
    }

    public static function logout(): void
    {
        unset($_SESSION['aid']);
        session_regenerate_id(true);
        redirect('/');
    }

    // ---------- painel / evento ----------
    public static function dashboard(): void
    {
        $admin = self::admin();
        $event = self::event($admin);
        $stats = Db::one('SELECT COUNT(*) total, SUM(public_key IS NOT NULL) ativos, SUM(viewed_at IS NOT NULL) viram
                          FROM participants WHERE event_id = ?', [$event['id']]);
        render('admin/dashboard', ['title' => 'Painel', 'admin' => $admin, 'event' => $event, 'stats' => $stats]);
    }

    public static function updateEvent(): void
    {
        $admin = self::admin();
        $name = trim($_POST['event_name'] ?? '');
        $prices = self::validPrices($_POST['price_min'] ?? '', $_POST['price_max'] ?? '');
        $reveal = $_POST['reveal_date'] ?? '';
        $revealOk = $reveal === '' || (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $reveal);
        if ($name === '' || !$prices || !$revealOk) {
            flash('error', 'Dados inválidos. O valor máximo deve ser maior ou igual ao mínimo.');
            redirect('/admin');
        }
        Db::exec('UPDATE events SET name=?, year=?, reveal_date=?, price_min=?, price_max=? WHERE id=?',
            [$name, (int) ($_POST['year'] ?? date('Y')), $reveal ?: null, $prices[0], $prices[1], $admin['event_id']]);
        self::audit($admin, 'Evento atualizado');
        flash('ok', 'Evento atualizado.');
        redirect('/admin');
    }

    public static function draw(): void
    {
        $admin = self::admin();
        if (empty($_POST['confirm'])) {
            flash('error', 'Marque a confirmação para realizar o sorteio.');
            redirect('/admin');
        }
        try {
            DrawService::run((int) $admin['event_id']);
            self::audit($admin, 'Sorteio realizado');
            flash('ok', 'Sorteio realizado! Ninguém (nem você) vê os resultados aqui — cada pessoa consulta o seu pelo próprio link.');
        } catch (\RuntimeException $e) {
            flash('error', $e->getMessage());
        }
        redirect('/admin');
    }

    public static function redraw(): void
    {
        $admin = self::admin();
        if (empty($_POST['confirm'])) {
            flash('error', 'Marque a confirmação para desfazer o sorteio.');
            redirect('/admin');
        }
        DrawService::wipe((int) $admin['event_id']);
        self::audit($admin, 'Sorteio desfeito');
        flash('ok', 'Sorteio desfeito. Realize um novo sorteio quando quiser; todos precisarão consultar de novo.');
        redirect('/admin');
    }

    // ---------- participantes ----------
    public static function participants(): void
    {
        $admin = self::admin();
        $event = self::event($admin);
        $list = Db::all('SELECT id, name, email, token, public_key IS NOT NULL AS ativo, viewed_at, prefers_surprise
                         FROM participants WHERE event_id = ? ORDER BY name', [$event['id']]);
        render('admin/participants', ['title' => 'Participantes', 'event' => $event, 'list' => $list, 'base' => app_url()]);
    }

    public static function addParticipant(): void
    {
        $admin = self::admin();
        $event = self::event($admin);
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        if ($event['drawn_at']) {
            flash('error', 'O sorteio já foi feito. Desfaça-o antes de alterar participantes.');
        } elseif ($name === '' || mb_strlen($name) > 120) {
            flash('error', 'Informe o nome do participante.');
        } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'E-mail inválido.');
        } else {
            Db::exec('INSERT INTO participants (event_id, name, email, token) VALUES (?,?,?,?)',
                [$event['id'], $name, $email ?: null, bin2hex(random_bytes(32))]);
            self::audit($admin, 'Participante adicionado');
            flash('ok', "$name adicionado(a).");
        }
        redirect('/admin/participantes');
    }

    public static function removeParticipant(string $id): void
    {
        $admin = self::admin();
        $event = self::event($admin);
        if ($event['drawn_at']) {
            flash('error', 'O sorteio já foi feito. Desfaça-o antes de alterar participantes.');
        } else {
            Db::exec('DELETE FROM participants WHERE id = ? AND event_id = ?', [(int) $id, $event['id']]);
            self::audit($admin, 'Participante removido');
            flash('ok', 'Participante removido.');
        }
        redirect('/admin/participantes');
    }

    /** Esqueceu o PIN: novo link, PIN apagado e sorteio desfeito (resultado antigo é irrecuperável). */
    public static function resetParticipant(string $id): void
    {
        $admin = self::admin();
        $event = self::event($admin);
        if (empty($_POST['confirm'])) {
            flash('error', 'Marque a confirmação para resetar o acesso.');
            redirect('/admin/participantes');
        }
        Db::transaction(function () use ($id, $event) {
            if (Db::exec('UPDATE participants SET token=?, public_key=NULL, key_salt=NULL, enc_secret=NULL,
                          pin_failures=0, locked_until=NULL, viewed_at=NULL WHERE id=? AND event_id=?',
                [bin2hex(random_bytes(32)), (int) $id, $event['id']]) > 0) {
                DrawService::wipe((int) $event['id']);
            }
        });
        self::audit($admin, 'Acesso de participante resetado (sorteio desfeito)');
        flash('ok', 'Acesso resetado: use o novo link. O sorteio foi desfeito e precisa ser refeito.');
        redirect('/admin/participantes');
    }

    // ---------- restrições ----------
    public static function exclusions(): void
    {
        $admin = self::admin();
        $event = self::event($admin);
        $people = Db::all('SELECT id, name FROM participants WHERE event_id = ? ORDER BY name', [$event['id']]);
        $pairs = Db::all('SELECT a.id a_id, a.name a_name, b.id b_id, b.name b_name
                          FROM exclusions x JOIN participants a ON a.id = x.giver_id JOIN participants b ON b.id = x.receiver_id
                          WHERE a.event_id = ? AND a.id < b.id ORDER BY a.name', [$event['id']]);
        render('admin/exclusions', ['title' => 'Restrições', 'event' => $event, 'people' => $people, 'pairs' => $pairs]);
    }

    public static function addExclusion(): void
    {
        $admin = self::admin();
        $event = self::event($admin);
        $a = (int) ($_POST['a'] ?? 0);
        $b = (int) ($_POST['b'] ?? 0);
        $ok = Db::one('SELECT COUNT(*) c FROM participants WHERE event_id = ? AND id IN (?, ?)', [$event['id'], $a, $b]);
        if ($event['drawn_at']) {
            flash('error', 'O sorteio já foi feito. Desfaça-o antes de alterar restrições.');
        } elseif ($a === $b || (int) $ok['c'] !== 2) {
            flash('error', 'Escolha duas pessoas diferentes.');
        } else {
            Db::exec('INSERT IGNORE INTO exclusions (giver_id, receiver_id) VALUES (?,?),(?,?)', [$a, $b, $b, $a]);
            self::audit($admin, 'Restrição adicionada');
            flash('ok', 'Restrição adicionada (valem nos dois sentidos).');
        }
        redirect('/admin/restricoes');
    }

    public static function removeExclusion(string $a, string $b): void
    {
        $admin = self::admin();
        $event = self::event($admin);
        if ($event['drawn_at']) {
            flash('error', 'O sorteio já foi feito. Desfaça-o antes de alterar restrições.');
        } else {
            Db::exec('DELETE x FROM exclusions x JOIN participants p ON p.id = x.giver_id
                      WHERE p.event_id = ? AND ((x.giver_id=? AND x.receiver_id=?) OR (x.giver_id=? AND x.receiver_id=?))',
                [$event['id'], (int) $a, (int) $b, (int) $b, (int) $a]);
            flash('ok', 'Restrição removida.');
        }
        redirect('/admin/restricoes');
    }

    // ---------- admins (máx. 3) ----------
    public static function admins(): void
    {
        $admin = self::admin();
        $list = Db::all('SELECT id, name, email FROM admins WHERE event_id = ? ORDER BY id', [$admin['event_id']]);
        render('admin/admins', ['title' => 'Administradores', 'admin' => $admin, 'list' => $list, 'max' => self::MAX_ADMINS]);
    }

    public static function addAdmin(): void
    {
        $admin = self::admin();
        $name = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $pass = (string) ($_POST['password'] ?? '');
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8) {
            flash('error', 'Informe nome, e-mail válido e senha com 8+ caracteres.');
            redirect('/admin/admins');
        }
        try {
            Db::transaction(function () use ($admin, $name, $email, $pass) {
                Db::one('SELECT id FROM events WHERE id = ? FOR UPDATE', [$admin['event_id']]); // evita corrida
                $n = Db::one('SELECT COUNT(*) c FROM admins WHERE event_id = ?', [$admin['event_id']]);
                if ((int) $n['c'] >= self::MAX_ADMINS) throw new \RuntimeException('Limite de ' . self::MAX_ADMINS . ' administradores atingido.');
                Db::exec('INSERT INTO admins (event_id, name, email, password_hash) VALUES (?,?,?,?)',
                    [$admin['event_id'], $name, $email, password_hash($pass, PASSWORD_ARGON2ID)]);
            });
            self::audit($admin, 'Administrador adicionado');
            flash('ok', 'Administrador adicionado.');
        } catch (\RuntimeException $e) {
            flash('error', $e->getMessage());
        } catch (\PDOException $e) {
            flash('error', $e->getCode() === '23000' ? 'Esse e-mail já está em uso.' : 'Não foi possível adicionar o administrador.');
        }
        redirect('/admin/admins');
    }

    public static function removeAdmin(string $id): void
    {
        $admin = self::admin();
        if ((int) $id === (int) $admin['id']) {
            flash('error', 'Você não pode remover a si mesmo.');
        } else {
            Db::exec('DELETE FROM admins WHERE id = ? AND event_id = ?', [(int) $id, $admin['event_id']]);
            self::audit($admin, 'Administrador removido');
            flash('ok', 'Administrador removido.');
        }
        redirect('/admin/admins');
    }
}
