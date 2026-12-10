<?php

namespace BarueriNfe\DTO;

use BarueriNfe\Enums\SituacaoArquivo;

/**
 * Situação de um arquivo RPS enviado (ListaNfeArquivosRPS de NFeLoteStatusArquivo).
 */
class StatusLote
{
    public ?string $nomeArquivoOriginal = null;
    public ?string $dataEnvio = null;
    public ?string $codigoRemessa = null;
    public bool $apenasValidacao = false;
    /** Um dos valores de SituacaoArquivo ('-2', '-1', '0', '1' ou '2'). */
    public string $situacao = '';
    /** Nome do arquivo de retorno para NFeLoteBaixarArquivo (NF-e geradas ou crítica .ERR). */
    public ?string $nomeArquivoRetorno = null;

    /**
     * Monta o status a partir do objeto devolvido pelo SoapClient.
     */
    public static function fromResposta(object $resposta): self
    {
        $status = new self();
        $status->nomeArquivoOriginal = self::texto($resposta->NomeArquivoOrginal ?? null);
        $status->dataEnvio = self::texto($resposta->DataEnvioArq ?? null);
        $status->codigoRemessa = self::texto($resposta->CodigoRemessa ?? null);
        $status->apenasValidacao = filter_var($resposta->ApenasValidaArq ?? false, FILTER_VALIDATE_BOOLEAN);
        $status->nomeArquivoRetorno = self::texto($resposta->NomeArqRetorno ?? null);

        // Aceita tanto o código ('2') quanto o texto completo ('2-Arquivo com Erros').
        $situacao = trim((string) ($resposta->SituacaoArq ?? ''));
        $status->situacao = preg_match('/^-?\d+/', $situacao, $m) ? $m[0] : $situacao;

        return $status;
    }

    public function descricao(): string
    {
        return SituacaoArquivo::descricao($this->situacao);
    }

    /** Ainda na fila ou em processamento: consulte novamente mais tarde. */
    public function emProcessamento(): bool
    {
        return in_array($this->situacao, [SituacaoArquivo::AGUARDANDO, SituacaoArquivo::PROCESSANDO], true);
    }

    public function comErros(): bool
    {
        return $this->situacao === SituacaoArquivo::ERROS;
    }

    /** Processado sem erros (importado ou apenas validado). */
    public function sucesso(): bool
    {
        return in_array($this->situacao, [SituacaoArquivo::IMPORTADO, SituacaoArquivo::VALIDADO], true);
    }

    private static function texto($valor): ?string
    {
        if ($valor === null) {
            return null;
        }
        $valor = trim((string) $valor);
        return $valor === '' ? null : $valor;
    }
}
