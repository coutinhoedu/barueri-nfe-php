<?php

namespace BarueriNfe;

use BarueriNfe\Builders\ArquivoRemessaBuilder;
use BarueriNfe\DTO\NotaFiscal;
use BarueriNfe\Interfaces\ClientInterface;

class BarueriNfeClient
{
    private ClientInterface $client;
    private string $inscricaoMunicipal;

    public function __construct(string $inscricaoMunicipal, ClientInterface $client)
    {
        $this->inscricaoMunicipal = $inscricaoMunicipal;
        $this->client = $client;
    }
    
    /**
     * Envia um único RPS para emissão de NF-e.
     */
    public function emitirNota(NotaFiscal $nota): string
    {
        return $this->emitirLote([$nota]);
    }

    /**
     * Envia um lote de RPS para emissão de NF-e.
     */
    public function emitirLote(array $notas): string
    {
        $builder = new ArquivoRemessaBuilder($this->inscricaoMunicipal);
        foreach ($notas as $nota) {
            $builder->addNota($nota);
        }
        
        $arquivoConteudo = $builder->build();
        
        return $this->client->enviarLote($arquivoConteudo);
    }

    // Futuras implementações
    public function cancelarNota(int $numeroNfe, string $motivo): string
    {
        // Aqui, o builder criaria um arquivo com registro tipo 2 para cancelamento
        throw new \Exception('Funcionalidade de cancelamento não implementada.');
    }
    
    public function consultarLotesPorData(\DateTimeInterface $data): array
    {
         // Este método chamaria o NFeLoteListarArquivos do Web Service
        throw new \Exception('Funcionalidade de consulta não implementada.');
    }
}