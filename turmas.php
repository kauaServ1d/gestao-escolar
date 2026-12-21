<?php
/**
 * CRUD simples de turmas: listar, cadastrar, editar e excluir.
 *
 * Ao excluir uma turma, os alunos dela ficam "sem turma"
 * (a chave estrangeira usa ON DELETE SET NULL — veja database.sql).
 */

declare(strict_types=1);

require __DIR__ . '/config.php';

$acao = $_GET['acao'] ?? 'listar';
$erros = [];
$turma = ['id' => null, 'nome' => '', 'turno' => 'Manhã', 'ano' => date('Y')];
$turnos = ['Manhã', 'Tarde', 'Noite'];

/** Valida os dados do formulário; retorna lista de erros (vazia = válido). */
function validarTurma(PDO $pdo, array $dados, ?int $idAtual, array $turnos): array
{
    $erros = [];

    if (mb_strlen(trim($dados['nome'])) < 2) {
        $erros[] = 'Informe o nome da turma (ex.: 1º Ano A).';
    }

    if (!in_array($dados['turno'], $turnos, true)) {
        $erros[] = 'Selecione um turno válido.';
    }

    $ano = filter_var($dados['ano'], FILTER_VALIDATE_INT);
    if ($ano === false || $ano < 2000 || $ano > 2100) {
        $erros[] = 'Informe um ano letivo válido (entre 2000 e 2100).';
    }

    if (!$erros) {
        // Não permite duas turmas iguais (nome + ano + turno).
        $stmt = $pdo->prepare(
            'SELECT id FROM turmas WHERE nome = ? AND ano = ? AND turno = ? AND id <> ?'
        );
        $stmt->execute([$dados['nome'], (int) $dados['ano'], $dados['turno'], $idAtual ?? 0]);
        if ($stmt->fetch()) {
            $erros[] = 'Já existe uma turma com este nome, ano e turno.';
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
        header('Location: turmas.php');
        exit;
    }

    $postAcao = $_POST['acao'] ?? '';

    if ($postAcao === 'excluir') {
        $stmt = $pdo->prepare('DELETE FROM turmas WHERE id = ?');
        $stmt->execute([(int) ($_POST['id'] ?? 0)]);
        flash(
            $stmt->rowCount() > 0 ? 'sucesso' : 'erro',
            $stmt->rowCount() > 0
                ? 'Turma excluída. Os alunos dela ficaram sem turma.'
                : 'Turma não encontrada.'
        );
        header('Location: turmas.php');
        exit;
    }

    if ($postAcao === 'salvar') {
        $turma = [
            'id'    => isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : null,
            'nome'  => trim((string) ($_POST['nome'] ?? '')),
            'turno' => (string) ($_POST['turno'] ?? ''),
            'ano'   => trim((string) ($_POST['ano'] ?? '')),
        ];

        $erros = validarTurma($pdo, $turma, $turma['id'], $turnos);

        if (!$erros) {
            if ($turma['id'] === null) {
                $stmt = $pdo->prepare('INSERT INTO turmas (nome, turno, ano) VALUES (?, ?, ?)');
                $stmt->execute([$turma['nome'], $turma['turno'], (int) $turma['ano']]);
                flash('sucesso', 'Turma cadastrada com sucesso.');
            } else {
                $stmt = $pdo->prepare('UPDATE turmas SET nome = ?, turno = ?, ano = ? WHERE id = ?');
                $stmt->execute([$turma['nome'], $turma['turno'], (int) $turma['ano'], $turma['id']]);
                flash('sucesso', 'Turma atualizada com sucesso.');
            }
            header('Location: turmas.php');
            exit;
        }

        $acao = $turma['id'] === null ? 'novo' : 'editar';
    }
}

// ---------------------------------------------------------------------
// GET editar: carrega a turma do banco
// ---------------------------------------------------------------------
if ($acao === 'editar' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $stmt = $pdo->prepare('SELECT * FROM turmas WHERE id = ?');
    $stmt->execute([(int) ($_GET['id'] ?? 0)]);
    $encontrada = $stmt->fetch();
    if (!$encontrada) {
        flash('erro', 'Turma não encontrada.');
        header('Location: turmas.php');
        exit;
    }
    $turma = $encontrada;
}

// ---------------------------------------------------------------------
// Formulário (novo / editar)
// ---------------------------------------------------------------------
if ($acao === 'novo' || $acao === 'editar') {
    $editando = $acao === 'editar';
    cabecalho($editando ? 'Editar turma' : 'Nova turma', 'turmas');
    ?>
    <h1><?= $editando ? 'Editar turma' : 'Nova turma' ?></h1>

    <?php if ($erros): ?>
        <div class="alerta alerta-erro" role="alert">
            <ul class="lista-erros">
                <?php foreach ($erros as $erro): ?>
                    <li><?= e($erro) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form class="formulario" method="post" action="turmas.php">
        <?= csrfCampo() ?>
        <input type="hidden" name="acao" value="salvar">
        <input type="hidden" name="id" value="<?= e((string) ($turma['id'] ?? '')) ?>">

        <label>
            Nome da turma *
            <input type="text" name="nome" required maxlength="80"
                   value="<?= e((string) $turma['nome']) ?>" placeholder="Ex.: 1º Ano A">
        </label>

        <div class="grade-2">
            <label>
                Turno *
                <select name="turno" required>
                    <?php foreach ($turnos as $turno): ?>
                        <option value="<?= e($turno) ?>" <?= $turma['turno'] === $turno ? 'selected' : '' ?>>
                            <?= e($turno) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>
                Ano letivo *
                <input type="number" name="ano" required min="2000" max="2100"
                       value="<?= e((string) $turma['ano']) ?>">
            </label>
        </div>

        <div class="acoes-formulario">
            <button class="botao" type="submit"><?= $editando ? 'Salvar alterações' : 'Cadastrar turma' ?></button>
            <a class="botao botao-secundario" href="turmas.php">Cancelar</a>
        </div>
    </form>
    <?php
    rodape();
    exit;
}

// ---------------------------------------------------------------------
// Lista de turmas com a quantidade de alunos de cada uma
// ---------------------------------------------------------------------
$turmas = $pdo->query(
    'SELECT t.*, COUNT(a.id) AS total_alunos
       FROM turmas t
       LEFT JOIN alunos a ON a.turma_id = t.id
      GROUP BY t.id
      ORDER BY t.ano DESC, t.nome'
)->fetchAll();

cabecalho('Turmas', 'turmas');
?>

<div class="cabecalho-pagina">
    <div>
        <h1>Turmas</h1>
        <p class="subtitulo"><?= e((string) count($turmas)) ?> turma(s) cadastrada(s).</p>
    </div>
    <a class="botao" href="turmas.php?acao=novo">+ Nova turma</a>
</div>

<?php if (!$turmas): ?>
    <p class="vazio">Nenhuma turma cadastrada. <a href="turmas.php?acao=novo">Cadastrar a primeira turma</a></p>
<?php else: ?>
    <div class="tabela-rolavel">
        <table>
            <thead>
                <tr>
                    <th>Nome</th><th>Turno</th><th>Ano</th>
                    <th>Alunos</th><th class="col-acoes">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($turmas as $item): ?>
                    <tr>
                        <td><?= e($item['nome']) ?></td>
                        <td><?= e($item['turno']) ?></td>
                        <td><?= e((string) $item['ano']) ?></td>
                        <td>
                            <a href="alunos.php?turma_id=<?= e((string) $item['id']) ?>">
                                <?= e((string) $item['total_alunos']) ?> aluno(s)
                            </a>
                        </td>
                        <td class="col-acoes">
                            <a class="botao botao-pequeno botao-secundario"
                               href="turmas.php?acao=editar&amp;id=<?= e((string) $item['id']) ?>">Editar</a>
                            <form class="form-inline" method="post" action="turmas.php"
                                  onsubmit="return confirm('Excluir a turma <?= e(addslashes($item['nome'])) ?>? Os alunos dela ficarão sem turma.');">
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
