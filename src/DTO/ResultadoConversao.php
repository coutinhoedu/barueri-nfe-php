<?php

namespace BarueriNfe\DTO;

/**
 * Resultado da consulta de conversão de um lote RPS: situação do arquivo e,
 * quando houver, os erros extraídos do arquivo de crítica (.ERR).
 */
class ResultadoConversao
{
    public StatusLote $status;
    /** @var ErroRps[] */
    public array $erros = [];
    /**
     * Conteúdo do arquivo de retorno baixado, em ISO-8859-1 como enviado pela prefeitura:
     * o .ERR quando há erros ou o arquivo de NF-e geradas (layout NFE_Layout-v3) no sucesso.
     */
    public ?string $arquivoRetorno = null;

    public function __construct(StatusLote $status)
    {
        $this->status = $status;
    }

    public function emProcessamento(): bool
    {
        return $this->status->emProcessamento();
    }

    public function sucesso(): bool
    {
        return $this->status->sucesso();
    }

    public function possuiErros(): bool
    {
        return $this->status->comErros() || !empty($this->erros);
    }

    /**
     * Erros agrupados pela posição do RPS no lote (1 = primeiro). Erros do cabeçalho,
     * rodapé ou estrutura ficam na chave 0.
     *
     * @return array<int, ErroRps[]>
     */
    public function errosPorRps(): array
    {
        $agrupados = [];
        foreach ($this->erros as $erro) {
            $agrupados[$erro->indiceRps ?? 0][] = $erro;
        }

        return $agrupados;
    }
}
