<?php

namespace BarueriNfe\Builders\Registros;

use BarueriNfe\DTO\Adn;
use BarueriNfe\DTO\NotaFiscal;
use BarueriNfe\Utils\Formatter;

/**
 * Constrói o registro do Ambiente de Dados Nacional (Tipo 4): 531 posições + fim de linha.
 * Obrigatório para cada Registro Tipo 2 (erro 601).
 */
class DetalheAdn extends AbstratoRegistro
{
    /** Código IBGE de Barueri, usado quando o serviço é prestado no município. */
    public const CODIGO_IBGE_BARUERI = '3505708';

    private Adn $adn;
    private ?NotaFiscal $nota;
    private ?int $justificativaSubstituicao;

    /**
     * @param Adn $adn Dados do ADN.
     * @param NotaFiscal|null $nota Nota do Registro 2 (tomador, local da prestação).
     * @param int|null $justificativaSubstituicao Justificativa do cancelamento com motivo 03.
     */
    public function __construct(Adn $adn, ?NotaFiscal $nota = null, ?int $justificativaSubstituicao = null)
    {
        $this->adn = $adn;
        $this->nota = $nota;
        $this->justificativaSubstituicao = $justificativaSubstituicao ?? $adn->justificativaSubstituicao;
    }

    public function toString(): string
    {
        $adn = $this->adn;
        $tomador = $this->nota !== null ? $this->nota->tomador : null;
        $tomadorEstrangeiro = $tomador !== null && $tomador->isEstrangeiro;
        $exportacao = $adn->servicoExportacao === 1;

        $this->validar();

        $line = '4'; // Pos 1: Tipo

        // Pos 2: Enquadramento no Simples Nacional / Pos 3: Regime de apuração (somente ME/EPP)
        $line .= Formatter::digitos($adn->enquadramentoSimples, 1);
        $line .= $adn->enquadramentoSimples === 3
            ? Formatter::digitos($adn->regimeApuracaoSimples, 1)
            : '0';

        // Pos 4-6: País do local do serviço (somente exportação)
        $line .= $exportacao
            ? Formatter::digitos($adn->codigoPaisServico ?? $adn->codigoPaisTomador, 3, 'Código do país do local do serviço')
            : Formatter::digitos(null, 3);

        // Pos 7-13: Município (IBGE) do local da prestação (somente serviço prestado no Brasil)
        $line .= $exportacao
            ? Formatter::digitos(null, 7)
            : Formatter::digitos($this->codigoCidadePrestacao(), 7, 'Código IBGE do local da prestação');

        // Pos 14-20: Município (IBGE) do tomador (exceto tomador estrangeiro)
        $line .= $tomadorEstrangeiro
            ? Formatter::digitos(null, 7)
            : Formatter::digitos($tomador !== null ? $tomador->cidadeCodigoIbge : null, 7, 'Código IBGE do tomador');

        // Pos 21-60: NIF (tomador estrangeiro)
        $line .= Formatter::texto($adn->nifTomador, 40);

        // Pos 61-69: Código NBS
        $line .= Formatter::digitos($adn->codigoNBS, 9, 'Código NBS');

        // Pos 70-140: Endereço postal e estado/província do tomador estrangeiro
        $line .= Formatter::texto($adn->codEnderecoPostalExterior, 11);
        $line .= Formatter::texto($adn->estadoProvinciaExterior, 60);

        // Pos 141: Vínculo entre as partes / Pos 142-171: Reservado
        $line .= Formatter::digitos($adn->vinculoPartes, 1);
        $line .= Formatter::texto('', 30);

        // Pos 172-242: Endereço postal e estado/província do serviço prestado no exterior
        $line .= Formatter::texto($adn->codEnderecoPostalServicoExterior, 11);
        $line .= Formatter::texto($adn->estadoProvinciaServicoExterior, 60);

        // Pos 243-513: Evento (obrigatório para serviços iniciados em 12)
        $line .= Formatter::texto($adn->nomeEvento, 255);
        $line .= Formatter::data($adn->dataInicioEvento);
        $line .= Formatter::data($adn->dataFimEvento);

        // Pos 514: Justificativa do cancelamento por substituição (motivo 03)
        $line .= Formatter::digitos($this->justificativaSubstituicao, 1);

        // Pos 515-520: Indicador da operação de fornecimento
        $line .= Formatter::digitos($adn->indicadorOperacao, 6, 'Indicador da operação de fornecimento');

        // Pos 521-531: IBS/CBS
        $line .= Formatter::digitos($adn->classificacaoTributariaIbsCbs, 6, 'Classificação tributária IBS/CBS');
        $line .= Formatter::digitos($this->situacaoTributaria(), 3, 'Situação tributária IBS/CBS');
        $line .= Formatter::digitos($adn->usoConsumoPessoal, 1);
        $line .= Formatter::digitos($adn->indicadorDestinatario, 1);

        $line .= "\r\n"; // Pos 532

        return $line;
    }

