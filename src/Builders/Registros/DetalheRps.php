<?php

namespace BarueriNfe\Builders\Registros;

use BarueriNfe\DTO\NotaFiscal;
use BarueriNfe\Utils\Formatter;
use DateTimeInterface;

/**
 * Constrói o registro de Detalhe (Tipo 2) do arquivo de lote.
 * Esta é a classe mais complexa, responsável por gerar a linha principal
 * que representa uma operação de emissão ou de cancelamento de nota fiscal.
 */
class DetalheRps extends AbstratoRegistro
{
    private NotaFiscal $nota;
    /**
     * @var string Armazena o valor 'E' ou 'C' diretamente.
     */
    private string $situacao;

    // Propriedades específicas para a operação de cancelamento
    private ?string $motivoCancelamentoCodigo = null;
    private ?int $nfeNumeroParaCancelar = null;
    private ?string $nfeSerieParaCancelar = null;
    private ?DateTimeInterface $nfeDataParaCancelar = null;
    private ?string $descricaoCancelamento = null;

    /**
     * @param NotaFiscal $nota O objeto DTO com todos os dados da nota.
     * @param string $situacao O valor 'E' para Emissão ou 'C' para Cancelamento.
     * @param array $dadosCancelamento Dados adicionais necessários apenas para operações de cancelamento.
     */
    public function __construct(NotaFiscal $nota, string $situacao, array $dadosCancelamento = [])
    {
        $this->nota = $nota;
        $this->situacao = $situacao;

        if ($this->situacao === 'C') {
            $this->motivoCancelamentoCodigo = $dadosCancelamento['motivoCodigo'] ?? null;
            $this->nfeNumeroParaCancelar = $dadosCancelamento['nfeNumero'] ?? null;
            $this->nfeSerieParaCancelar = $dadosCancelamento['nfeSerie'] ?? null;
            $this->nfeDataParaCancelar = $dadosCancelamento['nfeData'] ?? null;
            $this->descricaoCancelamento = $dadosCancelamento['descricao'] ?? null;
        }
    }

    /**
     * Determina qual método de construção chamar com base na situação ('E' ou 'C').
     */
    public function toString(): string
    {
        if ($this->situacao === 'E') {
            return $this->buildEmissao();
        }
        
        if ($this->situacao === 'C') {
            return $this->buildCancelamento();
        }

        return '';
    }

    /**
     * Constrói a linha para uma operação de EMISSÃO de nota.
     */
    private function buildEmissao(): string
    {
        // Posições 001-040: Cabeçalho do registro de emissão
        $line = '2';
        $line .= Formatter::texto('RPS', 5);
        $line .= Formatter::texto($this->nota->serieRps, 4);
        $line .= Formatter::texto($this->nota->serieNfe, 5);
        $numeroRpsFormatado = '000' . substr($this->nota->numeroRps, 3);
        $line .= Formatter::numero($numeroRpsFormatado, 10);
        $line .= $this->nota->dataEmissao->format('Ymd');
        $line .= $this->nota->dataEmissao->format('His');
        $line .= $this->situacao; // Adiciona 'E'

        // Posições 041-242: Campos de cancelamento, que ficam vazios na emissão
        $line .= Formatter::texto('', 202); 
        
        // Posições 243-2000: Concatena com o restante dos dados da nota
        $line .= $this->buildDadosDaNota();

        $line .= "\r\n";
        return $line;
    }

    /**
     * Constrói a linha para uma operação de CANCELAMENTO de nota.
     * Esta versão foi validada novamente com o layout V2.9.
     */
    private function buildCancelamento(): string
    {
        // Posições 001-040: Cabeçalho do registro de cancelamento
        $line = '2'; // Posição 1
        $line .= Formatter::texto('RPS', 5); // Posições 2-6
        $line .= Formatter::texto($this->nota->serieRps, 4); // Posições 7-10
        $line .= Formatter::texto($this->nota->serieNfe, 5); // Posições 11-15
        
        // Posições 16-25: Número do RPS
        // Deve ser zero para cancelamentos '01' e '02'.
        $numeroRps = ($this->motivoCancelamentoCodigo === '03') ? '000' . substr($this->nota->numeroRps, 3) : 0;
        $line .= Formatter::numero($numeroRps, 10);
        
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
        $line .= Formatter::numero($this->nfeNumeroParaCancelar, 7, 0, '0');

        // Posições 50-54: Série da NF-e a ser cancelada
        $line .= Formatter::texto($this->nfeSerieParaCancelar, 5);

        // Posições 55-62: Data de emissão da NF-e a ser cancelada
        $line .= $this->nfeDataParaCancelar ? $this->nfeDataParaCancelar->format('Ymd') : Formatter::texto('', 8);

        // Posições 63-242: Descrição do Cancelamento
        $line .= Formatter::texto($this->descricaoCancelamento, 180);
        
        // --------------------------------------------------------------------------

        // Posições 243 em diante: Dados da nota original
        $line .= $this->buildDadosDaNota();

        $line .= "\r\n";
        return $line;
    }

