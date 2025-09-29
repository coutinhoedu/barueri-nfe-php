<?php

namespace BarueriNfe\DTO;

class Tomador
{
    public string $cpfCnpj;
    public string $razaoSocial;
    public string $logradouro;
    public string $numero;
    public string $bairro;
    public string $cidadeCodigoIbge; // Código IBGE da cidade
    public string $cep;
    public string $email;
    public ?string $complemento = null;
}