<?php

namespace BarueriNfe\Builders\Registros;

use BarueriNfe\Utils\Formatter;

/**
 * Constrói o registro de Cabeçalho (Tipo 1) do arquivo de lote.
 * Layout RPS V4.4: 25 posições + fim de linha, versão "PMB004".
 */
class Header extends AbstratoRegistro
{
    public const VERSAO_LAYOUT = 'PMB004';

    private string $inscricaoContribuinte;
    private string $identificacaoRemessa;

    /**
     * @param string $inscricaoContribuinte A Inscrição do Prestador de Serviço.
     * @param string $identificacaoRemessa Identificador único/exclusivo do arquivo (até 11 dígitos, erro 102).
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
        // Posição 001-001: Tipo de Registro, conteúdo fixo '1'
        $line = '1';

        // Posição 002-008: Inscrição do Contribuinte (Prestador)
        $line .= Formatter::texto($this->inscricaoContribuinte, 7);

        // Posição 009-014: Versão do Lay-Out, conteúdo fixo 'PMB004'
        $line .= Formatter::texto(self::VERSAO_LAYOUT, 6);

        // Posição 015-025: Identificação da Remessa do Contribuinte
        $line .= Formatter::digitos($this->identificacaoRemessa, 11, 'Identificação da remessa');

        // Posição 026-026: Fim de Linha
        $line .= "\r\n";

        return $line;
    }
}
