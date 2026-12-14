<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/store.php';

const STATUS = ['open' => 'Aberto', 'working' => 'Em andamento', 'closed' => 'Resolvido'];
const PRIORITY = ['normal' => 'Normal', 'high' => 'Alta', 'urgent' => 'Urgente'];
const MOVES = [
    'open' => ['working' => 'Iniciar atendimento', 'closed' => 'Resolver'],
    'working' => ['open' => 'Voltar à fila', 'closed' => 'Resolver'],
    'closed' => ['open' => 'Reabrir'],
];

ini_set('session.use_strict_mode', '1');
session_name('turno_session');
session_set_cookie_params([
    'httponly' => true,
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax',
]);
session_start();
header('Cache-Control: no-store');

function h(string|int $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function input(array $source, string $key): string
{
    return is_string($source[$key] ?? null) ? trim($source[$key]) : '';
}

function navigate(string $to = '/'): never
{
    header('Location: ' . $to, true, 303);
    exit;
}

function notice(string $message): void
{
    $_SESSION['notice'] = $message;
}

function pageUrl(string $filter, string $search): string
{
    return '/?' . http_build_query(['status' => $filter, 'q' => $search]);
}

$database = openDatabase();
$owner = (int) ($_SESSION['owner'] ?? 0);
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['csrf'];
$filter = input($_GET, 'status');
$filter = isset(STATUS[$filter]) ? $filter : 'all';
$search = input($_GET, 'q');
$search = strlen($search) <= 240 ? $search : '';
$registration = input($_GET, 'view') === 'register';
$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, input($_POST, 'csrf'))) {
        http_response_code(403);
        exit('Formulário expirado. Volte e recarregue a página.');
    }
    $action = input($_POST, 'action');
    if ($owner === 0 && in_array($action, ['register', 'login'], true)) {
        $registration = $action === 'register';
        $email = strtolower(input($_POST, 'email'));
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            $password === '' || strlen($password) > 72 || str_contains($password, "\0")) {
            $error = 'Confira o e-mail e a senha digitados.';
        } elseif ($registration && preg_match('/\A.{8,}\z/us', $password) !== 1) {
            $error = 'Escolha uma senha com pelo menos 8 caracteres.';
        } elseif ($registration) {
            $query = $database->prepare('INSERT INTO users (email, password_hash) VALUES (?, ?)
                ON CONFLICT(email) DO NOTHING');
            $query->execute([$email, password_hash($password, PASSWORD_DEFAULT)]);
            if ($query->rowCount() === 1) {
                $owner = (int) $database->lastInsertId();
            } else {
                $error = 'Já existe uma conta com esse e-mail.';
            }
        } else {
            $query = $database->prepare('SELECT id, password_hash FROM users WHERE email = ?');
            $query->execute([$email]);
            $user = $query->fetch();
            if ($user && password_verify($password, $user['password_hash'])) {
                $owner = (int) $user['id'];
            } else {
                $error = 'E-mail ou senha incorretos.';
            }
        }
        if ($owner > 0) {
            session_regenerate_id(true);
            $_SESSION = ['owner' => $owner, 'email' => $email];
            navigate();
        }
        http_response_code(422);
    } elseif ($owner > 0 && $action === 'logout') {
        $_SESSION = [];
        session_regenerate_id(true);
        navigate();
    } elseif ($owner > 0 && $action === 'create') {
        $title = input($_POST, 'title');
        $description = input($_POST, 'description');
        $priority = input($_POST, 'priority');
        if (preg_match('/\A.{1,80}\z/us', $title) !== 1 ||
            preg_match('/\A.{0,1000}\z/us', $description) !== 1 || !isset(PRIORITY[$priority])) {
            $error = 'Informe um assunto válido, uma prioridade e uma descrição dentro do limite.';
            http_response_code(422);
        } else {
            $query = $database->prepare('INSERT INTO tickets (owner_id, title, description, priority)
                VALUES (?, ?, ?, ?)');
            $query->execute([$owner, $title, $description, $priority]);
            notice('Chamado criado.');
            navigate('/?status=open');
        }
    } elseif ($owner > 0 && $action === 'move') {
        $ticket = filter_var(input($_POST, 'ticket'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $from = input($_POST, 'from');
        $to = input($_POST, 'to');
        if ($ticket !== false && isset(MOVES[$from][$to])) {
            $query = $database->prepare('UPDATE tickets SET status = ? WHERE id = ? AND owner_id = ? AND status = ?');
            $query->execute([$to, $ticket, $owner, $from]);
            if ($query->rowCount() === 1) {
                notice('Chamado atualizado.');
                navigate(pageUrl($filter, $search));
            }
        }
        $error = 'Esse chamado está indisponível ou teve o status alterado em outra aba.';
        http_response_code(409);
    } else {
        http_response_code(400);
        exit('Ação inválida.');
    }
}

if ($owner > 0) {
    $counts = ticketCounts($database, $owner);
    $tickets = findTickets($database, $owner, $filter, $search);
    $notice = $_SESSION['notice'] ?? '';
    unset($_SESSION['notice']);
}
require dirname(__DIR__) . '/src/view.php';
