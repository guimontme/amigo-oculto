<?php
declare(strict_types=1);
// Rodar: docker compose exec app php tests/run.php   (sem dependências externas)

require __DIR__ . '/../src/bootstrap.php';

use App\Db;
use App\Draw\{Drawer, DrawService, Recovery, Vault};

putenv('APP_KEY=' . str_repeat('t', 64)); // chave só dos testes

$fails = 0; $passes = 0;
function check(string $name, bool $cond): void {
    global $fails, $passes;
    if ($cond) { $passes++; echo "  ok   $name\n"; } else { $fails++; echo "  FAIL $name\n"; }
}

echo "Drawer\n";
$allOk = true;
for ($n = 3; $n <= 14; $n++) {
    for ($k = 0; $k < 40; $k++) {
        $ids = range(1, $n);
        $forb = [1 => [2], 2 => [1], 3 => [4], 4 => [3]];
        if ($n < 4) $forb = [1 => [2]];
        $r = Drawer::draw($ids, $forb);
        if ($r === null || count($r) !== $n || count(array_unique($r)) !== $n) { $allOk = false; continue; }
        foreach ($r as $g => $t) if ($g === $t || in_array($t, $forb[$g] ?? [], true)) $allOk = false;
    }
}
check('sem auto-sorteio, 1 por pessoa, respeita restrições (n=3..14)', $allOk);
check('caso impossível retorna null', Drawer::draw([1, 2, 3], [1 => [2, 3]]) === null);
check('menos de 2 pessoas retorna null', Drawer::draw([1]) === null);
$seen = [];
for ($i = 0; $i < 200; $i++) $seen[json_encode(Drawer::draw(range(1, 6)))] = 1;
check('sorteio varia (não é determinístico)', count($seen) > 20);

echo "Vault\n";
[$pub, $salt, $enc] = Vault::newKeyring('123456');
check('PIN errado não abre', Vault::unlock('654321', $salt, $enc) === null);
$sec = Vault::unlock('123456', $salt, $enc);
check('PIN certo abre', $sec !== null);
$sealed = Vault::seal('42', $pub);
check('sealed box abre com a chave certa', Vault::open($sealed, $sec, $pub) === '42');
[$pub2, $s2, $e2] = Vault::newKeyring('111111');
check('outra pessoa não abre', Vault::open($sealed, Vault::unlock('111111', $s2, $e2), $pub2) === null);
check('texto cifrado não contém o id em claro', !str_contains($sealed, '42'));

echo "Privacidade (admin não lê resultados)\n";
$leak = [];
foreach (array_merge(glob(__DIR__ . '/../src/Admin/*.php'), glob(__DIR__ . '/../views/admin/*.php'), [__DIR__ . '/../views/layout.php']) as $f) {
    if (stripos(file_get_contents($f), 'draw_results') !== false) $leak[] = basename($f);
}
check('nenhum arquivo de admin referencia draw_results' . ($leak ? ' (' . implode(',', $leak) . ')' : ''), !$leak);
$ref = [];
foreach (['src/Participant', 'src/Draw'] as $d) foreach (glob(__DIR__ . "/../$d/*.php") as $f)
    if (stripos(file_get_contents($f), 'draw_results') !== false) $ref[] = basename($f);
sort($ref);
check('só Participant e DrawService tocam draw_results (' . implode(',', $ref) . ')', $ref === ['DrawService.php', 'ParticipantController.php']);

echo "Senha, lote e convite\n";
$v = fn(string $p) => App\Participant\Password::validate($p, 'João Souza');
check('recusa curta, repetida, sequência e comum', $v('123456') && $v('aaaaaaaa') && $v('12345678') && $v('87654321') && $v('senha123'));
check('recusa o próprio nome', $v('joaosouza') !== null && $v('João Souza') !== null && $v('joao2026') !== null);
check('aceita senha razoável', $v('rena-azul-42') === null && $v('48201957') === null);
[$pub, $salt, $enc] = Vault::newKeyring('123456');
$sealed = Vault::seal('7', $pub);
$sec = Vault::unlock('123456', $salt, $enc);
[$salt2, $enc2] = Vault::rewrap($sec, 'rena-azul-42');
check('troca de senha mantém o resultado legível', Vault::unlock('123456', $salt2, $enc2) === null
    && Vault::open($sealed, Vault::unlock('rena-azul-42', $salt2, $enc2), $pub) === '7');
$b = App\Admin\BulkParser::parse("Maria, M@x.com\n\n  João   Souza ; j@x.com\nana, errado\nMARIA, m2@x.com\njose, z@x.com\nSem\nCaio, j@x.com\nDuda, ja@x.com\nBia\tb@x.com", ['José'], ['JA@x.com']);
check('lote: aceita nome e e-mail', $b['ok'] === [['Maria', 'm@x.com'], ['João Souza', 'j@x.com'], ['Bia', 'b@x.com']]);
check('lote: ignora sem e-mail, inválido e repetidos', count($b['skipped']) === 6);
$msg = App\Admin\InviteMessage::build('Bia', 'bia@x.com', false, 'https://x/p/abc', ['name' => 'Família', 'year' => 2026, 'price_min' => 50, 'price_max' => 100, 'reveal_date' => '2026-12-24'], 'https://x');
check('convite traz link, e-mail e data', str_contains($msg, 'https://x/p/abc') && str_contains($msg, 'bia@x.com') && str_contains($msg, '24/12/2026'));

