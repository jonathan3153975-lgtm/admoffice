-- ============================================================
-- Movimentação: valor pago + vínculo com parcelamentos
-- Executar depois de movimento_recorrencia.sql e parcelamento.sql
-- ============================================================

USE `jw_admin`;

-- Valor efetivamente pago (pode diferir do valor previsto por juros/descontos).
-- Mantemos `valor` (previsto) e `valor_pago` (efetivo) para contabilidade.
ALTER TABLE `tb_movimento_pessoal`
    ADD COLUMN `valor_pago` DECIMAL(12, 2) DEFAULT NULL AFTER `valor`;

-- Vínculo do movimento gerado a partir de um parcelamento.
-- Se as colunas já existirem, ignore o erro deste bloco ao reexecutar.
ALTER TABLE `tb_movimento_pessoal`
    ADD COLUMN `parcelamento_id` BIGINT UNSIGNED DEFAULT NULL AFTER `recorrencia_id`,
    ADD COLUMN `parcelamento_parcela` SMALLINT UNSIGNED DEFAULT NULL AFTER `parcelamento_id`,
    ADD UNIQUE KEY `uk_mov_parcelamento_parcela` (`parcelamento_id`, `parcelamento_parcela`),
    ADD CONSTRAINT `fk_mov_pessoal_parcelamento`
        FOREIGN KEY (`parcelamento_id`) REFERENCES `tb_parcelamento` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE;
