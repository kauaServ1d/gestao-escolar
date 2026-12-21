-- ============================================================
-- Sistema de Gestão Escolar — banco de dados
-- Importe este arquivo no phpMyAdmin (XAMPP) ou via linha de
-- comando:  mysql -u root -p < database.sql
--
-- Todos os dados de exemplo são fictícios (nomes inventados e
-- e-mails @exemplo.com); nenhum dado pessoal real é usado.
-- ============================================================

CREATE DATABASE IF NOT EXISTS gestao_escolar
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE gestao_escolar;

-- ------------------------------------------------------------
-- Turmas
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS turmas (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome       VARCHAR(80)  NOT NULL,               -- ex.: "1º Ano A"
    turno      ENUM('Manhã', 'Tarde', 'Noite') NOT NULL DEFAULT 'Manhã',
    ano        SMALLINT UNSIGNED NOT NULL,          -- ano letivo, ex.: 2026
    criado_em  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_turma_nome_ano_turno (nome, ano, turno)
) ENGINE = InnoDB;

-- ------------------------------------------------------------
-- Alunos
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS alunos (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome            VARCHAR(120) NOT NULL,
    email           VARCHAR(160) NOT NULL,
    data_nascimento DATE         NOT NULL,
    turma_id        INT UNSIGNED NULL,
    status          ENUM('ativo', 'inativo') NOT NULL DEFAULT 'ativo',
    criado_em       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_aluno_email (email),
    KEY idx_aluno_turma (turma_id),
    KEY idx_aluno_status (status),
    -- ON DELETE SET NULL: ao excluir uma turma, os alunos dela NÃO são
    -- apagados; eles apenas ficam "sem turma" e podem ser realocados
    -- depois. Isso evita perda acidental de cadastros de alunos.
    CONSTRAINT fk_aluno_turma
        FOREIGN KEY (turma_id) REFERENCES turmas (id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE = InnoDB;

-- ------------------------------------------------------------
-- Dados de exemplo (fictícios)
-- ------------------------------------------------------------
INSERT INTO turmas (id, nome, turno, ano) VALUES
    (1, '1º Ano A', 'Manhã', 2026),
    (2, '1º Ano B', 'Tarde', 2026),
    (3, '2º Ano A', 'Manhã', 2026),
    (4, '3º Ano A', 'Noite', 2026)
ON DUPLICATE KEY UPDATE nome = VALUES(nome);

INSERT INTO alunos (nome, email, data_nascimento, turma_id, status) VALUES
    ('Ana Beatriz Souza',   'ana.souza@exemplo.com',    '2010-03-14', 1, 'ativo'),
    ('Bruno Carvalho Lima', 'bruno.lima@exemplo.com',   '2010-07-02', 1, 'ativo'),
    ('Carla Mendes Rocha',  'carla.rocha@exemplo.com',  '2010-11-25', 1, 'ativo'),
    ('Diego Ferreira Alves','diego.alves@exemplo.com',  '2009-05-19', 2, 'ativo'),
    ('Elisa Gomes Martins', 'elisa.martins@exemplo.com','2009-09-08', 2, 'inativo'),
    ('Felipe Ribeiro Costa','felipe.costa@exemplo.com', '2008-01-30', 3, 'ativo'),
    ('Gabriela Nunes Prado','gabriela.prado@exemplo.com','2008-06-17', 3, 'ativo'),
    ('Henrique Dias Vieira','henrique.vieira@exemplo.com','2007-12-05', 4, 'ativo'),
    ('Isabela Freitas Melo','isabela.melo@exemplo.com', '2007-04-22', 4, 'ativo'),
    ('João Pedro Barbosa',  'joao.barbosa@exemplo.com', '2010-08-11', NULL, 'ativo')
ON DUPLICATE KEY UPDATE nome = VALUES(nome);
