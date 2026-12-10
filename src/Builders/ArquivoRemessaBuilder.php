<?php

namespace BarueriNfe\Builders;

use BarueriNfe\Builders\Registros\DetalheRps;
use BarueriNfe\Builders\Registros\DetalheRetencao;
use BarueriNfe\Builders\Registros\DetalheAdn;
use BarueriNfe\Builders\Registros\DetalheComplementarAdn;
use BarueriNfe\Builders\Registros\Footer;
use BarueriNfe\Builders\Registros\Header;
use BarueriNfe\DTO\NotaFiscal;
use BarueriNfe\Enums\SituacaoRps;

/**
 * Orquestra a criação do arquivo de remessa (.txt) completo.
 * Layout RPS V4.4 (PMB004) com suporte a IBS/CBS e ADN.
 *
 * Para cada RPS os registros saem na sequência 2, 3 (zero ou mais), 4 e 5 (quando exigido),
 * entre o cabeçalho (1) e o rodapé (9). O Registro 4 acompanha todo Registro 2,
 * inclusive os cancelamentos (erro 601).
 */
class ArquivoRemessaBuilder
{
    /** Máximo de RPS por arquivo (erro 700). */
    public const MAXIMO_RPS = 1000;

    /**
     * A partir desta data, ME/EPP optantes pelo Simples Nacional emitem a NFS-e somente pelo
     * Emissor Nacional (Resolução CGSN nº 191/2026, erro 267).
     */
    public const INICIO_EMISSOR_NACIONAL_ME_EPP = '2026-11-01';

    /** Tamanho de cada registro, sem o fim de linha (erro 900). */
    public const TAMANHO_REGISTRO = [
        '1' => 25,
        '2' => 1970,
        '3' => 18,
        '4' => 531,
        '5' => 697,
        '9' => 38,
    ];

    private string $inscricaoMunicipal;
    private array $operacoes = [];
    private ?string $tipoOperacao = null;
    private ?string $identificacaoRemessa = null;

    public function __construct(string $inscricaoMunicipal)
    {
        $this->inscricaoMunicipal = $inscricaoMunicipal;
    }

    /**
     * Define a identificação da remessa (até 11 dígitos). Deve ser única: um número já
     * enviado jamais poderá ser enviado novamente (erro 102). Se não for informada, é gerada
     * no formato sugerido pelo manual: AAAAMMDD + 3 dígitos aleatórios.
     */
    public function setIdentificacaoRemessa(string $identificacao): self
    {
        $this->identificacaoRemessa = $identificacao;
        return $this;
    }

    private function setTipoOperacao(string $tipo): void
    {
        if ($this->tipoOperacao === null) {
            $this->tipoOperacao = $tipo;
        } elseif ($this->tipoOperacao !== $tipo) {
            throw new \Exception('Não é permitido misturar operações de emissão e cancelamento no mesmo lote.');
        }
    }

    public function addNota(NotaFiscal $nota): self
    {
        $this->setTipoOperacao('emissao');
        $this->operacoes[] = [
            'tipo' => 'emissao',
            'nota' => $nota,
            'situacao' => SituacaoRps::ENVIADO
        ];
        return $this;
    }

    /**
     * Reenvia um RPS para correção de informação após rejeite pelo ADN (situação 'R').
     */
    public function addReenvio(NotaFiscal $nota): self
    {
        $this->setTipoOperacao('emissao');
        $this->operacoes[] = [
            'tipo' => 'emissao',
            'nota' => $nota,
            'situacao' => SituacaoRps::REENVIO
        ];
        return $this;
    }

    /**
     * @param NotaFiscal $notaOriginal Dados da nota (para o motivo 03, os do RPS substituto).
     * @param array $dadosCancelamento ['motivoCodigo', 'nfeNumero', 'nfeSerie', 'nfeData', 'descricao',
     *                                 'justificativa' (motivo 03: 1, 2, 3, 4, 5 ou 9)]
     */
    public function addCancelamento(NotaFiscal $notaOriginal, array $dadosCancelamento): self
    {
        $this->setTipoOperacao('cancelamento');
        $this->operacoes[] = [
            'tipo' => 'cancelamento',
            'nota' => $notaOriginal,
            'situacao' => SituacaoRps::CANCELADO,
            'dadosCancelamento' => $dadosCancelamento
        ];
        return $this;
    }

