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
}