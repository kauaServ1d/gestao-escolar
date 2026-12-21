# 🎓 Sistema de Gestão Escolar

Sistema web para cadastro e organização de **alunos e turmas** de uma escola, desenvolvido em **PHP + MySQL** sem frameworks — apenas PHP puro com PDO e prepared statements.

Projeto de portfólio de **Kauã Silva de Souza Levino** ([@kauaServ1d](https://github.com/kauaServ1d)), Técnico em Desenvolvimento de Sistemas.

> Todos os dados de exemplo são fictícios (nomes inventados e e-mails `@exemplo.com`). Nenhum dado pessoal real é utilizado.

## ✨ Funcionalidades

- **Dashboard** com indicadores: total de alunos, total de turmas, alunos ativos/inativos, alunos sem turma, gráfico de barras de alunos por turma e últimos alunos cadastrados.
- **CRUD completo de alunos**: cadastrar, listar, editar e excluir, com nome, e-mail, data de nascimento, turma (select carregado do banco) e status (ativo/inativo).
- **Busca e filtros** na lista de alunos: por nome ou e-mail, por status e por turma (incluindo "sem turma").
- **CRUD de turmas**: nome, turno (Manhã/Tarde/Noite) e ano letivo, com a quantidade de alunos de cada turma e atalho para ver os alunos dela.
- **Validação de formulários** no servidor (nome, e-mail válido e único, data de nascimento não futura, turno/ano válidos, turma existente), mantendo os dados digitados quando há erro.
- **Mensagens de sucesso/erro** (flash via sessão) após cada operação.
- **Confirmação antes de excluir** alunos e turmas.
- **Interface responsiva** em tema escuro azul-marinho, só com CSS puro.

## 🛠️ Tecnologias

- **PHP 8+** (sem frameworks, sem dependências externas)
- **MySQL / MariaDB** com **PDO** e prepared statements (proteção contra SQL injection)
- **HTML5 + CSS3** (responsivo, sem bibliotecas)
- Segurança: escape de saída com `htmlspecialchars` em toda saída dinâmica, token CSRF nos formulários POST e credenciais via variáveis de ambiente

## 🚀 Como rodar no XAMPP

### Pré-requisitos

- [XAMPP](https://www.apachefriends.org/pt_br/index.html) instalado (Apache + MySQL/MariaDB)

### Passo a passo

1. **Inicie o XAMPP** e ligue os serviços **Apache** e **MySQL** no painel de controle.

2. **Importe o banco de dados:**
   - Abra o phpMyAdmin em `http://localhost/phpmyadmin`
   - Clique na aba **Importar**, selecione o arquivo [`database.sql`](database.sql) deste projeto e clique em **Executar**.
   - Isso cria o banco `gestao_escolar`, as tabelas `turmas` e `alunos` e insere dados de exemplo fictícios.
   - Alternativa via terminal: `mysql -u root -p < database.sql`

3. **Copie a pasta do projeto** para dentro da pasta `htdocs` do XAMPP, com o nome `gestao-escolar`:
   - Windows: `C:\xampp\htdocs\gestao-escolar`
   - Linux: `/opt/lampp/htdocs/gestao-escolar`
   - macOS: `/Applications/XAMPP/htdocs/gestao-escolar`

4. **Acesse no navegador:**

   ```
   http://localhost/gestao-escolar
   ```

Pronto! O dashboard abre com os dados de exemplo. A conexão padrão já está configurada para o XAMPP local (host `localhost`, banco `gestao_escolar`, usuário `root`, senha vazia) — veja [`config.php`](config.php).

### Configuração opcional (variáveis de ambiente)

Se o seu MySQL usar outras credenciais, defina as variáveis de ambiente `DB_HOST`, `DB_NAME`, `DB_USER` e `DB_PASS` no servidor em vez de editar o código. Sem elas, valem os padrões do XAMPP citados acima.

## 🗄️ Banco de dados

| Tabela   | Campos principais                                                                 |
|----------|-----------------------------------------------------------------------------------|
| `turmas` | `id`, `nome`, `turno` (Manhã/Tarde/Noite), `ano`, `criado_em`                     |
| `alunos` | `id`, `nome`, `email` (único), `data_nascimento`, `turma_id` (FK), `status` (ativo/inativo), `criado_em` |

A chave estrangeira `alunos.turma_id → turmas.id` usa **`ON DELETE SET NULL`**: ao excluir uma turma, os alunos dela **não são apagados** — eles apenas ficam "sem turma" e podem ser realocados depois. Isso evita a perda acidental de cadastros.

## 📁 Estrutura de arquivos

```
gestao-escolar/
├── index.php        # Dashboard com indicadores
├── alunos.php       # CRUD de alunos (lista, busca, filtros, formulário)
├── turmas.php       # CRUD de turmas
├── config.php       # Conexão PDO, sessão, flash, CSRF e layout comum
├── database.sql     # Criação do banco, tabelas e dados de exemplo
├── assets/
│   └── style.css    # Tema escuro azul-marinho responsivo
└── README.md
```

## 💡 Possíveis melhorias futuras

- Login de administrador com senhas hasheadas (`password_hash`)
- Paginação na lista de alunos
- Exportação de relatórios (CSV/PDF)
- Módulo de notas e frequência por disciplina

## 👤 Autor

**Kauã Silva de Souza Levino** — Técnico em Desenvolvimento de Sistemas
GitHub: [@kauaServ1d](https://github.com/kauaServ1d)
