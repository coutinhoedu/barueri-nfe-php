<?php

namespace BarueriNfe\DTO;

use DateTimeInterface;

class NotaFiscal
{
    public int $numeroRps;
    public DateTimeInterface $dataEmissao;
    public Tomador $tomador;
    public Servico $servico;
    // Adicionar outros campos conforme necessidade (ex: retenções, local da prestação, etc.)
}