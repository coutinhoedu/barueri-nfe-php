<?php

namespace BarueriNfe\DTO;

class Servico
{
    public string $codigoServico; // Código do serviço prestado
    public string $discriminacao;
    public float $valorServico;
    public float $valorAliquota; // Ex: 2.5 para 2,5%
    public int $quantidade = 1;
}