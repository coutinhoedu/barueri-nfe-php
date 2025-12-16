<?php

namespace BarueriNfe\DTO;

class Adn
{
    // --- Campos Padrão ---
    public int $enquadramentoSimples = 1; 
    public int $regimeApuracaoSimples = 0; 
    public string $codigoNBS = ''; 
    
    // --- IBS / CBS ---
    public string $classificacaoTributariaIbsCbs = ''; 
    public string $situacaoTributariaIbsCbs = ''; 
    public int $usoConsumoPessoal = 0; 
    public int $indicadorDestinatario = 0; // 0=Próprio, 1=Terceiro [cite: 376]

    // --- Cenário: Eventos (Obrigatório se serviço começar com 12)  ---
    public ?string $nomeEvento = null;
    public ?string $dataInicioEvento = null; // AAAAMMDD
    public ?string $dataFimEvento = null;    // AAAAMMDD

    // --- Cenário: Tomador Estrangeiro / Exportação [cite: 701, 751] ---
    public ?int $codigoPaisTomador = null; // Ex: 76=Brasil. Se null, assume Brasil.
    public ?string $nifTomador = null;     // Número Identificação Fiscal no exterior
    public int $servicoExportacao = 2;     // 1=Sim, 2=Não [cite: 692]
    
    // --- Registro Tipo 5 (Condicional) ---
    public ?string $creditoPresumido = null;
    
    // Endereço no Exterior (para Reg 5) 
    public ?string $codEnderecoPostalExterior = null;
    public ?string $estadoProvinciaExterior = null;
}