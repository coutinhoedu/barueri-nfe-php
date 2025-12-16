<?php

namespace BarueriNfe\DTO;

class Retencao
{
    // Códigos permitidos: 01-IRRF, 02-PIS, 03-COFINS, 04-CSLL, 05-INSS
    // NOVO: VN-Valor não incluso na Base de Cálculo 
    public string $codigo; 
    
    public float $valor;

    public function __construct(string $codigo, float $valor)
    {
        // Validação simples para garantir que o código VN seja aceito
        $codigosValidos = ['01', '02', '03', '04', '05', 'VN'];
        if (!in_array(strtoupper($codigo), $codigosValidos)) {
            throw new \InvalidArgumentException("Código de retenção inválido. Use: " . implode(', ', $codigosValidos));
        }

        $this->codigo = strtoupper($codigo);
        $this->valor = $valor;
    }
}