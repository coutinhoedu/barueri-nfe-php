<?php

namespace BarueriNfe\Utils;

/**
 * Validações de documentos usadas antes do envio do lote.
 */
class Validador
{
    /**
     * Valida CPF (11 dígitos) ou CNPJ (14 dígitos) pelos dígitos verificadores.
     * Pontuação é ignorada.
     */
    public static function cpfCnpj(?string $documento): bool
    {
        $digitos = preg_replace('/\D/', '', (string) $documento);

        if (strlen($digitos) === 11) {
            return self::cpf($digitos);
        }
        if (strlen($digitos) === 14) {
            return self::cnpj($digitos);
        }

        return false;
    }

    public static function cpf(string $cpf): bool
    {
        $cpf = preg_replace('/\D/', '', $cpf);
        if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
            return false;
        }

        for ($posicao = 9; $posicao < 11; $posicao++) {
            $soma = 0;
            for ($i = 0; $i < $posicao; $i++) {
                $soma += (int) $cpf[$i] * (($posicao + 1) - $i);
            }
            $digito = ((10 * $soma) % 11) % 10;
            if ((int) $cpf[$posicao] !== $digito) {
                return false;
            }
        }

        return true;
    }

    public static function cnpj(string $cnpj): bool
    {
        $cnpj = preg_replace('/\D/', '', $cnpj);
        if (strlen($cnpj) !== 14 || preg_match('/^(\d)\1{13}$/', $cnpj)) {
            return false;
        }

        $pesos = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
        foreach ([12, 13] as $posicao) {
            $soma = 0;
            for ($i = 0; $i < $posicao; $i++) {
                $soma += (int) $cnpj[$i] * $pesos[$i + (13 - $posicao)];
            }
            $resto = $soma % 11;
            $digito = $resto < 2 ? 0 : 11 - $resto;
            if ((int) $cnpj[$posicao] !== $digito) {
                return false;
            }
        }

        return true;
    }
}
