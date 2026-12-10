<?php

namespace BarueriNfe\DTO;

class Tomador
{
    public string $cpfCnpj;
    public string $razaoSocial;
    public string $logradouro;
    public string $numero;
    public string $bairro;
    public string $cidade; // Nome da cidade (Registro 2)
    public string $cep;
    public string $email;
    public ?string $complemento = null;
    public bool $isEstrangeiro = false;
    public ?string $paisCodigo = '1'; // País de nacionalidade (tomador estrangeiro)
    public ?string $estado = null;    // UF
    public ?string $cidadeCodigoIbge = null; // Código IBGE do município (Registro 4). Obrigatório para tomador nacional
}
