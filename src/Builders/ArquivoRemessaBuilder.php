<?php

namespace BarueriNfe\Builders;

use BarueriNfe\Builders\Registros\DetalheRps;
use BarueriNfe\Builders\Registros\Footer;
use BarueriNfe\Builders\Registros\Header;
use BarueriNfe\DTO\NotaFiscal;
use BarueriNfe\Enums\SituacaoRps;
use DateTime;

/**
 * Orquestra a criação do arquivo de remessa (.txt) completo.
 * Esta classe é responsável por montar o Header, os registros de Detalhe (operações)
 * e o Footer, garantindo a integridade e a ordem correta do arquivo de lote.
 */
class ArquivoRemessaBuilder
{
    private string $inscricaoMunicipal;
    private array $operacoes = [];
    private ?string $tipoOperacao = null; // Controla se o lote é de 'emissao' ou 'cancelamento'

    public function __construct(string $inscricaoMunicipal)
    {
        $this->inscricaoMunicipal = $inscricaoMunicipal;
    }

    /**
     * Define e valida o tipo de operação do lote para garantir que emissões e
     * cancelamentos não sejam misturados.
     */
    private function setTipoOperacao(string $tipo): void
    {
        if ($this->tipoOperacao === null) {
            $this->tipoOperacao = $tipo;
        } elseif ($this->tipoOperacao !== $tipo) {
            throw new \Exception('Não é permitido misturar operações de emissão e cancelamento no mesmo lote.');
        }
    }

    /**
     * Adiciona uma operação de emissão de nota (RPS) ao lote.
     */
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
     * Adiciona uma operação de cancelamento de nota ao lote.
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

    /**
     * Constrói a string final do arquivo de lote com todos os registros.
     *
     * @return string O conteúdo completo do arquivo .txt.
     */
    public function build(): string
    {
        if (empty($this->operacoes)) {
            throw new \Exception('Nenhuma operação foi adicionada ao lote para construção.');
        }

        // Geração de um identificador de remessa único, conforme sugestão do manual. [cite: 445]
        $identificacaoRemessa = date('Ymd') . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);

        $totalLinhas = 2;
        $valorTotalServicos = 0.0;
        
        // 1. Cria o Cabeçalho (Registro Tipo 1) com os novos parâmetros
        $header = new Header($this->inscricaoMunicipal, $identificacaoRemessa);
        $fileContent = $header->toString();

        // 2. Itera sobre as operações para criar os Detalhes (Registro Tipo 2)
        foreach ($this->operacoes as $op) {
            $detalhe = new DetalheRps(
                $op['nota'],
                $op['situacao'],
                $op['dadosCancelamento'] ?? []
            );

            $fileContent .= $detalhe->toString();
            $valorTotalServicos += $op['nota']->servico->valorServico;
            $totalLinhas++;
        }

        // 3. Cria o Rodapé (Registro Tipo 9) com os totais calculados
        $footer = new Footer($totalLinhas, $valorTotalServicos, 0.0); // Assumindo 0 para total de retenções por enquanto
        $fileContent .= $footer->toString();

        return $fileContent;
    }
}