    public function build(): string
    {
        if (empty($this->operacoes)) {
            throw new \Exception('Nenhuma operação foi adicionada ao lote para construção.');
        }
        if (count($this->operacoes) > self::MAXIMO_RPS) {
            throw new \Exception('O arquivo aceita no máximo ' . self::MAXIMO_RPS . ' RPS (erro 700). Divida o lote.');
        }

        // Identificador sugerido no manual (YYYYMMDD + sequencial)
        $identificacaoRemessa = $this->identificacaoRemessa
            ?? date('Ymd') . str_pad((string) random_int(1, 999), 3, '0', STR_PAD_LEFT);

        // Acumuladores para o Rodapé (Tipo 9)
        $valorTotalServicos = 0.0;
        $valorTotalRegistro3 = 0.0; // Retenções e valores 'VN' do Registro 3

        // 1. Cria o Cabeçalho (Registro Tipo 1)
        $linhas = [(new Header($this->inscricaoMunicipal, $identificacaoRemessa))->toString()];

        // Loop principal de geração dos registros
        foreach ($this->operacoes as $op) {
            /** @var NotaFiscal $nota */
            $nota = $op['nota'];
            $situacao = $op['situacao'];
            $dadosCancelamento = $op['dadosCancelamento'] ?? [];
            $adn = $nota->servico->adn;

            if ($adn === null) {
                throw new \InvalidArgumentException(
                    "RPS {$nota->numeroRps}: os dados do ADN (\$nota->servico->adn) são obrigatórios, pois cada Registro 2 exige um Registro 4 (erro 601)."
                );
            }
            $this->validarRetencoes($nota);
            $this->validarEnquadramento($nota, $situacao);

            // --- A. Registro Tipo 2 (Detalhe RPS) ---
            $linhas[] = (new DetalheRps($nota, $situacao, $dadosCancelamento))->toString();
            $valorTotalServicos += $nota->valorTotalServico();

            // --- B. Registro Tipo 3 (Retenções e Outros Valores) ---
            foreach ($nota->servico->retencoes as $retencao) {
                $linhas[] = (new DetalheRetencao($retencao))->toString();
                $valorTotalRegistro3 += $retencao->valor;
            }

            // --- C. Registro Tipo 4 (ADN - IBS/CBS) ---
            $justificativa = isset($dadosCancelamento['justificativa']) ? (int) $dadosCancelamento['justificativa'] : null;
            $linhas[] = (new DetalheAdn($adn, $nota, $justificativa))->toString();

            // --- D. Registro Tipo 5 (Complementar ADN) ---
            // Condicional: quando algum campo do Registro 4 exige (crédito presumido, destinatário, locação etc.)
            if ($adn->exigeRegistro5()) {
                $linhas[] = (new DetalheComplementarAdn($adn))->toString();
            }
        }

        // 3. Cria o Rodapé (Registro Tipo 9): o total de linhas inclui os tipos 1, 2, 3, 4, 5 e 9
        $linhas[] = (new Footer(count($linhas) + 1, $valorTotalServicos, $valorTotalRegistro3))->toString();

        $this->validarTamanhos($linhas);

        return implode('', $linhas);
    }

    /**
     * Regras do Registro 3: um código por RPS (erro 304), valores diferentes de zero (erro 302)
     * e total de retenções do Registro 2 igual à soma do Registro 3 (erro 232).
     */
    private function validarRetencoes(NotaFiscal $nota): void
    {
        $codigos = [];
        foreach ($nota->servico->retencoes as $retencao) {
            if (isset($codigos[$retencao->codigo])) {
                throw new \InvalidArgumentException("RPS {$nota->numeroRps}: o código '{$retencao->codigo}' foi informado mais de uma vez no Registro 3 (erro 304).");
            }
            $codigos[$retencao->codigo] = true;

            if (abs($retencao->valor) < 0.005 || ($retencao->codigo !== 'VN' && $retencao->valor < 0)) {
                throw new \InvalidArgumentException("RPS {$nota->numeroRps}: o valor do código '{$retencao->codigo}' deve ser diferente de zero (retenções: maior que zero) (erro 302).");
            }
        }

        if (!empty($nota->servico->retencoes) && abs($nota->valorTotalRetencoes) >= 0.005
            && abs($nota->valorTotalRetencoes - $nota->totalRetencoes()) >= 0.005) {
            throw new \InvalidArgumentException(
                "RPS {$nota->numeroRps}: valorTotalRetencoes ({$nota->valorTotalRetencoes}) difere da soma das retenções ({$nota->totalRetencoes()}) (erro 232). Deixe o campo zerado para cálculo automático."
            );
        }
    }

    /**
     * ME/EPP do Simples Nacional (enquadramento 3) não podem mais converter RPS em Barueri (erro 267).
     */
    private function validarEnquadramento(NotaFiscal $nota, string $situacao): void
    {
        if ($nota->servico->adn->enquadramentoSimples !== 3) {
            return;
        }

        // No cancelamento a data do RPS gravada no Registro 2 é a data do envio.
        $dataRps = $situacao === SituacaoRps::CANCELADO ? new \DateTimeImmutable() : $nota->dataEmissao;
        if ($dataRps->format('Y-m-d') >= self::INICIO_EMISSOR_NACIONAL_ME_EPP) {
            throw new \InvalidArgumentException(
                "RPS {$nota->numeroRps}: desde 01/11/2026, ME/EPP optantes pelo Simples Nacional (enquadramento 3) devem emitir a NFS-e pelo Emissor Nacional (Resolução CGSN nº 191/2026, erro 267)."
            );
        }
    }

    /**
     * Garante que cada linha tem exatamente o tamanho do layout antes do envio (erro 900).
     */
    private function validarTamanhos(array $linhas): void
    {
        foreach ($linhas as $indice => $linha) {
            $tipo = $linha[0];
            $tamanho = strlen($linha) - 2; // Desconsidera CR+LF

            if (!isset(self::TAMANHO_REGISTRO[$tipo]) || substr($linha, -2) !== "\r\n" || $tamanho !== self::TAMANHO_REGISTRO[$tipo]) {
                $esperado = self::TAMANHO_REGISTRO[$tipo] ?? '?';
                throw new \LogicException('Registro tipo ' . $tipo . ' na linha ' . ($indice + 1) . " com {$tamanho} posições; esperado {$esperado} (erro 900).");
            }
        }
    }
}
