<?php

namespace BarueriNfe\Utils;

/**
 * Classe de utilitários para formatação de campos do layout posicional.
 */
class Formatter
{
    /**
     * Formata um campo de texto (alfanumérico).
     * CONVERSÃO DE ENCODING ADICIONADA: Converte a string de UTF-8 para ISO-8859-1,
     * que é o formato esperado por muitos sistemas de processamento em lote.
     * Quebras de linha são trocadas por espaço para não encerrar o registro antes da hora.
     *
     * @param string|null $value O valor a ser formatado.
     * @param int $length O tamanho final do campo.
     * @return string
     */
    public static function texto(?string $value, int $length): string
    {
        // Se o valor for nulo ou vazio, apenas retorna a string preenchida com espaços.
        if ($value === null || $value === '') {
            return str_pad('', $length, ' ', STR_PAD_RIGHT);
        }

        // Um CR/LF dentro do campo quebraria o registro (erro 900 - tamanho do registro).
        $value = str_replace(["\r\n", "\r", "\n"], ' ', $value);

        // 1. Converte a string de UTF-8 (padrão da aplicação) para ISO-8859-1 (esperado pelo layout)
        $convertedValue = mb_convert_encoding($value, 'ISO-8859-1', 'UTF-8');

        // 2. Garante que a string não ultrapasse o tamanho máximo e preenche com espaços à direita.
        return str_pad(substr($convertedValue, 0, $length), $length, ' ', STR_PAD_RIGHT);
    }

    /**
     * Formata um campo numérico.
     *
     * @param int|float|string|null $value O valor a ser formatado.
     * @param int $length O tamanho final do campo.
     * @param int $decimals O número de casas decimais (para valores monetários).
     * @return string
     */
    public static function numero($value, int $length, int $decimals = 0): string
    {
        $number = (float)($value ?? 0);
        $formatted = number_format($number, $decimals, '', '');
        return str_pad($formatted, $length, '0', STR_PAD_LEFT);
    }

    /**
     * Formata um campo numérico composto apenas de dígitos (códigos, documentos, CEP, chaves).
     *
     * Diferente de numero(), não converte para float: preserva zeros à esquerda e números
     * longos (ex.: chave da NFS-e com 50 dígitos). Pontuação é removida ('06401-000' => '06401000').
     * Valor nulo ou vazio resulta em zeros: o Guia de Conversão de RPS (seção 2.8) determina
     * preencher com zero as posições não utilizadas de campos numéricos, datas e CPF/CNPJ.
     *
     * @param int|string|null $value O valor a ser formatado.
     * @param int $length O tamanho final do campo.
     * @param string $campo Nome do campo, usado na mensagem de erro.
     * @return string
     * @throws \InvalidArgumentException Se o valor tiver mais dígitos que o campo.
     */
    public static function digitos($value, int $length, string $campo = ''): string
    {
        if ($value === null) {
            return str_repeat('0', $length);
        }

        $digits = preg_replace('/\D/', '', (string) $value);
        if ($digits === '') {
            return str_repeat('0', $length);
        }

        if (strlen($digits) > $length) {
            $nome = $campo !== '' ? $campo : 'Campo numérico';
            throw new \InvalidArgumentException("{$nome} excede {$length} dígitos: '{$value}'.");
        }

        return str_pad($digits, $length, '0', STR_PAD_LEFT);
    }

    /**
     * Formata uma data no padrão AAAAMMDD.
     *
     * @param \DateTimeInterface|string|null $value Data ou string em AAAAMMDD / AAAA-MM-DD.
     * @return string 8 posições; zeros quando a data não foi informada (guia, seção 2.8).
     */
    public static function data($value): string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Ymd');
        }

        return self::digitos($value, 8, 'Data (AAAAMMDD)');
    }
}