    /**
     * Constrói a parte final da linha (a partir da posição 243),
     * que é comum tanto para emissão quanto para cancelamento.
     */
    private function buildDadosDaNota(): string
    {
        $tomador = $this->nota->tomador;
        $servico = $this->nota->servico;
        
        $partialLine = '';
        $partialLine .= Formatter::numero($servico->codigoServico, 9);
        $partialLine .= Formatter::texto($this->nota->localPrestacaoServico, 1);
        $partialLine .= Formatter::texto($this->nota->servicoEmViasPublicas, 1);
        
        $partialLine .= Formatter::texto($tomador->logradouro, 75);
        $partialLine .= Formatter::texto($tomador->numero, 9);
        $partialLine .= Formatter::texto($tomador->complemento, 30);
        $partialLine .= Formatter::texto($tomador->bairro, 40);
        $partialLine .= Formatter::texto($tomador->cidade, 40);
        $partialLine .= Formatter::texto($tomador->estado, 2);
        $partialLine .= Formatter::texto(preg_replace('/[^0-9]/', '', $tomador->cep), 8);
        
        $partialLine .= Formatter::numero($servico->quantidade, 6);
        $partialLine .= Formatter::numero($servico->valorServico, 15, 2);
        $partialLine .= Formatter::texto('', 5);
        $partialLine .= Formatter::numero($this->nota->valorTotalRetencoes, 15, 2);
        $partialLine .= Formatter::texto($tomador->isEstrangeiro ? '1' : '2', 1);

        if ($tomador->isEstrangeiro) {
            $partialLine .= Formatter::numero($tomador->paisCodigo, 3);
            $partialLine .= Formatter::texto('2', 1);
            $partialLine .= Formatter::texto('', 1);
            $partialLine .= Formatter::texto('', 14);
            $partialLine .= Formatter::texto($tomador->razaoSocial, 60);
            $partialLine .= Formatter::texto('', 75);
            $partialLine .= Formatter::texto('', 9);
            $partialLine .= Formatter::texto('', 30);
            $partialLine .= Formatter::texto('', 40);
            $partialLine .= Formatter::texto('', 40);
            $partialLine .= Formatter::texto('', 2);
            $partialLine .= Formatter::texto('', 8);
        } else {
            $cpfCnpj = preg_replace('/[^0-9]/', '', $tomador->cpfCnpj);
            $tipoDoc = strlen($cpfCnpj) === 14 ? '2' : '1';

            $partialLine .= Formatter::numero($tomador->paisCodigo, 3);
            $partialLine .= Formatter::texto('2', 1);
            $partialLine .= Formatter::texto($tipoDoc, 1);
            $partialLine .= Formatter::numero($cpfCnpj, 14);
            $partialLine .= Formatter::texto($tomador->razaoSocial, 60);
            $partialLine .= Formatter::texto($tomador->logradouro, 75);
            $partialLine .= Formatter::texto($tomador->numero, 9);
            $partialLine .= Formatter::texto($tomador->complemento, 30);
            $partialLine .= Formatter::texto($tomador->bairro, 40);
            $partialLine .= Formatter::texto($tomador->cidade, 40);
            $partialLine .= Formatter::texto($tomador->estado, 2);
            $partialLine .= Formatter::texto(preg_replace('/[^0-9]/', '', $tomador->cep), 8);
        }

        $emails = str_replace("\n", '|', $tomador->email);
        $partialLine .= Formatter::texto($emails, 152);
        
        $partialLine .= Formatter::numero($this->nota->numeroFatura, 6);
        $partialLine .= Formatter::numero($this->nota->valorFatura, 15, 2);
        $partialLine .= Formatter::texto($this->nota->formaPagamento, 15);

        // 1. Garante que o texto não exceda o limite total de 1000 caracteres.
        $discriminacaoLimpa = substr($servico->discriminacao, 0, 1000);

        // 2. Quebra o texto em um array de pedaços com no máximo 100 caracteres cada.
        $chunks = str_split($discriminacaoLimpa, 100);

        // 3. Junta os pedaços com o delimitador '|', garantindo a quebra de linha forçada.
        //    O implode() naturalmente não adiciona um '|' no final do último item.
        $discriminacaoFormatada = implode('|', $chunks);

        // 4. Passa a string já formatada para o Formatter, que cuidará do preenchimento
        //    final com espaços e da conversão para ISO-8859-1.
        $partialLine .= Formatter::texto($discriminacaoFormatada, 1000);

        return $partialLine;
    }
}