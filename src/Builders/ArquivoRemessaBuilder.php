<?php

namespace BarueriNfe\Builders;

use BarueriNfe\Builders\Registros\DetalheRps;
use BarueriNfe\Builders\Registros\Footer;
use BarueriNfe\Builders\Registros\Header;
use BarueriNfe\DTO\NotaFiscal;
use BarueriNfe\Enums\SituacaoRps;
use DateTime;

class ArquivoRemessaBuilder
{
    private string $inscricaoMunicipal;
    private array $notas = [];

    public function __construct(string $inscricaoMunicipal)
    {
        $this->inscricaoMunicipal = $inscricaoMunicipal;
    }

    public function addNota(NotaFiscal $nota): self
    {
        $this->notas[] = $nota;
        return $this;
    }

    public function build(): string
    {
        if (empty($this->notas)) {
            throw new \Exception('Nenhuma nota fiscal foi adicionada ao lote.');
        }

        $now = new DateTime();
        $totalLinhas = 2; // Header + Footer
        $valorTotalServicos = 0.0;
        
        // 1. Cabeçalho
        $header = new Header($this->inscricaoMunicipal, $now, $now);
        $fileContent = $header->toString();

        // 2. Detalhes
        foreach ($this->notas as $nota) {
            $detalhe = new DetalheRps($nota, SituacaoRps::ENVIADO);
            $fileContent .= $detalhe->toString();
            $valorTotalServicos += $nota->servico->valorServico;
            $totalLinhas++;
        }

        // 3. Rodapé
        $footer = new Footer($totalLinhas, $valorTotalServicos, 0.0);
        $fileContent .= $footer->toString();

        return $fileContent;
    }
}