<?php
/**
 * CRUD de alunos: listar (com busca e filtros), cadastrar, editar e excluir.
 *
 * Rotas simples via query string:
 *   alunos.php                 -> lista
 *   alunos.php?acao=novo       -> formulário de cadastro
 *   alunos.php?acao=editar&id= -> formulário de edição
 * Excluir e salvar são feitos via POST (com token CSRF).
 */

declare(strict_types=1);

require __DIR__ . '/config.php';

$acao = $_GET['acao'] ?? 'listar';
$erros = [];
$aluno = [
    'id' => null, 'nome' => '', 'email' => '',
    'data_nascimento' => '', 'turma_id' => '', 'status' => 'ativo',
];

// Turmas para o <select> do formulário e para o filtro da lista.
$turmas = $pdo->query('SELECT id, nome, turno, ano FROM turmas ORDER BY ano DESC, nome')->fetchAll();

/** Valida os dados do formulário; retorna lista de erros (vazia = válido). */
function validarAluno(PDO $pdo, array $dados, ?int $idAtual): array
{
    $erros = [];

    if (mb_strlen(trim($dados['nome'])) < 3) {
        $erros[] = 'Informe o nome completo do aluno (mínimo de 3 caracteres).';
    }

    if (!filter_var($dados['email'], FILTER_VALIDATE_EMAIL)) {
        $erros[] = 'Informe um e-mail válido.';
    } else {
        // E-mail é único no banco; confere antes para dar mensagem clara.
        $stmt = $pdo->prepare('SELECT id FROM alunos WHERE email = ? AND id <> ?');
        $stmt->execute([$dados['email'], $idAtual ?? 0]);
        if ($stmt->fetch()) {
            $erros[] = 'Já existe um aluno cadastrado com este e-mail.';
        }
    }

    $nascimento = DateTimeImmutable::createFromFormat('Y-m-d', $dados['data_nascimento']);
    if (!$nascimento || $nascimento->format('Y-m-d') !== $dados['data_nascimento']) {
        $erros[] = 'Informe uma data de nascimento válida.';
    } elseif ($nascimento > new DateTimeImmutable('today')) {
        $erros[] = 'A data de nascimento não pode estar no futuro.';
    }

    if (!in_array($dados['status'], ['ativo', 'inativo'], true)) {
        $erros[] = 'Status inválido.';
    }

    if ($dados['turma_id'] !== '') {
        $stmt = $pdo->prepare('SELECT id FROM turmas WHERE id = ?');
        $stmt->execute([(int) $dados['turma_id']]);
        if (!$stmt->fetch()) {
            $erros[] = 'A turma selecionada não existe.';
        }
    }

    return $erros;
}

// ---------------------------------------------------------------------
// POST: salvar (novo/editar) ou excluir
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValido()) {
        flash('erro', 'Sessão expirada. Tente novamente.');
        header('Location: alunos.php');
        exit;
    }

    $postAcao = $_POST['acao'] ?? '';

    if ($postAcao === 'excluir') {
        $stmt = $pdo->prepare('DELETE FROM alunos WHERE id = ?');
        $stmt->execute([(int) ($_POST['id'] ?? 0)]);
        flash(
            $stmt->rowCount() > 0 ? 'sucesso' : 'erro',
            $stmt->rowCount() > 0 ? 'Aluno excluído com sucesso.' : 'Aluno não encontrado.'
        );
        header('Location: alunos.php');
        exit;
    }

    if ($postAcao === 'salvar') {
        $aluno = [
            'id'              => isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : null,
            'nome'            => trim((string) ($_POST['nome'] ?? '')),
            'email'           => trim((string) ($_POST['email'] ?? '')),
            'data_nascimento' => trim((string) ($_POST['data_nascimento'] ?? '')),
            'turma_id'        => trim((string) ($_POST['turma_id'] ?? '')),
            'status'          => (string) ($_POST['status'] ?? 'ativo'),
        ];

        $erros = validarAluno($pdo, $aluno, $aluno['id']);

        if (!$erros) {
            $turmaId = $aluno['turma_id'] === '' ? null : (int) $aluno['turma_id'];
            if ($aluno['id'] === null) {
                $stmt = $pdo->prepare(
                    'INSERT INTO alunos (nome, email, data_nascimento, turma_id, status)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([$aluno['nome'], $aluno['email'], $aluno['data_nascimento'], $turmaId, $aluno['status']]);
                flash('sucesso', 'Aluno cadastrado com sucesso.');
            } else {
                $stmt = $pdo->prepare(
                    'UPDATE alunos SET nome = ?, email = ?, data_nascimento = ?, turma_id = ?, status = ?
                      WHERE id = ?'
                );
                $stmt->execute([$aluno['nome'], $aluno['email'], $aluno['data_nascimento'], $turmaId, $aluno['status'], $aluno['id']]);
                flash('sucesso', 'Aluno atualizado com sucesso.');
            }
            header('Location: alunos.php');
            exit;
        }

        // Com erros, volta para o formulário mantendo o que foi digitado.
        $acao = $aluno['id'] === null ? 'novo' : 'editar';
    }
}

