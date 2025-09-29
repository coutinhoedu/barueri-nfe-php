<?php

namespace BarueriNfe\Builders\Registros;

use BarueriNfe\Utils\Formatter;
use DateTimeInterface;

class Header extends AbstratoRegistro
{
    private string $inscricaoMunicipal;
    private DateTimeInterface $dataInicio;
    private DateTimeInterface $dataFim;

    public function __construct(string $inscricaoMunicipal, DateTimeInterface $dataInicio, DateTimeInterface $dataFim)
    {
        $this->inscricaoMunicipal = $inscricaoMunicipal;
        $this->dataInicio = $dataInicio;
        $this->dataFim = $dataFim;
    }

    public function toString(): string
    {
        $line = '1'; // Tipo de Registro
        $line .= Formatter::texto('REMESSA', 7); // Tipo de Arquivo
        $line .= Formatter::texto($this->inscricaoMunicipal, 8);
        $line .= $this->dataInicio->format('Ymd');
        $line .= $this->dataFim->format('Ymd');
        // Preencher os espaços restantes do registro tipo 1 conforme o manual
        $line .= Formatter::texto('', 971); 
        $line .= "\r\n"; // Fim de Linha

        return $line;
    }
}