<?php

namespace BarueriNfe\Builders\Registros;

use BarueriNfe\Utils\Formatter;

/**
 * Constrói o registro de Cabeçalho (Tipo 1) do arquivo de lote.
 * Esta classe foi atualizada conforme o layout V2.9.
 */
class Header extends AbstratoRegistro
{
    private string $inscricaoContribuinte;
    private string $identificacaoRemessa;

    /**
     * @param string $inscricaoContribuinte A Inscrição do Prestador de Serviço.
     * @param string $identificacaoRemessa Um identificador único para o arquivo de remessa.
     */
    public function __construct(string $inscricaoContribuinte, string $identificacaoRemessa)
    {
        $this->inscricaoContribuinte = $inscricaoContribuinte;
        $this->identificacaoRemessa = $identificacaoRemessa;
    }

    /**
     * Gera a string formatada para a linha do cabeçalho.
     */
    public function toString(): string
    {
        // Posição 001-001: Tipo de Registro, conteúdo fixo '1' [cite: 445]
        $line = '1';

        // Posição 002-008: Inscrição do Contribuinte (Prestador) [cite: 445]
        $line .= Formatter::texto($this->inscricaoContribuinte, 7);

        // Posição 009-014: Versão do Lay-Out, conteúdo fixo 'PMB002' [cite: 445]
        // De "PMB002" para:
        $line .= Formatter::texto("PMB004", 6); // Posição 9 a 14

        // Posição 015-025: Identificação da Remessa do Contribuinte [cite: 445]
        $line .= Formatter::numero($this->identificacaoRemessa, 11);

        // Posição 026-026: Fim de Linha [cite: 445]
        $line .= "\r\n";

        return $line;
    }
}