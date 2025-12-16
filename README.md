# Biblioteca PHP para NF-e de Barueri (RPS em Lote) - Layout V4.0

[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](https://opensource.org/licenses/MIT)
[![Layout: PMB004](https://img.shields.io/badge/Layout-PMB004%20(V4.0)-blue.svg)](https://www.barueri.sp.gov.br/nfe/Manuais/RPS_Layout-v4.pdf)

Esta biblioteca oferece uma interface moderna e orientada a objetos em PHP para a comunicação com o sistema de Nota Fiscal de Serviços Eletrônica (NF-e) da **Prefeitura de Barueri, SP**.

[cite_start]A integração é realizada através da geração e envio de arquivos de Recibo Provisório de Serviços (RPS) em lote, seguindo estritamente o novo layout posicional **PMB004 (Versão 4.0)**, preparado para a Reforma Tributária com suporte a IBS e CBS[cite: 67, 175].

## ✨ Funcionalidades

-   **Compatibilidade V4.0 (PMB004)**: Totalmente aderente às novas regras vigentes a partir de 2026.
-   **Suporte a IBS e CBS**: Novos campos para o sistema tributário dual (Contribuição e Imposto sobre Bens e Serviços).
-   **Integração ADN**: Geração automática dos registros tipo 4 (obrigatório) e 5 (condicional) exigidos pelo Ambiente de Dados Nacional[cite: 308, 382].
-   **Retenções Flexíveis**: Suporte completo ao Registro Tipo 3, incluindo PIS, COFINS, CSLL, IRRF, INSS e VN (Valor Não incluso na base de cálculo)[cite: 300, 304].
-   **Emissão de NF-e**: Converta um ou mais RPS em notas fiscais, tanto individualmente quanto em lote.
-   **Cancelamento de NF-e**: Estrutura atualizada para cancelamento conforme novas regras.
-   **Arquitetura Sólida**: Desenhada com base nos princípios SOLID, utilizando DTOs, Builders e Facades.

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

## ▶️ Como Usar (Guia Rápido V4.0)
Abaixo um exemplo completo de emissão contemplando os novos objetos de ADN e Retenção.

**1. Inclusão e Configuração:**
Primeiro, inclua o autoloader do Composer e defina suas credenciais.

```php
<?php

require 'vendor/autoload.php';

use BarueriNfe\BarueriNfeClient;
use BarueriNfe\Client\SoapClient;
use BarueriNfe\DTO\NotaFiscal;
use BarueriNfe\DTO\Servico;
use BarueriNfe\DTO\Tomador;
use BarueriNfe\DTO\Adn;       // Novo na V4
use BarueriNfe\DTO\Retencao;  // Novo na V4
use BarueriNfe\Enums\Ambiente;

// --- SUAS CONFIGURAÇÕES ---
$inscricaoMunicipal = '1234567';
$ambiente = Ambiente::TESTE;
$caminhoCertificado = '/caminho/para/certificado.p12';
$senhaCertificado = 'senha';
```

**2. Montando os Dados da Nota:**
Crie os objetos que representam o tomador, o serviço e a nota fiscal (RPS). O controle da numeração do RPS é de responsabilidade do emissor.

```php
// 2.1. Dados do Tomador
// Atenção: Na V4, o CEP deve ser numérico (8 dígitos) [cite: 19]
$tomador = new Tomador();
$tomador->cpfCnpj = '99999999000191';
$tomador->razaoSocial = 'EMPRESA CLIENTE LTDA';
$tomador->logradouro = 'AVENIDA DOS TESTES';
$tomador->numero = '100';
$tomador->bairro = 'CENTRO';
$tomador->cidadeCodigoIbge = '3505708'; // Barueri
$tomador->cep = '06401000'; // Apenas números
$tomador->email = 'financeiro@cliente.com';

// 2.2. Dados do ADN (Obrigatório na V4 para IBS/CBS) [cite: 308]
$adn = new Adn();
$adn->codigoNBS = '123456789'; // Código NBS do serviço [cite: 33]
$adn->classificacaoTributariaIbsCbs = '101010'; // Consultar tabela SPED 
$adn->situacaoTributariaIbsCbs = '001';         // Consultar tabela SPED 
$adn->enquadramentoSimples = 1; // 1-Não, 2-MEI, 3-ME/EPP

// 2.3. Retenções Federais (Registro Tipo 3) [cite: 304]
$retencoes = [];
$retencoes[] = new Retencao('02', 10.50); // 02-PIS
$retencoes[] = new Retencao('03', 45.00); // 03-COFINS
// Opcional: VN - Valor Não incluso na Base de Cálculo
// $retencoes[] = new Retencao('VN', 100.00); 

// 2.4. Dados do Serviço
$servico = new Servico();
$servico->codigoServico = '01.07';
$servico->discriminacao = 'Consultoria em TI - Competência 01/2026';
$servico->valorServico = 1500.00;
$servico->issRetido = false;

// Vínculo dos novos objetos V4 ao serviço
$servico->adn = $adn;
$servico->retencoes = $retencoes;

// 2.5. Montagem da Nota (RPS)
$nota = new NotaFiscal();
$nota->numeroRps = 1001;
$nota->serieRps = 'RPS';
$nota->dataEmissao = new DateTime();
$nota->tomador = $tomador;
$nota->servico = $servico;
$nota->valorFatura = 1500.00; // Obrigatório se houver fatura
$nota->formaPagamento = 'BOLETO';
```

**3. Enviando para a Prefeitura:**
Instancie o cliente principal e chame o método de emissão. A comunicação com o Web Service da prefeitura requer o uso de certificação digital.

```php
try {
    $soapClient = new SoapClient($ambiente, $caminhoCertificado, $senhaCertificado);
    $nfeClient = new BarueriNfeClient($inscricaoMunicipal, $soapClient);
    
    echo "Enviando RPS V4 número {$nota->numeroRps}...\n";
    
    // O método emitirNota agora gera internamente os registros 1, 2, 3, 4, 5 e 9 na ordem correta
    $protocolo = $nfeClient->emitirNota($nota);
    
    echo "Lote recebido com sucesso! Protocolo: " . $protocolo;

} catch (Exception $e) {
    echo "ERRO AO ENVIAR: " . $e->getMessage();
}
```

## 🏗️ Nova Arquitetura de Registros
Para atender ao Layout PMB004, a biblioteca estrutura o arquivo de remessa da seguinte forma:

**Header (Registro 1):** Identificação do lote.

**Detalhe (Registro 2):** Dados cadastrais da nota e serviço.

**Retenções (Registro 3):** `[Novo]` Impostos retidos (PIS, COFINS, INSS, IRRF, CSLL, VN).

**ADN (Registro 4):** `[Novo]` Dados para o Ambiente de Dados Nacional (IBS/CBS).

**Complemento ADN (Registro 5):** `[Novo]` Dados condicionais (Crédito Presumido, Locação, Eventos).

**Rodapé (Registro 9):** Totalizadores.

Você preenche os DTOs (`Adn`, `Retencao`) e a biblioteca gerencia a ordem e a formatação posicional automaticamente.

## 🚨 Tabelas de Domínio (IBS/CBS)
Para o preenchimento correto dos campos $adn->classificacaoTributariaIbsCbs e $adn->situacaoTributariaIbsCbs, consulte as tabelas oficiais disponibilizadas no portal do SPED ou na documentação técnica da prefeitura.

## 🚨 Tratamento de Erros
Todas as exceções são encapsuladas e lançadas como \Exception. Em caso de falha na comunicação SOAP, a implementação do SoapClient captura o SoapFault e o relança com uma mensagem detalhada, incluindo o XML da requisição e da resposta, facilitando a depuração. Sempre envolva as chamadas à biblioteca em blocos try...catch.

## 📚 Referências Oficiais
Para detalhes sobre o layout, códigos de erro e especificações do Web Service, consulte os manuais oficiais da Prefeitura de Barueri:

**Layout do Arquivo de Remessa (V4.0 - PMB004):** https://www.barueri.sp.gov.br/nfe/Manuais/RPS_Layout-v4.pdf

**Novidades do Layout 4.0:** https://www.barueri.sp.gov.br/nfe/Manuais/RPS_Layout-Novidades-v4.pdf

**Tabela IBS/CBS (Portal SPED):** https://dfe-portal.svrs.rs.gov.br/DFE/ClassificacaoTributaria

## 📜 Licença
Distribuído sob a licença MIT. Veja LICENSE para mais informações.