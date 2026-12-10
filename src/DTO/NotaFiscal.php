<?php

namespace BarueriNfe\DTO;

use DateTimeInterface;

class NotaFiscal
{
    public int $numeroRps; // Máximo 9999999 (os 3 primeiros dígitos do campo são reservados)
    public DateTimeInterface $dataEmissao;
    public Tomador $tomador;
    public Servico $servico;
    public ?string $serieRps = null;
    public ?string $serieNfe = null; // Para regimes especiais
    public string $localPrestacaoServico = '1'; // 1=No Município / 2=Fora
    public string $servicoEmViasPublicas = '2'; // 1=Sim / 2=Não
    public ?Endereco $enderecoPrestacao = null; // Endereço do local da prestação (quando exigido)
    /**
     * Calculado a partir das retenções (Registro 3, códigos 01 a 05).
     * Só é usado quando não há retenções na lista; se informado e divergente, o builder recusa o RPS (erro 232).
     */
    public float $valorTotalRetencoes = 0.0;
    public ?int $numeroFatura = null;
    public ?float $valorFatura = null;
    public ?string $formaPagamento = null;

    /**
     * Soma das retenções federais (códigos 01 a 05) do Registro 3. 'VN' não é retenção e fica fora.
     */
    public function totalRetencoes(): float
    {
        if (empty($this->servico->retencoes)) {
            return round($this->valorTotalRetencoes, 2);
        }

        $total = 0.0;
        foreach ($this->servico->retencoes as $retencao) {
            if ($retencao->codigo !== 'VN') {
                $total += $retencao->valor;
            }
        }

        return round($total, 2);
    }

    /**
     * Valor do serviço multiplicado pela quantidade (base do Registro 9).
     */
    public function valorTotalServico(): float
    {
        return round($this->servico->valorServico * $this->servico->quantidade, 2);
    }
}
