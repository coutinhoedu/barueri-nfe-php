<?php

namespace BarueriNfe\Builders\Registros;

use BarueriNfe\DTO\Endereco;
use BarueriNfe\DTO\NotaFiscal;
use BarueriNfe\Enums\SituacaoRps;
use BarueriNfe\Utils\Formatter;
use BarueriNfe\Utils\Validador;
use DateTimeInterface;

/**
 * Constrói o registro de Detalhe (Tipo 2) do arquivo de lote.
 * Esta é a classe mais complexa, responsável por gerar a linha principal
 * que representa uma operação de emissão, reenvio ou cancelamento de nota fiscal.
 * Layout RPS V4.4 (PMB004): 1970 posições + fim de linha.
 */
class DetalheRps extends AbstratoRegistro
{
    /** Numeração máxima do RPS (erro 204): os 3 primeiros dígitos do campo são reservados. */
    private const NUMERO_RPS_MAXIMO = 9999999;

    private NotaFiscal $nota;
    /**
     * @var string Armazena o valor 'E', 'C' ou 'R' diretamente.
     */
    private string $situacao;

    // Propriedades específicas para a operação de cancelamento
    private ?string $motivoCancelamentoCodigo = null;
    private ?int $nfeNumeroParaCancelar = null;
    private ?string $nfeSerieParaCancelar = null;
    /** @var DateTimeInterface|string|null */
    private $nfeDataParaCancelar = null;
    private ?string $descricaoCancelamento = null;

    /**
     * @param NotaFiscal $nota O objeto DTO com todos os dados da nota.
     * @param string $situacao 'E' para Emissão, 'C' para Cancelamento ou 'R' para Reenvio (ADN).
     * @param array $dadosCancelamento Dados adicionais necessários apenas para operações de cancelamento.
     */
    public function __construct(NotaFiscal $nota, string $situacao, array $dadosCancelamento = [])
    {
        $this->nota = $nota;
        $this->situacao = $situacao;

        if ($this->situacao === SituacaoRps::CANCELADO) {
            $this->motivoCancelamentoCodigo = $dadosCancelamento['motivoCodigo'] ?? null;
            $this->nfeNumeroParaCancelar = isset($dadosCancelamento['nfeNumero']) ? (int) $dadosCancelamento['nfeNumero'] : null;
            $this->nfeSerieParaCancelar = $dadosCancelamento['nfeSerie'] ?? null;
            $this->nfeDataParaCancelar = $dadosCancelamento['nfeData'] ?? null;
            $this->descricaoCancelamento = $dadosCancelamento['descricao'] ?? null;
        }
    }

    /**
     * Determina qual método de construção chamar com base na situação ('E', 'R' ou 'C').
     */
    public function toString(): string
    {
        if ($this->situacao === SituacaoRps::ENVIADO || $this->situacao === SituacaoRps::REENVIO) {
            return $this->buildEmissao();
        }

        if ($this->situacao === SituacaoRps::CANCELADO) {
            return $this->buildCancelamento();
        }

        throw new \InvalidArgumentException("Situação do RPS inválida: '{$this->situacao}'. Use E, C ou R (erro 212).");
    }

    /**
     * Constrói a linha para uma operação de EMISSÃO (ou REENVIO) de nota.
     */
    private function buildEmissao(): string
    {
        // Posições 001-040: Cabeçalho do registro de emissão
        $line = '2';
        $line .= Formatter::texto('RPS', 5);
        $line .= Formatter::texto($this->nota->serieRps, 4);
        $line .= Formatter::texto($this->nota->serieNfe, 5);
        $line .= $this->formatarNumeroRps($this->nota->numeroRps);
        $line .= $this->nota->dataEmissao->format('Ymd');
        $line .= $this->nota->dataEmissao->format('His');
        $line .= $this->situacao; // 'E' ou 'R'

        // Posições 041-242: Campos de cancelamento, que ficam vazios na emissão
        $line .= Formatter::texto('', 202);

        // Posições 243-1970: Concatena com o restante dos dados da nota
        $line .= $this->buildDadosDaNota();

        $line .= "\r\n";
        return $line;
    }