echo "Banco\n";
$pdo = Db::pdo();
$pdo->beginTransaction();
try {
    $eid = Db::insert("INSERT INTO events (name, year, price_min, price_max) VALUES ('Teste', 2026, 50, 100)");
    for ($i = 1; $i <= 3; $i++) Db::exec('INSERT INTO admins (event_id,name,email,password_hash) VALUES (?,?,?,?)', [$eid, "A$i", "t$i@test.local", 'x']);
    $blocked = false;
    try { Db::exec('INSERT INTO admins (event_id,name,email,password_hash) VALUES (?,?,?,?)', [$eid, 'A4', 't4@test.local', 'x']); }
    catch (PDOException $e) { $blocked = true; }
    check('banco impede o 4º admin', $blocked);

    $ids = [];
    $pins = [];
    foreach (['Ana', 'Bia', 'Caio', 'Davi', 'Eva'] as $nm) {
        $pin = (string) random_int(100000, 999999);
        [$pub, $salt, $enc] = Vault::newKeyring($pin);
        $id = Db::insert('INSERT INTO participants (event_id,name,token,public_key,key_salt,enc_secret) VALUES (?,?,?,?,?,?)',
            [$eid, $nm, bin2hex(random_bytes(32)), $pub, $salt, $enc]);
        $ids[$nm] = $id; $pins[$id] = $pin;
    }
    Db::exec('INSERT INTO exclusions VALUES (?,?),(?,?)', [$ids['Ana'], $ids['Bia'], $ids['Bia'], $ids['Ana']]);

    DrawService::run($eid);
    $rows = Db::all('SELECT p.*, r.sealed FROM participants p JOIN draw_results r ON r.participant_id = p.id WHERE p.event_id = ?', [$eid]);
    $got = [];
    foreach ($rows as $p) {
        $sec = Vault::unlock($pins[$p['id']], $p['key_salt'], $p['enc_secret']);
        $got[(int) $p['id']] = (int) Vault::open($p['sealed'], $sec, $p['public_key']);
    }
    check('5 resultados, cada um abre com o próprio PIN', count($got) === 5);
    check('ninguém tirou a si mesmo, todos recebem 1', count(array_unique($got)) === 5 && !array_intersect_key(array_flip(array_keys($got)), array_flip(array_filter($got, fn($v, $k) => $v === $k, ARRAY_FILTER_USE_BOTH))));
    check('restrição Ana↔Bia respeitada', $got[$ids['Ana']] !== $ids['Bia'] && $got[$ids['Bia']] !== $ids['Ana']);

    $twice = false;
    try { DrawService::run($eid); } catch (RuntimeException $e) { $twice = true; }
    check('não sorteia duas vezes sem desfazer', $twice);
    // Reset de senha: só as chaves da pessoa mudam; o resultado é recifrado para a senha nova.
    $ana = $ids['Ana'];
    $others = fn() => Db::all('SELECT participant_id, sealed FROM draw_results WHERE participant_id <> ? ORDER BY participant_id', [$ana]);
    $before = $others();
    check('resultado é recuperável', DrawService::canRecover($ana));
    [$npub, $nsalt, $nenc] = Vault::newKeyring('rena-azul-42');
    DrawService::reseal($ana, $npub);
    $sealed = Db::one('SELECT sealed FROM draw_results WHERE participant_id = ?', [$ana])['sealed'];
    check('senha nova abre o mesmo amigo oculto',
        (int) Vault::open($sealed, Vault::unlock('rena-azul-42', $nsalt, $nenc), $npub) === $got[$ana]);
    check('resultado dos outros não muda', $others() === $before);
    putenv('APP_KEY=' . str_repeat('x', 64));
    check('outra APP_KEY não recupera', !DrawService::canRecover($ana));
    putenv('APP_KEY=curta');
    check('APP_KEY curta não vale', !Recovery::configured());
    putenv('APP_KEY=' . str_repeat('t', 64));
    Db::exec('UPDATE draw_results SET recovery = NULL WHERE participant_id = ?', [$ana]);
    check('sorteio antigo não é recuperável', !DrawService::canRecover($ana));
    DrawService::backfill($ana, $got[$ana]);
    check('entrar com a senha cria a cópia de recuperação', DrawService::canRecover($ana));

    DrawService::wipe($eid);
    check('wipe apaga resultados', (int) Db::one('SELECT COUNT(*) c FROM draw_results')['c'] === 0);

    Db::exec('UPDATE participants SET public_key=NULL WHERE id=?', [$ids['Eva']]);
    $pend = false;
    try { DrawService::run($eid); } catch (RuntimeException $e) { $pend = str_contains($e->getMessage(), 'Eva'); }
    check('exige senha de todos antes do sorteio', $pend);
} finally {
    $pdo->rollBack();
}

echo "\n$passes ok, $fails falha(s)\n";
exit($fails ? 1 : 0);
