# Biblioteca PHP para NF-e de Barueri (RPS em Lote)

[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](https://opensource.org/licenses/MIT)

Esta biblioteca oferece uma interface moderna e orientada a objetos em PHP para a comunicação com o sistema de Nota Fiscal de Serviços Eletrônica (NF-e) da **Prefeitura de Barueri, SP**.

A integração é realizada através da geração e envio de arquivos de Recibo Provisório de Serviços (RPS) em lote, seguindo estritamente o layout posicional definido no documento oficial "Guia para Conversão de RPS em Lote".

## ✨ Funcionalidades

-   **Emissão de NF-e**: Converta um ou mais RPS em notas fiscais, tanto individualmente quanto em lote.
-   **Cancelamento de NF-e**: Estrutura preparada para gerar o arquivo de cancelamento.
-   **Consulta de Lotes**: Estrutura preparada para consultar o status de lotes enviados.
-   **Arquitetura Sólida**: Desenhada com base nos princípios SOLID para fácil manutenção e extensibilidade.
-   **Ambientes**: Suporte total aos ambientes de Teste (Homologação) e Produção.
-   **Interface Fluente**: Construa os dados da nota fiscal de forma clara e legível.

## 📋 Requisitos

-   PHP >= 7.4
-   Extensão `soap` do PHP
-   Extensão `openssl` do PHP
-   Certificado Digital padrão A1 (`.pfx` ou `.p12`)

## 🚀 Instalação

A instalação recomendada é via [Composer](https://getcomposer.org/):

```bash
composer require seu-vendor/barueri-nfe-php
```

## ▶️ Como Usar (Guia Rápido)

Siga os passos abaixo para emitir sua primeira nota fiscal.

**1. Inclusão e Configuração:**
Primeiro, inclua o autoloader do Composer e defina suas credenciais.

```php
<?php

require 'vendor/autoload.php';

// Importa as classes que serão utilizadas
use BarueriNfe\BarueriNfeClient;
use BarueriNfe\Client\SoapClient;
use BarueriNfe\DTO\NotaFiscal;
use BarueriNfe\DTO\Servico;
use BarueriNfe\DTO\Tomador;
use BarueriNfe\Enums\Ambiente;

// --- SUAS CONFIGURAÇÕES ---

// Sua Inscrição Municipal em Barueri
$inscricaoMunicipal = '1234567';

// Defina o ambiente (Ambiente::TESTE ou Ambiente::PRODUCAO)
// As URLs são obtidas do manual oficial
$ambiente = Ambiente::TESTE;

// Caminho absoluto para seu certificado digital A1
$caminhoCertificado = '/caminho/completo/para/seu/certificado.p12';

// Senha do seu certificado
$senhaCertificado = 'senha-do-certificado';
```

**2. Montando os Dados da Nota:**
Crie os objetos que representam o tomador, o serviço e a nota fiscal (RPS). O controle da numeração do RPS é de responsabilidade do emissor.

```php
// 2.1. Dados do Tomador (cliente)
$tomador = new Tomador();
$tomador->cpfCnpj = '99999999000191';
$tomador->razaoSocial = 'EMPRESA DE TECNOLOGIA TOMADORA LTDA';
$tomador->logradouro = 'AVENIDA DOS TESTES';
$tomador->numero = '123';
$tomador->bairro = 'BAIRRO EXEMPLO';
$tomador->cidadeCodigoIbge = '3505708'; // Código IBGE de Barueri
$tomador->cep = '06401000';
$tomador->email = 'financeiro@empresa-tomadora.com';

// 2.2. Dados do Serviço Prestado
$servico = new Servico();
$servico->codigoServico = '01070';
$servico->discriminacao = 'Serviços de desenvolvimento de software conforme proposta #123.';
$servico->valorServico = 2500.75;
$servico->valorAliquota = 2.0; // 2% de ISS

// 2.3. Dados do RPS (a nota em si)
$nota = new NotaFiscal();
$nota->numeroRps = 101; // Você deve controlar essa numeração
$nota->dataEmissao = new DateTime();
$nota->tomador = $tomador;
$nota->servico = $servico;
```

**3. Enviando para a Prefeitura:**
Instancie o cliente principal e chame o método de emissão. A comunicação com o Web Service da prefeitura requer o uso de certificação digital.

```php
try {
    // Instancia o cliente SOAP, responsável pela comunicação
    $soapClient = new SoapClient($ambiente, $caminhoCertificado, $senhaCertificado);
    
    // Instancia o cliente principal da biblioteca
    $nfeClient = new BarueriNfeClient($inscricaoMunicipal, $soapClient);
    
    echo "Enviando RPS número {$nota->numeroRps}...\n";
    
    // Envia a nota e recebe o protocolo de volta
    $protocolo = $nfeClient->emitirNota($nota);
    
    echo "Lote recebido com sucesso! Protocolo: " . $protocolo;
    // Guarde este protocolo para futuras consultas.

} catch (Exception $e) {
    echo "ERRO AO ENVIAR A NOTA: " . $e->getMessage();
}
```

## 📖 Funcionalidades Detalhadas
**Emitir Notas em Lote**
Para enviar múltiplas notas em um único lote, basta criar um array de objetos NotaFiscal e usar o método emitirLote(). O envio pode conter no máximo 1.000 notas (registros do tipo 2) por lote.

```php
// Crie a $nota1, $nota2, $nota3...
$loteDeNotas = [$nota1, $nota2, $nota3];

// Envie o lote completo
$protocolo = $nfeClient->emitirLote($loteDeNotas);
```

**Cancelamento de Nota (Exemplo de Estrutura)**
A biblioteca está preparada para o cancelamento. A implementação seguiria a mesma lógica, mas com a criação de um arquivo específico para este fim.

```php
// Exemplo de como a chamada seria
try {
    // $resultado = $nfeClient->cancelarNota(
    //     $numeroNfeParaCancelar,
    //     'Cancelamento por dados incorretos.'
    // );
    echo "Funcionalidade de cancelamento a ser implementada.";
} catch (Exception $e) {
    // ...
}
```

## 🏗️ Arquitetura
A biblioteca foi projetada para ser desacoplada e testável, seguindo os princípios SOLID.

**DTOs:** Representam os dados (NotaFiscal, Tomador, etc.).

**Builders:** Responsáveis por construir cada linha do arquivo de remessa (.txt) no formato de layout posicional.

**Services:** Orquestram a lógica, como a montagem do arquivo de lote.

**Client (Facade):** Ponto de entrada simplificado (BarueriNfeClient) que abstrai toda a complexidade.

**Interfaces:** Permitem a substituição de componentes, como o SoapClient, para testes.

## 🚨 Tratamento de Erros
Todas as exceções são encapsuladas e lançadas como \Exception. Em caso de falha na comunicação SOAP, a implementação do SoapClient captura o SoapFault e o relança com uma mensagem detalhada, incluindo o XML da requisição e da resposta, facilitando a depuração. Sempre envolva as chamadas à biblioteca em blocos try...catch.

## 📚 Referências Oficiais
Para detalhes sobre o layout, códigos de erro e especificações do Web Service, consulte os manuais oficiais da Prefeitura de Barueri:

**Layout do Arquivo de Remessa (RPS -> NF-e):** https://www.barueri.sp.gov.br/nfe/Manuais/RPS_Layout.pdf

**Layout do Arquivo de Retorno (NF-e):** https://www.barueri.sp.gov.br/nfe/Manuais/NFE_Layout.pdf

**Lista de Códigos de Erro:** https://www.barueri.sp.gov.br/nfe/Manuais/RPS_ListaErros.pdf

**Manual do Web Service (XML/SOAP):** https://www.barueri.sp.gov.br/nfe/Manuais/XML_RPS_Versao_01.pdf

**Manual Geral do Sistema NF-e:** https://www.barueri.sp.gov.br/nfe/Manuais/NFE_Manual.pdf

## 📜 Licença
Distribuído sob a licença MIT. Veja LICENSE para mais informações.