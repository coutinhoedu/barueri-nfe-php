<?php

namespace BarueriNfe\Retorno;

use BarueriNfe\DTO\ErroRps;
use BarueriNfe\Erros\CatalogoErros;

/**
 * Lê o arquivo de crítica (.ERR) devolvido quando o lote termina com a situação
 * "2 - Arquivo com Erros".
 *
 * O .ERR é o espelho do arquivo enviado: cada linha é completada com espaços até a posição
 * 1970 e, a partir da posição 1971, vêm os códigos de erro daquela linha separados por ";"
 * (ex.: "804;" ou "100;101;102;"). Codificação ISO-8859-1, linhas separadas por CR+LF.
 */
class LeitorArquivoErro
{
    /** Última posição do conteúdo da linha; os códigos começam logo depois. */
    public const TAMANHO_LINHA = 1970;

    /**
     * @return ErroRps[] Erros na ordem do arquivo.
     */
    public function ler(string $conteudo): array
    {
        $erros = [];
        $indiceRps = 0;
        $contexto = $this->contextoVazio();

        foreach (preg_split('/\r\n|\n|\r/', $conteudo) as $numeroLinha => $linha) {
            if (trim($linha) === '') {
                continue;
            }

            [$registro, $codigos] = $this->separarCodigos($linha);
            $tipo = $linha[0];

            if ($tipo === '2') {
                $indiceRps++;
                $contexto = $this->contextoRps($registro, $indiceRps);
            } elseif ($tipo === '1' || $tipo === '9') {
                $contexto = $this->contextoVazio();
            }

            foreach ($codigos as $codigo) {
                $erro = CatalogoErros::buscar($codigo);
                $erro->linha = $numeroLinha + 1;
                $erro->registroLinha = $tipo;
                $erro->indiceRps = $contexto['indiceRps'];
                $erro->numeroRps = $contexto['numeroRps'];
                $erro->serieRps = $contexto['serieRps'];
                $erro->situacaoRps = $contexto['situacaoRps'];
                $erro->numeroNfe = $contexto['numeroNfe'];
                $erro->conteudoLinha = $this->paraUtf8(rtrim($registro));
                $erros[] = $erro;
            }
        }

        return $erros;
    }

    /**
     * @return ErroRps[]
     */
    public function lerArquivo(string $caminho): array
    {
        $conteudo = @file_get_contents($caminho);
        if ($conteudo === false) {
            throw new \RuntimeException("Não foi possível ler o arquivo de erros: {$caminho}");
        }

        return $this->ler($conteudo);
    }

    /**
     * Separa o conteúdo do registro dos códigos de erro.
     *
     * @return array{0: string, 1: string[]}
     */
    private function separarCodigos(string $linha): array
    {
        if (strlen($linha) > self::TAMANHO_LINHA) {
            $registro = substr($linha, 0, self::TAMANHO_LINHA);
            $cauda = substr($linha, self::TAMANHO_LINHA);
        } elseif (preg_match('/^(.*\s)((?:\s*\d{1,3}\s*;)+)\s*$/s', $linha, $m)) {
            // Linha sem o preenchimento até 1970 posições: códigos separados por espaço do conteúdo.
            $registro = $m[1];
            $cauda = $m[2];
        } else {
            return [$linha, []];
        }

        $codigos = array_values(array_filter(array_map('trim', explode(';', $cauda)), 'strlen'));

        return [$registro, $codigos];
    }

    private function contextoRps(string $registro, int $indiceRps): array
    {
        $numeroRps = (int) substr($registro, 15, 10);
        $numeroNfe = substr($registro, 42, 7);
        $serie = trim(substr($registro, 6, 4));

        return [
            'indiceRps' => $indiceRps,
            'numeroRps' => $numeroRps > 0 ? $numeroRps : null,
            'serieRps' => $serie !== '' ? $this->paraUtf8($serie) : null,
            'situacaoRps' => substr($registro, 39, 1),
            'numeroNfe' => ctype_digit($numeroNfe) && (int) $numeroNfe > 0 ? (int) $numeroNfe : null,
        ];
    }

    private function contextoVazio(): array
    {
        return [
            'indiceRps' => null,
            'numeroRps' => null,
            'serieRps' => null,
            'situacaoRps' => null,
            'numeroNfe' => null,
        ];
    }

    private function paraUtf8(string $texto): string
    {
        return mb_check_encoding($texto, 'UTF-8') ? $texto : mb_convert_encoding($texto, 'UTF-8', 'ISO-8859-1');
    }
}
