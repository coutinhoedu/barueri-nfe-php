<?php

namespace BarueriNfe\Interfaces;

interface ClientInterface
{
    /**
     * Envia o conteúdo do arquivo de lote para o Web Service da prefeitura.
     *
     * @param string $conteudoArquivo O conteúdo completo do arquivo .txt.
     * @return string O número do protocolo de recebimento do lote.
     * @throws \Exception Em caso de erro na comunicação.
     */
    public function enviarLote(string $conteudoArquivo): string;

    /**
     * Consulta o status de um lote enviado a partir do seu número de protocolo.
     *
     * @param string $protocolo O número do protocolo retornado pelo método enviarLote.
     * @return object A resposta do Web Service sobre o status do lote.
     * @throws \Exception Em caso de erro na comunicação.
     */
    public function consultarStatusLote(string $protocolo): object;

    /**
     * Baixa o arquivo de retorno (sucesso ou erro) de um lote processado.
     *
     * @param string $nomeArquivoRetorno O nome do arquivo retornado pela consulta de status.
     * @return string Conteúdo do arquivo de retorno (decodificado de base64).
     */
    public function baixarArquivoRetorno(string $nomeArquivoRetorno): string;

    /**
     * Lista os lotes enviados em uma data específica.
     *
     * @param \DateTimeInterface $data Data para a consulta.
     * @param string|null $status Situação do arquivo (opcional).
     * @return array Lista de arquivos encontrados.
     */
    public function listarArquivos(\DateTimeInterface $data, ?string $status = null): array;
}