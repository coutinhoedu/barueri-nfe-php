<?php

namespace Barueri\Builders\Registros;

use Barueri\DTO\Retencao;
use Barueri\Utils\Formatter;

class DetalheRetencao
{
    private Retencao $retencao;

    public function __construct(Retencao $retencao)
    {
        $this->retencao = $retencao;
    }

    public function build(): string
    {
        // 1. Tipo do Registro (Pos 1) - Fixo "3" 
        $line = '3';

        // 2. Código de Outros Valores (Pos 2-3) 
        // Ex: "01", "02", "VN"
        $line .= Formatter::texto($this->retencao->codigo, 2);

        // 3. Valor (Pos 4-18) - 15 posições, zeros à esquerda, sem vírgula 
        $line .= Formatter::numero($this->retencao->valor, 15, 2);

        // 4. Fim de Linha (Pos 19) 
        $line .= "\r\n";

        return $line;
    }
}