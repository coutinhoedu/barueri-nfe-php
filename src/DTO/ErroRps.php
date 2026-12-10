<?php

namespace BarueriNfe\DTO;

/**
 * Erro apontado pela prefeitura no processamento de um lote RPS
 * (Relação de Erros Arquivo Texto RPS - V5.6).
 */
class ErroRps
{
    /** Código de 3 dígitos da relação de erros (ex.: '204', '601'). */
    public string $codigo;
    public string $mensagem;
    public string $solucao;
    /** Registro a que o erro se refere segundo a relação: '1', '2', '3', '4', '5', '9' ou 'estrutura'. */
    public string $registro;
    /** Campo do layout a que o erro se refere. */
    public string $campo;
    /** Falso quando o código não consta na relação de erros conhecida. */
    public bool $catalogado = true;

    // --- Contexto no arquivo .ERR (preenchido pelo LeitorArquivoErro) ---
    /** Número da linha do arquivo (1 = cabeçalho). */
    public ?int $linha = null;
    /**
     * Tipo do registro da linha onde o código apareceu. Pode diferir de $registro:
     * o erro 267, por exemplo, é do Registro 2 mas a prefeitura o aponta na linha do Registro 4.
     */
    public ?string $registroLinha = null;
    /**
     * Posição do RPS no lote (1 = primeiro Registro 2). Corresponde ao índice + 1 do array
     * passado para emitirLote()/cancelarLote(). Nulo para cabeçalho e rodapé.
     */
    public ?int $indiceRps = null;
    /** Número do RPS (Registro 2, posições 16-25). Nulo quando zerado, como nos cancelamentos 01/02. */
    public ?int $numeroRps = null;
    /** Série do RPS (Registro 2, posições 7-10). */
    public ?string $serieRps = null;
    /** Situação do RPS: E, C ou R (Registro 2, posição 40). */
    public ?string $situacaoRps = null;
    /** Número da NF-e a cancelar/substituir (Registro 2, posições 43-49), quando houver. */
    public ?int $numeroNfe = null;
    /** Conteúdo da linha, sem os códigos de erro e sem os espaços finais, em UTF-8. */
    public ?string $conteudoLinha = null;

    public function __toString(): string
    {
        $local = '';
        if ($this->numeroRps !== null) {
            $serie = $this->serieRps ? "{$this->serieRps}/" : '';
            $local = " (RPS {$serie}{$this->numeroRps})";
        } elseif ($this->numeroNfe !== null) {
            $local = " (NF-e {$this->numeroNfe})";
        }

        return "[{$this->codigo}] {$this->mensagem}{$local} | Solução: {$this->solucao}";
    }
}
