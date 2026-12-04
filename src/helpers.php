<?php
declare(strict_types=1);

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = [$type, $msg];
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = (string) ($_POST['_csrf'] ?? '');
    if (!hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        render('error', ['title' => 'Sessão expirada', 'message' => 'Sua sessão expirou. Volte e tente novamente.']);
        exit;
    }
}

function money(float|string|null $v): string
{
    return 'R$ ' . number_format((float) $v, 2, ',', '.');
}

/** Converte "1.234,56" ou "50" em float; retorna null se inválido/vazio. */
function parse_money(?string $s): ?float
{
    $s = trim((string) $s);
    if ($s === '') return null;
    $s = str_replace(['R$', ' '], '', $s);
    if (str_contains($s, ',')) $s = str_replace('.', '', $s);
    $s = str_replace(',', '.', $s);
    return is_numeric($s) && (float) $s >= 0 && (float) $s < 10000000 ? round((float) $s, 2) : null;
}

function render(string $view, array $data = []): void
{
    extract($data, EXTR_SKIP);
    ob_start();
    require __DIR__ . '/../views/' . $view . '.php';
    $content = ob_get_clean();
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    require __DIR__ . '/../views/layout.php';
}

function app_url(): string
{
    return rtrim((string) (getenv('APP_URL') ?: ''), '/');
}

/** URL de um arquivo estático com a data de modificação, para o navegador não usar cache antigo. */
function asset(string $file): string
{
    return '/assets/' . $file . '?v=' . (int) @filemtime(__DIR__ . '/../public/assets/' . $file);
}

/** Link do menu, destacando a página atual. */
function nav_link(string $href, string $label): string
{
    $path = rtrim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
    $current = $path === $href || ($href !== '/admin' && str_starts_with($path, $href . '/'));
    return '<a href="' . e($href) . '"' . ($current ? ' aria-current="page"' : '') . '>' . e($label) . '</a>';
}
