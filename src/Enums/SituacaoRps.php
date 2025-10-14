<?php

namespace BarueriNfe\Enums;

/**
 * Define os valores permitidos para a Situação do RPS no arquivo de lote.
 * Os valores 'E' para Enviado e 'C' para Cancelado são definidos pelo manual da prefeitura.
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
}