    /**
     * Constrói a linha para uma operação de CANCELAMENTO de nota.
     */
    private function buildCancelamento(): string
    {
        if (!in_array($this->motivoCancelamentoCodigo, ['01', '02', '03'], true)) {
            throw new \InvalidArgumentException("Código do motivo de cancelamento inválido: '{$this->motivoCancelamentoCodigo}'. Use 01, 02 ou 03 (erro 213).");
        }
        if ($this->descricaoCancelamento === null || trim($this->descricaoCancelamento) === '') {
            throw new \InvalidArgumentException('A descrição do cancelamento é obrigatória (erro 214).');
        }

        // Posições 001-040: Cabeçalho do registro de cancelamento
        $line = '2'; // Posição 1
        $line .= Formatter::texto('RPS', 5); // Posições 2-6
        $line .= Formatter::texto($this->nota->serieRps, 4); // Posições 7-10
        $line .= Formatter::texto($this->nota->serieNfe, 5); // Posições 11-15

        // Posições 16-25: Número do RPS
        // Deve ser zero para cancelamentos '01' e '02'; no '03' (substituição) é o número do novo RPS.
        $line .= ($this->motivoCancelamentoCodigo === '03')
            ? $this->formatarNumeroRps($this->nota->numeroRps)
            : Formatter::numero(0, 10);

        $now = new \DateTime();
        $line .= $now->format('Ymd'); // Posições 26-33
        $line .= $now->format('His'); // Posições 34-39
        $line .= $this->situacao; // Posição 40 (Valor 'C')

        // --------------------------------------------------------------------------
        // Bloco de Dados de Cancelamento (Posições 041-242)
        // --------------------------------------------------------------------------

        // Posições 41-42: Código de Motivo de Cancelamento
        $line .= Formatter::texto($this->motivoCancelamentoCodigo, 2);

        // Posições 43-49: Número da NF-e a ser cancelada (com preenchimento de ZEROS)
        $line .= Formatter::numero($this->nfeNumeroParaCancelar, 7);

        // Posições 50-54: Série da NF-e a ser cancelada
        $line .= Formatter::texto($this->nfeSerieParaCancelar, 5);

        // Posições 55-62: Data de emissão da NF-e a ser cancelada
        $line .= Formatter::data($this->nfeDataParaCancelar);

        // Posições 63-242: Descrição do Cancelamento
        $line .= Formatter::texto($this->descricaoCancelamento, 180);

        // --------------------------------------------------------------------------

        // Posições 243 em diante: Dados da nota original
        $line .= $this->buildDadosDaNota();

        $line .= "\r\n";
        return $line;
    }

    /**
     * Constrói a parte final da linha (posições 243 a 1970),
     * que é comum para emissão, reenvio e cancelamento.
     */
    private function buildDadosDaNota(): string
    {
        $tomador = $this->nota->tomador;
        $servico = $this->nota->servico;
        $exportacao = ($servico->adn !== null && $servico->adn->servicoExportacao === 1) ? '1' : '2';

        $partialLine = '';

        // 243-251: Código do Serviço Prestado (código da atividade em Barueri, 9 dígitos)
        $partialLine .= $this->formatarCodigoServico($servico->codigoServico);

        // 252: Local da Prestação / 253: Serviço prestado em vias públicas
        $partialLine .= Formatter::texto($this->nota->localPrestacaoServico, 1);
        $partialLine .= Formatter::texto($this->nota->servicoEmViasPublicas, 1);

        // 254-457: Endereço do local da prestação do serviço (quando exigido)
        $partialLine .= $this->formatarEnderecoPrestacao($this->nota->enderecoPrestacao);

        // 458-463: Quantidade / 464-478: Valor unitário do serviço
        $partialLine .= Formatter::numero($servico->quantidade, 6);
        $partialLine .= Formatter::numero($servico->valorServico, 15, 2);

        // 479-483: Alíquota fora do município (somente art. 39 da LC 118/02 e serviço não exportado).
        // Vazia fica em branco: zeros seriam lidos como alíquota 0 (erro 228), e arquivos reais com
        // brancos aqui são aceitos.
        $partialLine .= ($servico->aliquotaForaMunicipio !== null && $exportacao !== '1')
            ? Formatter::numero($servico->aliquotaForaMunicipio, 5, 2)
            : Formatter::texto('', 5);

        // 484-498: Valor total das retenções (soma do Registro 3, exceto 'VN')
        $partialLine .= Formatter::numero($this->nota->totalRetencoes(), 15, 2);

        // 499: Tomador estrangeiro (1-Sim / 2-Não)
        $partialLine .= $tomador->isEstrangeiro ? '1' : '2';

        // 500-502: País de nacionalidade do tomador
        $partialLine .= Formatter::numero($tomador->paisCodigo, 3);

        // 503: Serviço prestado é exportação (1-Sim / 2-Não)
        $partialLine .= $exportacao;

        if ($tomador->isEstrangeiro) {
            // 504-518: Indicador e documento não se aplicam ao tomador estrangeiro (numéricos: zeros)
            $partialLine .= Formatter::digitos(null, 15);
        } else {
            $cpfCnpj = preg_replace('/[^0-9]/', '', $tomador->cpfCnpj);
            if (!Validador::cpfCnpj($cpfCnpj)) {
                throw new \InvalidArgumentException("RPS {$this->nota->numeroRps}: CPF/CNPJ do tomador inválido: '{$tomador->cpfCnpj}' (erro 237).");
            }
            $tipoDoc = strlen($cpfCnpj) === 14 ? '2' : '1';

            $partialLine .= $tipoDoc;
            $partialLine .= Formatter::numero($cpfCnpj, 14);
        }

        // 519-578: Razão social / 579-772: Endereço do tomador (obrigatório também para estrangeiro)
        $partialLine .= Formatter::texto($tomador->razaoSocial, 60);
        $partialLine .= Formatter::texto($tomador->logradouro, 75);
        $partialLine .= Formatter::texto($tomador->numero, 9);
        $partialLine .= Formatter::texto($tomador->complemento, 30);
        $partialLine .= Formatter::texto($tomador->bairro, 40);
        $partialLine .= Formatter::texto($tomador->cidade, 40);

        // 773-774: UF / 775-782: CEP (exceto para tomador estrangeiro)
        if ($tomador->isEstrangeiro) {
            $partialLine .= Formatter::texto('', 2);
            $partialLine .= Formatter::digitos(null, 8);
        } else {
            $partialLine .= Formatter::texto($tomador->estado, 2);
            $partialLine .= Formatter::digitos($tomador->cep, 8, 'CEP do tomador');
        }

        // 783-934: E-mails (até 3, separados por "|")
        $emails = str_replace(["\r\n", "\n", ';', ','], '|', $tomador->email ?? '');
        $partialLine .= Formatter::texto($emails, 152);

        // 935-940: Fatura / 941-955: Valor da fatura / 956-970: Forma de pagamento
        $partialLine .= Formatter::numero($this->nota->numeroFatura, 6);
        $partialLine .= Formatter::numero($this->nota->valorFatura, 15, 2);
        $partialLine .= Formatter::texto($this->nota->formaPagamento, 15);

        // 971-1970: Discriminação do serviço
        $partialLine .= Formatter::texto($this->formatarDiscriminacao($servico->discriminacao), 1000);

        return $partialLine;
    }

