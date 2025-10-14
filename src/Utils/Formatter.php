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
}