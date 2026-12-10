<?php

namespace BarueriNfe\DTO;

/**
 * Destinatário do serviço quando ele não é o próprio tomador (Registro Tipo 5, posições 218-697).
 *
 * Obrigatório quando Adn::$indicadorDestinatario = 1.
 * Para destinatário nacional: cpfCnpj, cidadeCodigoIbge, uf e cep.
 * Para destinatário estrangeiro: codigoPais, nif, codEnderecoPostal e estadoProvincia.
 */
class Destinatario
{
    public bool $isEstrangeiro = false;
    public ?string $cpfCnpj = null;
    public ?string $razaoSocial = null;
    public ?string $logradouro = null;
    public ?string $numero = null;
    public ?string $complemento = null;
    public ?string $bairro = null;
    public ?string $cidade = null;           // Nome da cidade
    public ?string $cidadeCodigoIbge = null; // Somente destinatário nacional
    public ?string $uf = null;               // Somente destinatário nacional
    public ?string $codigoPais = null;       // Somente destinatário estrangeiro (tabela de países)
    public ?string $cep = null;              // Somente destinatário nacional
    public ?string $email = null;            // Até 3 e-mails separados por "|"
    public ?string $nif = null;              // Somente destinatário estrangeiro
    public ?string $codEnderecoPostal = null; // Somente destinatário estrangeiro
    public ?string $estadoProvincia = null;   // Somente destinatário estrangeiro
}