// ---------------------------------------------------------------------
// GET editar: carrega o aluno do banco
// ---------------------------------------------------------------------
if ($acao === 'editar' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $stmt = $pdo->prepare('SELECT * FROM alunos WHERE id = ?');
    $stmt->execute([(int) ($_GET['id'] ?? 0)]);
    $encontrado = $stmt->fetch();
    if (!$encontrado) {
        flash('erro', 'Aluno não encontrado.');
        header('Location: alunos.php');
        exit;
    }
    $aluno = $encontrado;
    $aluno['turma_id'] = $aluno['turma_id'] === null ? '' : (string) $aluno['turma_id'];
}

// ---------------------------------------------------------------------
// Formulário (novo / editar)
// ---------------------------------------------------------------------
if ($acao === 'novo' || $acao === 'editar') {
    $editando = $acao === 'editar';
    cabecalho($editando ? 'Editar aluno' : 'Novo aluno', 'alunos');
    ?>
    <h1><?= $editando ? 'Editar aluno' : 'Novo aluno' ?></h1>

    <?php if ($erros): ?>
        <div class="alerta alerta-erro" role="alert">
            <ul class="lista-erros">
                <?php foreach ($erros as $erro): ?>
                    <li><?= e($erro) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form class="formulario" method="post" action="alunos.php">
        <?= csrfCampo() ?>
        <input type="hidden" name="acao" value="salvar">
        <input type="hidden" name="id" value="<?= e((string) ($aluno['id'] ?? '')) ?>">

        <label>
            Nome completo *
            <input type="text" name="nome" required maxlength="120"
                   value="<?= e((string) $aluno['nome']) ?>" placeholder="Ex.: Ana Beatriz Souza">
        </label>

        <label>
            E-mail *
            <input type="email" name="email" required maxlength="160"
                   value="<?= e((string) $aluno['email']) ?>" placeholder="aluno@exemplo.com">
        </label>

        <div class="grade-2">
            <label>
                Data de nascimento *
                <input type="date" name="data_nascimento" required
                       max="<?= e(date('Y-m-d')) ?>"
                       value="<?= e((string) $aluno['data_nascimento']) ?>">
            </label>

            <label>
                Status *
                <select name="status" required>
                    <option value="ativo" <?= $aluno['status'] === 'ativo' ? 'selected' : '' ?>>Ativo</option>
                    <option value="inativo" <?= $aluno['status'] === 'inativo' ? 'selected' : '' ?>>Inativo</option>
                </select>
            </label>
        </div>

        <label>
            Turma
            <select name="turma_id">
                <option value="">Sem turma</option>
                <?php foreach ($turmas as $turma): ?>
                    <option value="<?= e((string) $turma['id']) ?>"
                        <?= (string) $aluno['turma_id'] === (string) $turma['id'] ? 'selected' : '' ?>>
                        <?= e($turma['nome']) ?> — <?= e($turma['turno']) ?> (<?= e((string) $turma['ano']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (!$turmas): ?>
                <small class="muted">Nenhuma turma cadastrada. <a href="turmas.php?acao=novo">Cadastre uma turma primeiro</a> ou salve o aluno sem turma.</small>
            <?php endif; ?>
        </label>

        <div class="acoes-formulario">
            <button class="botao" type="submit"><?= $editando ? 'Salvar alterações' : 'Cadastrar aluno' ?></button>
            <a class="botao botao-secundario" href="alunos.php">Cancelar</a>
        </div>
    </form>
    <?php
    rodape();
    exit;
}

// ---------------------------------------------------------------------
// Lista com busca por nome/e-mail e filtros de status e turma
// ---------------------------------------------------------------------
$busca  = trim((string) ($_GET['busca'] ?? ''));
$status = (string) ($_GET['status'] ?? '');
$turmaFiltro = (string) ($_GET['turma_id'] ?? '');

$where  = [];
$params = [];

if ($busca !== '') {
    $where[] = '(a.nome LIKE ? OR a.email LIKE ?)';
    $params[] = '%' . $busca . '%';
    $params[] = '%' . $busca . '%';
}
if (in_array($status, ['ativo', 'inativo'], true)) {
    $where[] = 'a.status = ?';
    $params[] = $status;
}
if ($turmaFiltro === 'sem') {
    $where[] = 'a.turma_id IS NULL';
} elseif ($turmaFiltro !== '' && ctype_digit($turmaFiltro)) {
    $where[] = 'a.turma_id = ?';
    $params[] = (int) $turmaFiltro;
}

$sql = 'SELECT a.*, t.nome AS turma_nome
          FROM alunos a
          LEFT JOIN turmas t ON t.id = a.turma_id'
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . ' ORDER BY a.nome';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$alunos = $stmt->fetchAll();

cabecalho('Alunos', 'alunos');
?>

<div class="cabecalho-pagina">
    <div>
        <h1>Alunos</h1>
        <p class="subtitulo"><?= e((string) count($alunos)) ?> aluno(s) encontrado(s).</p>
    </div>
    <a class="botao" href="alunos.php?acao=novo">+ Novo aluno</a>
</div>

<form class="filtros" method="get" action="alunos.php">
    <input type="search" name="busca" value="<?= e($busca) ?>"
           placeholder="Buscar por nome ou e-mail..." aria-label="Buscar por nome ou e-mail">
    <select name="status" aria-label="Filtrar por status">
        <option value="">Todos os status</option>
        <option value="ativo" <?= $status === 'ativo' ? 'selected' : '' ?>>Ativos</option>
        <option value="inativo" <?= $status === 'inativo' ? 'selected' : '' ?>>Inativos</option>
    </select>
    <select name="turma_id" aria-label="Filtrar por turma">
        <option value="">Todas as turmas</option>
        <option value="sem" <?= $turmaFiltro === 'sem' ? 'selected' : '' ?>>Sem turma</option>
        <?php foreach ($turmas as $turma): ?>
            <option value="<?= e((string) $turma['id']) ?>"
                <?= $turmaFiltro === (string) $turma['id'] ? 'selected' : '' ?>>
                <?= e($turma['nome']) ?> — <?= e($turma['turno']) ?> (<?= e((string) $turma['ano']) ?>)
            </option>
        <?php endforeach; ?>
    </select>
    <button class="botao botao-secundario" type="submit">Filtrar</button>
    <?php if ($busca !== '' || $status !== '' || $turmaFiltro !== ''): ?>
        <a class="botao botao-secundario" href="alunos.php">Limpar</a>
    <?php endif; ?>
</form>

<?php if (!$alunos): ?>
    <p class="vazio">Nenhum aluno encontrado. <a href="alunos.php?acao=novo">Cadastrar o primeiro aluno</a></p>
<?php else: ?>
    <div class="tabela-rolavel">
        <table>
            <thead>
                <tr>
                    <th>Nome</th><th>E-mail</th><th>Nascimento</th>
                    <th>Turma</th><th>Status</th><th class="col-acoes">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($alunos as $item): ?>
                    <tr>
                        <td><?= e($item['nome']) ?></td>
                        <td><?= e($item['email']) ?></td>
                        <td><?= e(formatarData($item['data_nascimento'])) ?></td>
                        <td><?= e($item['turma_nome'] ?? 'Sem turma') ?></td>
                        <td><span class="selo selo-<?= e($item['status']) ?>"><?= e(ucfirst($item['status'])) ?></span></td>
                        <td class="col-acoes">
                            <a class="botao botao-pequeno botao-secundario"
                               href="alunos.php?acao=editar&amp;id=<?= e((string) $item['id']) ?>">Editar</a>
                            <form class="form-inline" method="post" action="alunos.php"
                                  onsubmit="return confirm('Excluir o aluno <?= e(addslashes($item['nome'])) ?>? Esta ação não pode ser desfeita.');">
                                <?= csrfCampo() ?>
                                <input type="hidden" name="acao" value="excluir">
                                <input type="hidden" name="id" value="<?= e((string) $item['id']) ?>">
                                <button class="botao botao-pequeno botao-perigo" type="submit">Excluir</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php rodape(); ?>
