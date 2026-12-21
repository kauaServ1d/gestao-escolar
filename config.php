<?php
/**
 * Configuração da aplicação e conexão com o banco de dados.
 *
 * As credenciais são lidas de variáveis de ambiente, com valores padrão
 * pensados para o XAMPP local (host localhost, usuário root, sem senha).
 * Em produção, defina DB_HOST, DB_NAME, DB_USER e DB_PASS no servidor
 * e nunca versione senhas reais neste arquivo.
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = getenv('DB_HOST') ?: 'localhost';
$db   = getenv('DB_NAME') ?: 'gestao_escolar';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') ?: '';

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$db};charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false, // prepared statements reais
        ]
    );
} catch (PDOException $e) {
    // Mensagem amigável para o usuário; o detalhe técnico fica no log.
    error_log('Erro de conexão com o banco: ' . $e->getMessage());
    http_response_code(503);
    exit(
        '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8">'
        . '<title>Erro de conexão</title></head><body style="font-family:sans-serif;padding:2rem">'
        . '<h1>Não foi possível conectar ao banco de dados.</h1>'
        . '<p>Verifique se o MySQL está iniciado no XAMPP e se o banco '
        . '<strong>gestao_escolar</strong> foi criado importando o arquivo '
        . '<strong>database.sql</strong> (veja o README).</p>'
        . '</body></html>'
    );
}

/** Escapa qualquer valor dinâmico antes de exibir no HTML. */
function e(?string $valor): string
{
    return htmlspecialchars($valor ?? '', ENT_QUOTES, 'UTF-8');
}

/** Guarda uma mensagem flash para exibir após o redirecionamento. */
function flash(string $tipo, string $mensagem): void
{
    $_SESSION['flash'] = ['tipo' => $tipo, 'mensagem' => $mensagem];
}

/** Retorna (e limpa) a mensagem flash, se houver. */
function pegarFlash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($flash) ? $flash : null;
}

/** Token CSRF para proteger os formulários POST. */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfCampo(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function csrfValido(): bool
{
    return isset($_POST['csrf_token'], $_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], (string) $_POST['csrf_token']);
}

/** Cabeçalho comum das páginas (menu de navegação). */
function cabecalho(string $titulo, string $paginaAtiva): void
{
    $flash = pegarFlash();
    ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($titulo) ?> — Gestão Escolar</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topo">
    <a class="logo" href="index.php">🎓 Gestão Escolar</a>
    <nav class="menu">
        <a href="index.php" class="<?= $paginaAtiva === 'dashboard' ? 'ativo' : '' ?>">Dashboard</a>
        <a href="alunos.php" class="<?= $paginaAtiva === 'alunos' ? 'ativo' : '' ?>">Alunos</a>
        <a href="turmas.php" class="<?= $paginaAtiva === 'turmas' ? 'ativo' : '' ?>">Turmas</a>
    </nav>
</header>
<main class="conteudo">
    <?php if ($flash): ?>
        <div class="alerta alerta-<?= e($flash['tipo']) ?>" role="alert">
            <?= e($flash['mensagem']) ?>
        </div>
    <?php endif; ?>
    <?php
}

/** Rodapé comum das páginas. */
function rodape(): void
{
    ?>
</main>
<footer class="rodape">
    <p>Sistema de Gestão Escolar — PHP + MySQL (PDO). Projeto de portfólio, dados de exemplo fictícios.</p>
</footer>
</body>
</html>
    <?php
}

/** Formata uma data do banco (Y-m-d) para exibição (d/m/Y). */
function formatarData(?string $data): string
{
    if (!$data) {
        return '—';
    }
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $data);
    return $dt ? $dt->format('d/m/Y') : e($data);
}
