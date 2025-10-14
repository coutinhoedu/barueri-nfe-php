<?php

namespace BarueriNfe\DTO;

use DateTimeInterface;

class NotaFiscal
{
    public int $numeroRps;
    public DateTimeInterface $dataEmissao;
    public Tomador $tomador;
    public Servico $servico;
    public ?string $serieRps = null;
    public ?string $serieNfe = null; // Para regimes especiais
    public string $localPrestacaoServico = '1'; // 1=No Município / 2=Fora
    public string $servicoEmViasPublicas = '2'; // 1=Sim / 2=Não
    public float $valorTotalRetencoes = 0.0;
    public ?int $numeroFatura = null;
    public ?float $valorFatura = null;
    public ?string $formaPagamento = null;
}