    /**
     * @deprecated Use toString(). Mantido por compatibilidade.
     */
    public function build(): string
    {
        return $this->toString();
    }

    private function codigoCidadePrestacao(): ?string
    {
        if ($this->adn->codigoCidadePrestacao !== null) {
            return $this->adn->codigoCidadePrestacao;
        }

        if ($this->nota !== null && $this->nota->localPrestacaoServico === '1') {
            return self::CODIGO_IBGE_BARUERI;
        }

        return null;
    }

    /**
     * O CST deve ser igual aos 3 primeiros dígitos do cClassTrib (erro 819).
     */
    private function situacaoTributaria(): string
    {
        $cClassTrib = preg_replace('/\D/', '', $this->adn->classificacaoTributariaIbsCbs);
        $cst = preg_replace('/\D/', '', $this->adn->situacaoTributariaIbsCbs);

        return $cst !== '' ? $cst : substr($cClassTrib, 0, 3);
    }

    private function validar(): void
    {
        $adn = $this->adn;

        if (!in_array($adn->enquadramentoSimples, [1, 2, 3], true)) {
            throw new \InvalidArgumentException('Enquadramento no Simples Nacional inválido: use 1, 2 ou 3 (erro 801).');
        }
        if ($adn->enquadramentoSimples === 3 && !in_array($adn->regimeApuracaoSimples, [1, 2, 3], true)) {
            throw new \InvalidArgumentException('Para ME/EPP (enquadramento 3), informe o regime de apuração 1, 2 ou 3 (erro 802).');
        }
        if (trim($adn->codigoNBS) === '') {
            throw new \InvalidArgumentException('O código NBS é obrigatório no Registro 4 (erro 807).');
        }
        if ($adn->indicadorOperacao === null || trim($adn->indicadorOperacao) === '') {
            throw new \InvalidArgumentException('O indicador da operação de fornecimento é obrigatório no Registro 4 (erro 817).');
        }

        $cClassTrib = preg_replace('/\D/', '', $adn->classificacaoTributariaIbsCbs);
        if (strlen($cClassTrib) !== 6) {
            throw new \InvalidArgumentException('A classificação tributária IBS/CBS (cClassTrib) deve ter 6 dígitos (erro 818).');
        }
        if ($this->situacaoTributaria() !== substr($cClassTrib, 0, 3)) {
            throw new \InvalidArgumentException('A situação tributária IBS/CBS deve ser igual aos 3 primeiros dígitos do cClassTrib (erro 819).');
        }
        if ($this->nota !== null && $this->nota->localPrestacaoServico === '2' && $adn->servicoExportacao !== 1) {
            $cidade = preg_replace('/\D/', '', (string) $adn->codigoCidadePrestacao);
            if ($cidade === '' || $cidade === self::CODIGO_IBGE_BARUERI) {
                throw new \InvalidArgumentException(
                    "RPS {$this->nota->numeroRps}: serviço prestado fora do município (local '2') exige em Adn::\$codigoCidadePrestacao o código IBGE do município da prestação, diferente de Barueri (erro 804)."
                );
            }
        }
        if ($adn->indicadorDestinatario === 1 && $adn->destinatario === null) {
            throw new \InvalidArgumentException('Indicador de destinatário = 1 exige os dados do destinatário (Adn::$destinatario) no Registro 5.');
        }
    }
}
