<?php
/** Dashboard: indicadores gerais da escola. */

declare(strict_types=1);

require __DIR__ . '/config.php';

// Totais gerais em uma única consulta.
$totais = $pdo->query(
    "SELECT
        (SELECT COUNT(*) FROM alunos)                              AS total_alunos,
        (SELECT COUNT(*) FROM turmas)                              AS total_turmas,
        (SELECT COUNT(*) FROM alunos WHERE status = 'ativo')       AS alunos_ativos,
        (SELECT COUNT(*) FROM alunos WHERE status = 'inativo')     AS alunos_inativos,
        (SELECT COUNT(*) FROM alunos WHERE turma_id IS NULL)       AS sem_turma"
)->fetch();

// Alunos por turma (inclui turmas vazias graças ao LEFT JOIN).
$alunosPorTurma = $pdo->query(
    'SELECT t.nome, t.turno, t.ano, COUNT(a.id) AS total
       FROM turmas t
       LEFT JOIN alunos a ON a.turma_id = t.id
      GROUP BY t.id, t.nome, t.turno, t.ano
      ORDER BY total DESC, t.nome'
)->fetchAll();

$maiorTurma = 0;
foreach ($alunosPorTurma as $linha) {
    $maiorTurma = max($maiorTurma, (int) $linha['total']);
}

// Últimos alunos cadastrados.
$ultimosAlunos = $pdo->query(
    'SELECT a.nome, a.email, a.status, a.criado_em, t.nome AS turma_nome
       FROM alunos a
       LEFT JOIN turmas t ON t.id = a.turma_id
      ORDER BY a.id DESC
      LIMIT 5'
)->fetchAll();

cabecalho('Dashboard', 'dashboard');
?>

<h1>Dashboard</h1>
<p class="subtitulo">Visão geral de alunos e turmas cadastrados.</p>

<section class="cards">
    <article class="card">
        <span class="card-numero"><?= e((string) $totais['total_alunos']) ?></span>
        <span class="card-rotulo">Total de alunos</span>
    </article>
    <article class="card">
        <span class="card-numero"><?= e((string) $totais['total_turmas']) ?></span>
        <span class="card-rotulo">Total de turmas</span>
    </article>
    <article class="card">
        <span class="card-numero"><?= e((string) $totais['alunos_ativos']) ?></span>
        <span class="card-rotulo">Alunos ativos</span>
    </article>
    <article class="card">
        <span class="card-numero"><?= e((string) $totais['alunos_inativos']) ?></span>
        <span class="card-rotulo">Alunos inativos</span>
    </article>
    <article class="card">
        <span class="card-numero"><?= e((string) $totais['sem_turma']) ?></span>
        <span class="card-rotulo">Sem turma</span>
    </article>
</section>

<div class="grade-2">
    <section class="painel">
        <h2>Alunos por turma</h2>
        <?php if (!$alunosPorTurma): ?>
            <p class="vazio">Nenhuma turma cadastrada ainda. <a href="turmas.php?acao=novo">Cadastrar turma</a></p>
        <?php else: ?>
            <ul class="barras">
                <?php foreach ($alunosPorTurma as $turma): ?>
                    <?php $percentual = $maiorTurma > 0 ? round(((int) $turma['total'] / $maiorTurma) * 100) : 0; ?>
                    <li>
                        <div class="barra-cabecalho">
                            <span><?= e($turma['nome']) ?> · <?= e($turma['turno']) ?> · <?= e((string) $turma['ano']) ?></span>
                            <strong><?= e((string) $turma['total']) ?></strong>
                        </div>
                        <div class="barra-trilha">
                            <div class="barra-preenchimento" style="width: <?= e((string) $percentual) ?>%"></div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="painel">
        <h2>Últimos alunos cadastrados</h2>
        <?php if (!$ultimosAlunos): ?>
            <p class="vazio">Nenhum aluno cadastrado ainda. <a href="alunos.php?acao=novo">Cadastrar aluno</a></p>
        <?php else: ?>
            <div class="tabela-rolavel">
                <table>
                    <thead>
                        <tr><th>Nome</th><th>Turma</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ultimosAlunos as $aluno): ?>
                            <tr>
                                <td>
                                    <?= e($aluno['nome']) ?><br>
                                    <small class="muted"><?= e($aluno['email']) ?></small>
                                </td>
                                <td><?= e($aluno['turma_nome'] ?? 'Sem turma') ?></td>
                                <td><span class="selo selo-<?= e($aluno['status']) ?>"><?= e(ucfirst($aluno['status'])) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="acoes-rodape"><a class="botao botao-secundario" href="alunos.php">Ver todos os alunos</a></p>
        <?php endif; ?>
    </section>
</div>

<?php rodape(); ?>
