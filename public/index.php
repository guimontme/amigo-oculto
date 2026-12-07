<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use App\Admin\AdminController as A;
use App\Participant\ParticipantController as P;

$routes = [
    ['GET',  '#^/$#', [P::class, 'home']],
    ['POST', '#^/entrar$#', [P::class, 'login']],
    ['GET',  '#^/setup$#', [A::class, 'setupForm']],
    ['POST', '#^/setup$#', [A::class, 'setup']],

    ['GET',  '#^/admin/login$#', [A::class, 'loginForm']],
    ['POST', '#^/admin/login$#', [A::class, 'login']],
    ['POST', '#^/admin/sair$#', [A::class, 'logout']],
    ['GET',  '#^/admin$#', [A::class, 'dashboard']],
    ['POST', '#^/admin/evento$#', [A::class, 'updateEvent']],
    ['POST', '#^/admin/sorteio$#', [A::class, 'draw']],
    ['POST', '#^/admin/desfazer-sorteio$#', [A::class, 'redraw']],
    ['GET',  '#^/admin/participantes$#', [A::class, 'participants']],
    ['POST', '#^/admin/participantes$#', [A::class, 'addParticipant']],
    ['POST', '#^/admin/participantes/lote$#', [A::class, 'addBulk']],
    ['POST', '#^/admin/participantes/remover$#', [A::class, 'removeSelected']],
    ['POST', '#^/admin/participantes/(\d+)/email$#', [A::class, 'updateEmail']],
    ['POST', '#^/admin/participantes/(\d+)/remover$#', [A::class, 'removeParticipant']],
    ['POST', '#^/admin/participantes/(\d+)/resetar$#', [A::class, 'resetParticipant']],
    ['GET',  '#^/admin/restricoes$#', [A::class, 'exclusions']],
    ['POST', '#^/admin/restricoes$#', [A::class, 'addExclusion']],
    ['POST', '#^/admin/restricoes/(\d+)/(\d+)/remover$#', [A::class, 'removeExclusion']],
    ['GET',  '#^/admin/admins$#', [A::class, 'admins']],
    ['POST', '#^/admin/admins$#', [A::class, 'addAdmin']],
    ['POST', '#^/admin/admins/(\d+)/remover$#', [A::class, 'removeAdmin']],

    ['GET',  '#^/p/([0-9a-f]{64})$#', [P::class, 'accessForm']],
    ['POST', '#^/p/([0-9a-f]{64})$#', [P::class, 'access']],
    ['POST', '#^/sair$#', [P::class, 'logout']],
    ['GET',  '#^/meu/amigo$#', [P::class, 'friend']],
    ['POST', '#^/meu/senha$#', [P::class, 'changePassword']],
    ['GET',  '#^/meu/lista$#', [P::class, 'list']],
    ['POST', '#^/meu/perfil$#', [P::class, 'profile']],
    ['POST', '#^/meu/lista$#', [P::class, 'addItem']],
    ['GET',  '#^/meu/lista/(\d+)/editar$#', [P::class, 'editItemForm']],
    ['POST', '#^/meu/lista/(\d+)/editar$#', [P::class, 'editItem']],
    ['POST', '#^/meu/lista/(\d+)/remover$#', [P::class, 'deleteItem']],
];

$method = $_SERVER['REQUEST_METHOD'];
$path = rtrim((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/') ?: '/';

try {
    foreach ($routes as [$m, $re, $handler]) {
        if ($m === $method && preg_match($re, $path, $mm)) {
            if ($m === 'POST') csrf_check();
            $handler(...array_slice($mm, 1));
            exit;
        }
    }
    http_response_code(404);
    render('error', ['title' => 'Não encontrado', 'message' => 'Página não encontrada.']);
} catch (Throwable $t) {
    error_log('[amigo-oculto] ' . get_class($t) . ': ' . $t->getMessage());
    http_response_code(500);
    render('error', ['title' => 'Erro', 'message' => 'Algo deu errado. Tente novamente.']);
}
