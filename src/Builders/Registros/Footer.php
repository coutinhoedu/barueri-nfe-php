<?php

namespace BarueriNfe\Builders\Registros;

use BarueriNfe\Utils\Formatter;

/**
 * Constrói o registro de Rodapé (Tipo 9) do arquivo de lote.
 * Layout RPS V4.4: 38 posições + fim de linha. O total de linhas inclui os
 * registros 1, 2, 3, 4, 5 e 9; o total do registro 3 inclui os valores VN.
 */
class Footer extends AbstratoRegistro
{
    private int $totalLinhas;
    private float $valorTotalServicos;
    private float $valorTotalRetencoes;

    public function __construct(int $totalLinhas, float $valorTotalServicos, float $valorTotalRetencoes)
    {
        $this->totalLinhas = $totalLinhas;
        $this->valorTotalServicos = $valorTotalServicos;
        $this->valorTotalRetencoes = $valorTotalRetencoes;
    }

    public function toString(): string
    {
        // Posição 001-001: Tipo de Registro, conteúdo fixo '9' [cite: 473]
        $line = '9';

        // Posição 002-008: Número Total de Linhas do Arquivo [cite: 473]
        $line .= Formatter::numero($this->totalLinhas, 7);

        // Posição 009-023: Valor Total dos Serviços contidos no Arquivo [cite: 473]
        $line .= Formatter::numero($this->valorTotalServicos, 15, 2);

        // Posição 024-038: Valor Total dos Valores contidos no registro 3 (Retenções) [cite: 473]
        $line .= Formatter::numero($this->valorTotalRetencoes, 15, 2);

        // Posição 039-039: Fim de Linha [cite: 473]
        $line .= "\r\n";

        return $line;
    }
}