<?php

declare(strict_types=1);

require __DIR__ . '/Game.php';
require __DIR__ . '/Repo.php';
require __DIR__ . '/Upload.php';
require __DIR__ . '/Icons.php';
require __DIR__ . '/Ai/AiClient.php';
require __DIR__ . '/Ai/CardGenerator.php';
require __DIR__ . '/Ai/DemoClient.php';
require __DIR__ . '/Ai/ClaudeClient.php';
require __DIR__ . '/layout.php';
require __DIR__ . '/demo.php';

if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require __DIR__ . '/../vendor/autoload.php';
}

$config = [
    'db_path'    => getenv('GAME_DB') ?: __DIR__ . '/../storage/game.sqlite',
    'upload_dir' => getenv('GAME_UPLOADS') ?: __DIR__ . '/../storage/uploads',
    'admin_pin'  => getenv('GAME_ADMIN_PIN') ?: '1234',
    'theme'      => getenv('GAME_THEME') ?: 'vertice',
    'timezone'   => getenv('GAME_TZ') ?: 'America/Sao_Paulo',
    'ai_model'   => getenv('GAME_AI_MODEL') ?: 'claude-opus-5-5',
    // Demo mode exists for screenshots and local walkthroughs only: it unlocks
    // ?theme= and ?demo= on the kiosk and skips the admin PIN. Never set it at an event.
    'demo'       => getenv('GAME_DEMO') === '1',
];

const SETTING_DEFAULTS = [
    'grid'         => '4x4',
    'max_errors'   => '6',
    'time_limit'   => '90',
    'idle_seconds' => '40',
];

date_default_timezone_set($config['timezone']);

header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

function db(): PDO
{
    static $pdo = null;
    global $config;

    if ($pdo === null) {
        $isNew = !file_exists($config['db_path']);
        @mkdir(dirname($config['db_path']), 0775, true);
        $pdo = new PDO('sqlite:' . $config['db_path'], null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');
        if ($isNew) {
            $pdo->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
            $pdo->exec(file_get_contents(__DIR__ . '/../database/seed.sql'));
        }
    }

    return $pdo;
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Translated UI string. Placeholders look like {name}. */
function t(string $key, array $vars = []): string
{
    static $strings = null;
    $strings ??= require __DIR__ . '/../lang/pt-BR.php';
    $text = $strings[$key] ?? $key;
    foreach ($vars as $name => $value) {
        $text = str_replace('{' . $name . '}', (string) $value, $text);
    }

    return $text;
}

function setting(string $key): string
{
    global $config;
    $stmt = db()->prepare('SELECT value FROM settings WHERE key = ?');
    $stmt->execute([$key]);
    $value = $stmt->fetchColumn();
    if ($value !== false) {
        return (string) $value;
    }

    return $key === 'theme' ? $config['theme'] : SETTING_DEFAULTS[$key];
}

function set_setting(string $key, string $value): void
{
    db()->prepare('INSERT INTO settings (key, value) VALUES (?, ?) ON CONFLICT (key) DO UPDATE SET value = excluded.value')
        ->execute([$key, $value]);
}

function themes(): array
{
    static $themes = null;

    return $themes ??= require __DIR__ . '/../config/themes.php';
}

/** Active theme key. Demo mode lets ?theme= switch it for the session. */
function theme_key(): string
{
    global $config;
    if ($config['demo'] && isset($_GET['theme'], themes()[$_GET['theme']])) {
        $_SESSION['demo_theme'] = $_GET['theme'];
    }
    $key = ($config['demo'] ? ($_SESSION['demo_theme'] ?? null) : null) ?? setting('theme');

    return isset(themes()[$key]) ? $key : array_key_first(themes());
}

function theme(): array
{
    return themes()[theme_key()];
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function require_csrf(): void
{
    $sent = (string) ($_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit(t('error.csrf'));
    }
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function flash(?string $message = null, string $kind = 'ok'): ?array
{
    if ($message !== null) {
        $_SESSION['flash'] = ['message' => $message, 'kind' => $kind];

        return null;
    }
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return $flash;
}

function is_admin(): bool
{
    global $config;

    return $config['demo'] || !empty($_SESSION['admin']);
}

function require_admin(): void
{
    if (!is_admin()) {
        redirect('/admin/index.php');
    }
}

/** Public URL of a card image: bundled art is static, uploads go through media.php. */
function card_image_url(?string $image): ?string
{
    if ($image === null || $image === '') {
        return null;
    }

    return str_starts_with($image, 'art/') ? '/' . $image : '/media.php?f=' . rawurlencode($image);
}

function ai_client(): AiClient
{
    global $config;
    if (class_exists(\Anthropic\Client::class) && getenv('ANTHROPIC_API_KEY')) {
        return new ClaudeClient($config['ai_model']);
    }

    return new DemoClient();
}
