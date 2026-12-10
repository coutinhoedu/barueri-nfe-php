<?php

namespace BarueriNfe\DTO;

/**
 * Endereço do local da prestação do serviço (Registro Tipo 2, posições 254-457).
 *
 * Obrigatório para as atividades do art. 39 da LC 118/02, códigos de serviço 07.02.01,
 * 07.02.02, 07.04.01, 07.05.01, 07.05.02, 07.06.01, 07.06.02, 07.07.01, 07.08.01,
 * 07.17.01, 07.19.01, códigos iniciados em 12, indicador de operação 020101/020201/020301
 * no Registro 4 ou serviço de exportação.
 */
class Endereco
{
    public ?string $logradouro = null;
    public ?string $numero = null;
    public ?string $complemento = null;
    public ?string $bairro = null;
    public ?string $cidade = null; // Nome da cidade
    public ?string $uf = null;
    public ?string $cep = null;    // 8 dígitos; zeros à esquerda são completados
}
