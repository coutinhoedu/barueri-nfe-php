<?php

namespace BarueriNfe\Builders;

use BarueriNfe\Builders\Registros\DetalheRps;
use BarueriNfe\Builders\Registros\DetalheRetencao; // Novo
use BarueriNfe\Builders\Registros\DetalheAdn;      // Novo
use BarueriNfe\Builders\Registros\DetalheComplementarAdn; // Novo
use BarueriNfe\Builders\Registros\Footer;
use BarueriNfe\Builders\Registros\Header;
use BarueriNfe\DTO\NotaFiscal;
use BarueriNfe\Enums\SituacaoRps;

/**
 * Orquestra a criação do arquivo de remessa (.txt) completo.
 * Adaptado para o Layout V4.0 (PMB004) com suporte a IBS/CBS e ADN.
 */
class ArquivoRemessaBuilder
{
    private string $inscricaoMunicipal;
    private array $operacoes = [];
    private ?string $tipoOperacao = null;

    public function __construct(string $inscricaoMunicipal)
    {
        $this->inscricaoMunicipal = $inscricaoMunicipal;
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

        // Identificador sugerido no manual (YYYYMMDD + sequencial)
        $identificacaoRemessa = date('Ymd') . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);

        // Contadores para o Rodapé (Tipo 9)
        $totalLinhas = 2; // Inicia em 2 (Header + Footer) 
        $valorTotalServicos = 0.0;
        $valorTotalRetencoes = 0.0; // Soma dos valores do Registro Tipo 3 

        // 1. Cria o Cabeçalho (Registro Tipo 1)
        // Certifique-se que seu Header.php agora usa "PMB004" na versão
        $header = new Header($this->inscricaoMunicipal, $identificacaoRemessa);
        $fileContent = $header->toString();

        // Loop principal de geração dos registros
        foreach ($this->operacoes as $op) {
            /** @var NotaFiscal $nota */
            $nota = $op['nota'];
            $situacao = $op['situacao'];

            // --- A. Registro Tipo 2 (Detalhe RPS) ---
            $detalhe = new DetalheRps(
                $nota,
                $situacao,
                $op['dadosCancelamento'] ?? []
            );
            $fileContent .= $detalhe->toString();
            $totalLinhas++;

            // Se for CANCELAMENTO, geralmente paramos aqui (apenas Tipo 2 é enviado).
            // Os registros 3, 4 e 5 referem-se a valores e dados de apuração de notas válidas.
            if ($situacao !== SituacaoRps::ENVIADO) {
                continue;
            }

            $valorTotalServicos += $nota->servico->valorServico;

            // --- B. Registro Tipo 3 (Retenções e Outros Valores) --- [cite: 128]
            // Só gera se houver itens no array de retenções
            if (!empty($nota->servico->retencoes)) {
                foreach ($nota->servico->retencoes as $retencao) {
                    $fileContent .= (new DetalheRetencao($retencao))->build();
                    $totalLinhas++;
                    
                    // Acumula para o Rodapé (apenas valores monetários, ignorar se for informativo VN se necessário)
                    $valorTotalRetencoes += $retencao->valor; 
                }
            }

            // --- C. Registro Tipo 4 (ADN - IBS/CBS) --- [cite: 135, 140]
            // Obrigatório a cada nota emitida pelo município para o ADN
            if ($nota->servico->adn) {
                $fileContent .= (new DetalheAdn($nota->servico->adn))->build();
                $totalLinhas++;

                // --- D. Registro Tipo 5 (Complementar ADN) --- [cite: 189, 192]
                // Condicional: Caso algum campo do Registro 4 exija (ex: Crédito Presumido, Locação, etc)
                // Aqui verificamos se há código de crédito presumido definido
                if ($nota->servico->adn->codigoCreditoPresumido) {
                    $fileContent .= (new DetalheComplementarAdn($nota->servico->adn))->build();
                    $totalLinhas++;
                }
            }
        }

        // 3. Cria o Rodapé (Registro Tipo 9)
        // Agora passando também o total acumulado do Registro 3 
        $footer = new Footer($totalLinhas, $valorTotalServicos, $valorTotalRetencoes);
        $fileContent .= $footer->toString();

        return $fileContent;
    }
}