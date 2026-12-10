<?php

namespace BarueriNfe;

use BarueriNfe\Builders\ArquivoRemessaBuilder;
use BarueriNfe\DTO\NotaFiscal;
use BarueriNfe\DTO\ResultadoConversao;
use BarueriNfe\DTO\StatusLote;
use BarueriNfe\Interfaces\ClientInterface;
use BarueriNfe\Retorno\LeitorArquivoErro;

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
     *
     * @param NotaFiscal[] $notas
     * @param string|null $identificacaoRemessa Identificação única do arquivo (até 11 dígitos). Se nula, é gerada.
     */
    public function emitirLote(array $notas, ?string $identificacaoRemessa = null): string
    {
        $builder = $this->novoBuilder($identificacaoRemessa);
        foreach ($notas as $nota) {
            $builder->addNota($nota);
        }

        $arquivoConteudo = $builder->build();

        return $this->client->enviarLote($arquivoConteudo);
    }

    /**
     * Reenvia um RPS para correção de informação após rejeite pelo ADN (situação 'R').
     */
    public function reenviarNota(NotaFiscal $nota): string
    {
        return $this->reenviarLote([$nota]);
    }

    /**
     * Reenvia um lote de RPS rejeitados pelo ADN (situação 'R').
     *
     * @param NotaFiscal[] $notas
     */
    public function reenviarLote(array $notas, ?string $identificacaoRemessa = null): string
    {
        $builder = $this->novoBuilder($identificacaoRemessa);
        foreach ($notas as $nota) {
            $builder->addReenvio($nota);
        }

        return $this->client->enviarLote($builder->build());
    }

    private function novoBuilder(?string $identificacaoRemessa): ArquivoRemessaBuilder
    {
        $builder = new ArquivoRemessaBuilder($this->inscricaoMunicipal);
        if ($identificacaoRemessa !== null) {
            $builder->setIdentificacaoRemessa($identificacaoRemessa);
        }

        return $builder;
    }

    /**
     * Gera e envia um lote para cancelamento de uma NF-e.
     *
     * @param array $nfeParaCancelar Dados da NF-e a ser cancelada ['numero', 'serie', 'dataEmissao']
     * @param array $motivo Dados do motivo ['codigo', 'descricao', 'justificativa' (só no motivo 03)]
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
            'justificativa' => $motivo['justificativa'] ?? null,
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
                'justificativa' => $motivo['justificativa'] ?? null,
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
     * Consulta a conversão de um lote em NF-e. Quando o arquivo termina com erros, baixa o
     * arquivo de crítica (.ERR) e devolve cada código já traduzido pela relação de erros V5.6,
     * com a linha, o registro e o RPS em que apareceu.
     *
     * Enquanto o lote estiver aguardando ou em processamento ($resultado->emProcessamento()),
     * consulte novamente mais tarde. No sucesso, $resultado->arquivoRetorno traz o arquivo de
     * NF-e geradas.
     *
     * @param string $protocolo O protocolo retornado no envio do lote.
     */
    public function consultarConversao(string $protocolo): ResultadoConversao
    {
        $status = StatusLote::fromResposta($this->client->consultarStatusLote($protocolo));
        $resultado = new ResultadoConversao($status);

        if ($status->nomeArquivoRetorno === null || $status->emProcessamento()) {
            return $resultado;
        }

        $resultado->arquivoRetorno = $this->client->baixarArquivoRetorno($status->nomeArquivoRetorno);

        if ($status->comErros()) {
            $resultado->erros = (new LeitorArquivoErro())->ler($resultado->arquivoRetorno);
        }

        return $resultado;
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