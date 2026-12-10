<?php

namespace BarueriNfe\Builders\Registros;

use BarueriNfe\DTO\Adn;
use BarueriNfe\DTO\Destinatario;
use BarueriNfe\Utils\Formatter;
use BarueriNfe\Utils\Validador;

/**
 * Constrói o registro complementar do ADN (Tipo 5): 697 posições + fim de linha.
 * Obrigatório quando algum campo do Registro 4 ativa uma regra que o exige (erro 604);
 * no máximo um por Registro 4 (erro 605).
 */
class DetalheComplementarAdn extends AbstratoRegistro
{
    private Adn $adn;

    public function __construct(Adn $adn)
    {
        $this->adn = $adn;
    }

    public function toString(): string
    {
        $adn = $this->adn;

        // 1. Tipo (Pos 1)
        $line = '5';

        // Pos 2-3: Crédito presumido IBS/CBS
        $line .= Formatter::digitos($adn->creditoPresumido, 2, 'Crédito presumido');

        // Pos 4: Tipo de ente governamental / Pos 5: Tipo de operação com entes governamentais ou bens imóveis
        $line .= Formatter::digitos($adn->tipoEnteGovernamental, 1);
        $line .= Formatter::digitos($adn->tipoOperacaoGovernamental, 1);

        // Pos 6-55: Chave da NFS-e referenciada
        $line .= Formatter::digitos($adn->chaveNfseReferenciada, 50, 'Chave da NFS-e referenciada');

        // Pos 56-216: Locação de bem móvel (NCM, descrição e quantidade)
        $line .= Formatter::digitos($adn->ncmBemLocacao, 8, 'NCM do bem móvel');
        $line .= Formatter::texto($adn->descricaoBemLocacao, 150);
        $line .= Formatter::digitos($adn->quantidadeBemLocacao, 3, 'Quantidade do bem móvel');

        // Pos 217: Indicador de doação
        $line .= Formatter::digitos($adn->indicadorDoacao, 1);

        // Pos 218-697: Destinatário do serviço
        $line .= $this->formatarDestinatario($adn->destinatario);

        // Fim de Linha (Pos 698)
        $line .= "\r\n";

        return $line;
    }

    /**
     * @deprecated Use toString(). Mantido por compatibilidade.
     */
    public function build(): string
    {
        return $this->toString();
    }

    /**
     * Sem destinatário (indicador 0), os campos ficam vazios: texto com espaços e
     * numéricos com zeros (Guia de Conversão, seção 2.8).
     */
    private function formatarDestinatario(?Destinatario $d): string
    {
        if ($d === null) {
            return Formatter::digitos(null, 15)    // 218-232
                . Formatter::texto('', 254)        // 233-486
                . Formatter::digitos(null, 7)      // 487-493
                . Formatter::texto('', 2)          // 494-495
                . Formatter::digitos(null, 11)     // 496-506
                . Formatter::texto('', 191);       // 507-697
        }

        $nacional = !$d->isEstrangeiro;
        if ($nacional && !Validador::cpfCnpj($d->cpfCnpj)) {
            throw new \InvalidArgumentException("CPF/CNPJ do destinatário inválido: '{$d->cpfCnpj}' (erro 832).");
        }

        return ($d->isEstrangeiro ? '1' : '2')                                                   // 218
            . Formatter::digitos($nacional ? $d->cpfCnpj : null, 14, 'CPF/CNPJ do destinatário') // 219-232
            . Formatter::texto($d->razaoSocial, 60)                                               // 233-292
            . Formatter::texto($d->logradouro, 75)                                                // 293-367
            . Formatter::texto($d->numero, 9)                                                     // 368-376
            . Formatter::texto($d->complemento, 30)                                               // 377-406
            . Formatter::texto($d->bairro, 40)                                                    // 407-446
            . Formatter::texto($d->cidade, 40)                                                    // 447-486
            . Formatter::digitos($nacional ? $d->cidadeCodigoIbge : null, 7, 'IBGE do destinatário') // 487-493
            . ($nacional ? Formatter::texto($d->uf, 2) : Formatter::texto('', 2))                 // 494-495
            . Formatter::digitos($nacional ? null : $d->codigoPais, 3, 'País do destinatário')   // 496-498
            . Formatter::digitos($nacional ? $d->cep : null, 8, 'CEP do destinatário')           // 499-506
            . Formatter::texto($d->email, 80)                                                     // 507-586
            . ($nacional ? Formatter::texto('', 40) : Formatter::texto($d->nif, 40))              // 587-626
            . ($nacional ? Formatter::texto('', 11) : Formatter::texto($d->codEnderecoPostal, 11)) // 627-637
            . ($nacional ? Formatter::texto('', 60) : Formatter::texto($d->estadoProvincia, 60)); // 638-697
    }
}
