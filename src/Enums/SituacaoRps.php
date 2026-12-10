<?php

namespace BarueriNfe\Enums;

/**
 * Define os valores permitidos para a Situação do RPS no arquivo de lote.
 * Os valores 'E' para Enviado, 'C' para Cancelado e 'R' para Reenvio são definidos pelo manual da prefeitura.
 */
final class SituacaoRps
{
    /**
     * Indica que o RPS deve ser convertido em uma Nota Fiscal (Emissão).
     */
    public const ENVIADO = 'E';

    /**
     * Indica que o registro se refere ao cancelamento de uma Nota Fiscal existente.
     */
    public const CANCELADO = 'C';

    /**
     * Reenvio do RPS para correção de informação após rejeite pelo ADN (erro 262 se não houver rejeite).
     */
    public const REENVIO = 'R';
}
