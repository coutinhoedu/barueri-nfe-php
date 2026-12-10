<?php

namespace BarueriNfe\DTO;

/**
 * Dados do Ambiente de Dados Nacional (ADN) - Registros Tipo 4 (obrigatório) e 5 (condicional).
 * Layout RPS V4.4 (PMB004).
 */
class Adn
{
    // --- Campos Padrão ---
    public int $enquadramentoSimples = 1; // 1-Não Optante, 2-MEI, 3-ME/EPP
    public int $regimeApuracaoSimples = 0; // Somente quando enquadramento = 3: 1, 2 ou 3
    public string $codigoNBS = '';

    /**
     * Código indicador da operação de fornecimento (6 dígitos, Anexo VII). Obrigatório.
     * Deve corresponder ao item da LC 116 e ao NBS (Anexo VIII).
     */
    public ?string $indicadorOperacao = null;

    // --- IBS / CBS ---
    public string $classificacaoTributariaIbsCbs = ''; // cClassTrib (6 dígitos)
    public string $situacaoTributariaIbsCbs = '';      // CST (3 dígitos). Se vazio, usa os 3 primeiros do cClassTrib
    public int $usoConsumoPessoal = 0; // 0=Não, 1=Sim
    public int $indicadorDestinatario = 0; // 0=Próprio tomador, 1=Terceiro (exige $destinatario)

    // --- Local da prestação ---
    /** Código IBGE do município da prestação (somente serviço prestado no Brasil). Se nulo e o
     *  serviço for prestado no município (NotaFiscal::$localPrestacaoServico = '1'), usa Barueri. */
    public ?string $codigoCidadePrestacao = null;
    /** Código do país do local do serviço (somente quando $servicoExportacao = 1). */
    public ?string $codigoPaisServico = null;
    public ?string $codEnderecoPostalServicoExterior = null;
    public ?string $estadoProvinciaServicoExterior = null;

    // --- Cenário: Eventos (Obrigatório se serviço começar com 12)  ---
    public ?string $nomeEvento = null;
    /** @var \DateTimeInterface|string|null AAAAMMDD */
    public $dataInicioEvento = null;
    /** @var \DateTimeInterface|string|null AAAAMMDD */
    public $dataFimEvento = null;

    // --- Cenário: Tomador Estrangeiro / Exportação ---
    /** @deprecated Use $codigoPaisServico. Mantido por compatibilidade (lido quando $codigoPaisServico é nulo). */
    public ?int $codigoPaisTomador = null;
    public ?string $nifTomador = null;     // Número Identificação Fiscal no exterior (tomador estrangeiro)
    public int $servicoExportacao = 2;     // 1=Sim, 2=Não (gravado no Registro 2, posição 503)
    public int $vinculoPartes = 0;         // 0-Sem vínculo, 1-Controlada, 2-Controladora, 3-Coligada, 4-Matriz, 5-Filial, 6-Outro

    // Endereço do tomador estrangeiro (Registro 4, posições 70-140)
    public ?string $codEnderecoPostalExterior = null;
    public ?string $estadoProvinciaExterior = null;

    /** Justificativa da substituição (motivo de cancelamento 03): 1, 2, 3, 4, 5 ou 9. */
    public ?int $justificativaSubstituicao = null;

    // --- Registro Tipo 5 (Condicional) ---
    public ?string $creditoPresumido = null;        // 2 dígitos
    public ?int $tipoEnteGovernamental = null;      // 1-União, 2-Estado, 3-DF, 4-Município
    public ?int $tipoOperacaoGovernamental = null;  // 1 a 5 (entes governamentais ou bens imóveis)
    public ?string $chaveNfseReferenciada = null;   // 50 dígitos (tipo de operação 2 ou 3)
    public ?string $ncmBemLocacao = null;           // 8 dígitos (serviço 990401)
    public ?string $descricaoBemLocacao = null;
    public ?int $quantidadeBemLocacao = null;
    public ?int $indicadorDoacao = null;            // 1-Com contraprestação, 2-Sem (cClassTrib 410003/410026)
    public ?Destinatario $destinatario = null;      // Obrigatório quando $indicadorDestinatario = 1

    /**
     * Indica se algum campo exige o Registro Tipo 5 (erro 604 quando ausente).
     */
    public function exigeRegistro5(): bool
    {
        if ($this->indicadorDestinatario === 1 || $this->destinatario !== null) {
            return true;
        }

        $campos = [
            $this->creditoPresumido,
            $this->tipoEnteGovernamental,
            $this->tipoOperacaoGovernamental,
            $this->chaveNfseReferenciada,
            $this->ncmBemLocacao,
            $this->descricaoBemLocacao,
            $this->quantidadeBemLocacao,
            $this->indicadorDoacao,
        ];

        foreach ($campos as $valor) {
            if ($valor !== null && $valor !== '') {
                return true;
            }
        }

        return false;
    }
}
