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

    /**
     * Gera e envia um lote para cancelamento de uma NF-e.
     *
     * @param array $nfeParaCancelar Dados da NF-e a ser cancelada ['numero', 'serie', 'dataEmissao']
     * @param array $motivo Dados do motivo ['codigo', 'descricao']
     * @param NotaFiscal $notaOriginal Objeto com os dados originais da nota a ser cancelada.
     * @return string Protocolo de envio do lote.
     */
    public function cancelarNota(array $nfeParaCancelar, array $motivo, NotaFiscal $notaOriginal): string
    {
        $builder = new ArquivoRemessaBuilder($this->inscricaoMunicipal);

        // Monta o array de dados para o builder
        $dadosCancelamento = [
            'motivoCodigo' => $motivo['codigo'],
            'nfeNumero' => $nfeParaCancelar['numero'],
            'nfeSerie' => $nfeParaCancelar['serie'] ?? null,
            'nfeData' => $nfeParaCancelar['dataEmissao'],
            'descricao' => $motivo['descricao'],
        ];

        // Adiciona a operação de cancelamento ao builder
        $builder->addCancelamento($notaOriginal, $dadosCancelamento);

        $arquivoConteudo = $builder->build();
        
        return $this->client->enviarLote($arquivoConteudo);
    }

    /**
     * 
     * Gera e envia um lote para cancelamento de MÚLTIPLAS notas fiscais.
     *
     * @param array $loteCancelamento Um array de arrays, onde cada subarray contém os dados de um cancelamento.
     * Formato esperado para cada item do array:
     * [
     * 'nfeParaCancelar' => ['numero' => '123', 'serie' => null, 'dataEmissao' => new DateTime(...)],
     * 'motivo'          => ['codigo' => '02', 'descricao' => 'Motivo do cancelamento.'],
     * 'notaOriginal'    => (objeto NotaFiscal com os dados da nota original)
     * ]
     * @return string Protocolo de envio do lote.
     */
    public function cancelarLote(array $loteCancelamento): string
    {
        $builder = new ArquivoRemessaBuilder($this->inscricaoMunicipal);

        foreach ($loteCancelamento as $cancelamento) {
            // Extrai os dados de cada item do lote
            $nfeParaCancelar = $cancelamento['nfeParaCancelar'];
            $motivo = $cancelamento['motivo'];
            $notaOriginal = $cancelamento['notaOriginal'];

            // Adiciona a operação de cancelamento ao builder
            $builder->addCancelamento($notaOriginal, [
                'motivoCodigo' => $motivo['codigo'],
                'nfeNumero'    => $nfeParaCancelar['numero'],
                'nfeSerie'     => $nfeParaCancelar['serie'] ?? null,
                'nfeData'      => $nfeParaCancelar['dataEmissao'],
                'descricao'    => $motivo['descricao'],
            ]);
        }

        $arquivoConteudo = $builder->build();
        
        return $this->client->enviarLote($arquivoConteudo);
    }
    
    public function consultarLotesPorData(\DateTimeInterface $data): array
    {
         // Este método chamaria o NFeLoteListarArquivos do Web Service
        throw new \Exception('Funcionalidade de consulta não implementada.');
    }

    /**
     * Consulta o status de processamento de um lote a partir do protocolo.
     *
     * @param string $protocolo O protocolo retornado no envio do lote.
     * @return object Objeto com o status e mensagens do processamento do lote.
     */
    public function consultarStatus(string $protocolo): object
    {
        return $this->client->consultarStatusLote($protocolo);
    }

    /**
     *
     * Baixa o arquivo de retorno de um lote processado.
     * Este método atua como uma fachada para o método correspondente na ClientInterface.
     *
     * @param string $nomeArquivoRetorno O nome do arquivo retornado pela consulta de status.
     * @return string O conteúdo do arquivo de retorno, decodificado.
     */
    public function baixarRetorno(string $nomeArquivoRetorno): string
    {
        return $this->client->baixarArquivoRetorno($nomeArquivoRetorno);
    }

    public function listarLotes(\DateTimeInterface $data, ?string $status = null): array
    {
        return $this->client->listarArquivos($data, $status);
    }
}