    /**
     * Número do RPS com 10 posições, sendo os 3 primeiros dígitos reservados (zeros).
     */
    private function formatarNumeroRps(int $numero): string
    {
        if ($numero < 1 || $numero > self::NUMERO_RPS_MAXIMO) {
            throw new \InvalidArgumentException("Número do RPS inválido: {$numero}. Use de 1 a " . self::NUMERO_RPS_MAXIMO . ' (erro 204).');
        }

        return str_pad((string) $numero, 10, '0', STR_PAD_LEFT);
    }

    private function formatarCodigoServico(string $codigo): string
    {
        $digitos = preg_replace('/\D/', '', $codigo);
        if (strlen($digitos) !== 9) {
            throw new \InvalidArgumentException(
                "Código do serviço '{$codigo}' inválido: informe o código da atividade em Barueri com 9 dígitos (erro 216)."
            );
        }

        return $digitos;
    }

    /**
     * Posições 254-457. Sem endereço informado, os campos ficam em branco.
     */
    private function formatarEnderecoPrestacao(?Endereco $endereco): string
    {
        if ($endereco === null) {
            return Formatter::texto('', 196) . Formatter::digitos(null, 8); // CEP numérico: zeros
        }

        return Formatter::texto($endereco->logradouro, 75)
            . Formatter::texto($endereco->numero, 9)
            . Formatter::texto($endereco->complemento, 30)
            . Formatter::texto($endereco->bairro, 40)
            . Formatter::texto($endereco->cidade, 40)
            . Formatter::texto($endereco->uf, 2)
            . Formatter::digitos($endereco->cep, 8, 'CEP do local da prestação');
    }

    /**
     * O texto é impresso em até 13 linhas de 100 caracteres. O "|" quebra a linha e é
     * obrigatório a cada 100 caracteres; não deve existir após a última linha.
     * Quebras de linha do texto original (\n ou "|") são preservadas.
     */
    private function formatarDiscriminacao(string $texto): string
    {
        $linhas = [];
        foreach (preg_split('/\r\n|\r|\n|\|/', trim($texto)) as $paragrafo) {
            $pedacos = ($paragrafo === '') ? [''] : mb_str_split($paragrafo, 100, 'UTF-8');
            foreach ($pedacos as $pedaco) {
                $linhas[] = $pedaco;
            }
        }

        $resultado = implode('|', array_slice($linhas, 0, 13));

        return rtrim(mb_substr($resultado, 0, 1000, 'UTF-8'), '|');
    }
}
