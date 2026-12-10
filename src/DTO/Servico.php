<?php

namespace BarueriNfe\DTO;

class Servico
{
    public string $codigoServico; // Código da atividade em Barueri (9 dígitos)
    public string $discriminacao;
    public float $valorServico;   // Valor unitário
    public float $valorAliquota; // Ex: 2.5 para 2,5%
    public int $quantidade = 1;
    public array $retencoes = [];
    public ?Adn $adn = null;

    /**
     * Alíquota do ISSQN devido a outro município (ex.: 2.75). Somente para atividades do
     * art. 39 da LC 118/02 com serviço não exportado. Entre 2 e 5 (erro 228).
     */
    public ?float $aliquotaForaMunicipio = null;
}
