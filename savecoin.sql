CREATE DATABASE IF NOT EXISTS db_financas;
USE db_financas;

CREATE TABLE IF NOT EXISTS tb_usuarios (
    cd_usuario INT AUTO_INCREMENT PRIMARY KEY,
    nm_usuario VARCHAR(100) NOT NULL,
    ds_email VARCHAR(100) UNIQUE NOT NULL,
    ds_senha VARCHAR(255) NOT NULL
);

CREATE TABLE IF NOT EXISTS tb_contas (
    cd_conta INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    qt_saldo DECIMAL(15,2) DEFAULT 0.00,
    vl_moeda VARCHAR(3) DEFAULT 'BRL',
    
    CONSTRAINT fk_conta_usuario FOREIGN KEY (id_usuario) REFERENCES tb_usuarios(cd_usuario)
);

CREATE TABLE IF NOT EXISTS tb_transacoes (
    cd_transacao INT AUTO_INCREMENT PRIMARY KEY,
    id_conta INT NOT NULL,
    ds_tipo ENUM('recebimento', 'gasto', 'investimento') NOT NULL,
    nm_envolvido VARCHAR(100),
    ds_descricao VARCHAR(255),
    vl_transacao DECIMAL(15,2) NOT NULL,
    dt_transacao DATETIME DEFAULT CURRENT_TIMESTAMP,
    
    CONSTRAINT fk_transacao_conta FOREIGN KEY (id_conta) REFERENCES tb_contas(cd_conta)
);

CREATE TABLE IF NOT EXISTS tb_investimentos (
    cd_investimento INT AUTO_INCREMENT PRIMARY KEY,
    id_conta INT NOT NULL,
    nm_ativo VARCHAR(50) NOT NULL,
    vl_investido DECIMAL(15,2) NOT NULL,
    dt_investimento DATETIME DEFAULT CURRENT_TIMESTAMP,
    
    CONSTRAINT fk_investimento_conta FOREIGN KEY (id_conta) REFERENCES tb_contas(cd_conta)
);

CREATE TABLE IF NOT EXISTS tb_log_transacoes (
    id_log INT AUTO_INCREMENT PRIMARY KEY,
    id_conta INT,
    ds_acao VARCHAR(50),
    vl_transacao DECIMAL(15,2),
    dt_modificacao DATETIME DEFAULT CURRENT_TIMESTAMP
);

DROP TRIGGER IF EXISTS trg_atualiza_saldo_insert;
DELIMITER $$
CREATE TRIGGER trg_atualiza_saldo_insert
AFTER INSERT ON tb_transacoes
FOR EACH ROW
BEGIN
    IF NEW.ds_tipo = 'recebimento' THEN
        UPDATE tb_contas
        SET qt_saldo = qt_saldo + NEW.vl_transacao
        WHERE cd_conta = NEW.id_conta;
    ELSE
        UPDATE tb_contas
        SET qt_saldo = qt_saldo - NEW.vl_transacao
        WHERE cd_conta = NEW.id_conta;
    END IF;
    
    INSERT INTO tb_log_transacoes (id_conta, ds_acao, vl_transacao) 
    VALUES (NEW.id_conta, 'NOVA TRANSACAO', NEW.vl_transacao);
END $$
DELIMITER ;

DROP TRIGGER IF EXISTS trg_devolve_saldo_delete;
DELIMITER $$
CREATE TRIGGER trg_devolve_saldo_delete
AFTER DELETE ON tb_transacoes
FOR EACH ROW 
BEGIN
    IF OLD.ds_tipo = 'recebimento' THEN
        UPDATE tb_contas
        SET qt_saldo = qt_saldo - OLD.vl_transacao
        WHERE cd_conta = OLD.id_conta;
    ELSE
        UPDATE tb_contas
        SET qt_saldo = qt_saldo + OLD.vl_transacao
        WHERE cd_conta = OLD.id_conta;
    END IF;
    
    INSERT INTO tb_log_transacoes (id_conta, ds_acao, vl_transacao) 
    VALUES (OLD.id_conta, 'TRANSACAO EXCLUIDA', OLD.vl_transacao);
END $$
DELIMITER ;

INSERT IGNORE INTO tb_usuarios (cd_usuario, nm_usuario, ds_email, ds_senha) 
VALUES (1, 'Aluno Teste', 'teste@email.com', '123456');

INSERT IGNORE INTO tb_contas (cd_conta, id_usuario, qt_saldo) 
VALUES (1, 1, 1000.00);

INSERT INTO tb_transacoes (id_conta, ds_tipo, nm_envolvido, ds_descricao, vl_transacao)
VALUES 
(1, 'gasto', 'SUPERMERCADO', 'Compras do mês', 100.00),
(1, 'recebimento', 'PIX DE MATHEUS', 'Pagamento', 20.00),
(1, 'recebimento', 'SALARIO', 'Pagamento mensal', 600.00),
(1, 'gasto', 'PADARIA', 'Cafe da manha', 25.50);

SELECT * FROM tb_contas;
SELECT * FROM tb_transacoes ORDER BY dt_transacao DESC, cd_transacao DESC;
SELECT * FROM tb_log_transacoes;