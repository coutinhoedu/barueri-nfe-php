<?php

namespace BarueriNfe\Enums;

/**
 * Situação do arquivo RPS na fila de processamento (campo SituacaoArq dos métodos
 * NFeLoteStatusArquivo e NFeLoteListarArquivos - manual XML_RPS_Versao_01).
 */
final class SituacaoArquivo
{
    public const AGUARDANDO = '-2';
    public const PROCESSANDO = '-1';
    public const VALIDADO = '0';  // Enviado com ApenasValidaArq = true, sem erros
    public const IMPORTADO = '1'; // RPS convertidos em NF-e
    public const ERROS = '2';     // Arquivo de crítica (.ERR) disponível
    /** Filtro de NFeLoteListarArquivos. */
    public const TODAS = 'TODAS';

    private const DESCRICOES = [
        self::AGUARDANDO => 'Aguardando Processamento',
        self::PROCESSANDO => 'Em Processamento',
        self::VALIDADO => 'Arquivo Validado',
        self::IMPORTADO => 'Arquivo Importado',
        self::ERROS => 'Arquivo com Erros',
    ];

    public static function descricao(string $situacao): string
    {
        return self::DESCRICOES[$situacao] ?? "Situação desconhecida ({$situacao})";
    }
}
