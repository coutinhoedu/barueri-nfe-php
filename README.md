# Biblioteca PHP para NF-e de Barueri (RPS em Lote)

[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](https://opensource.org/licenses/MIT)
[![PHP](https://img.shields.io/badge/PHP-%3E%3D7.4-777bb4.svg)](https://www.php.net/)
[![Layout: PMB004](https://img.shields.io/badge/Layout%20RPS-PMB004%20(V4.4)-blue.svg)](https://www.barueri.sp.gov.br/nfe/Manuais/RPS_Layout.pdf)
[![Erros: V5.6](https://img.shields.io/badge/Rela%C3%A7%C3%A3o%20de%20Erros-V5.6-orange.svg)](https://www.barueri.sp.gov.br/nfe/Manuais/RPS_ListaErros.pdf)
[![Guia: v1.07](https://img.shields.io/badge/Guia%20de%20Convers%C3%A3o-v1.07-green.svg)](https://www.barueri.sp.gov.br/nfe/Manuais/Guia_Conversao_RPS_Lote-v107.pdf)

Biblioteca PHP orientada a objetos para emitir, cancelar e acompanhar Notas Fiscais de Serviços Eletrônicas (NF-e) da **Prefeitura de Barueri - SP** por meio do envio de RPS (Recibo Provisório de Serviços) em lote.

A biblioteca gera o arquivo posicional no layout **PMB004 (V4.4)**, já preparado para a Reforma Tributária (IBS/CBS e Ambiente de Dados Nacional), envia o lote pelo Web Service da prefeitura e traduz os erros do arquivo de crítica (`.ERR`) devolvido no processamento.

## 📌 Versões suportadas

| Documento da prefeitura | Versão |
|---|---|
| Layout do arquivo RPS | **4.4** (cabeçalho `PMB004`) |
| Relação de erros do arquivo RPS | **5.6** (140 códigos) |
| Guia de Conversão de RPS em Lote | **1.07** (janeiro/2026) |
| Web Service de RPS em lote (`wsrps.asmx`) | Versão 01 |

## ✨ Funcionalidades

- **Emissão de NF-e**: converte um ou vários RPS em notas fiscais (até 1000 RPS por arquivo).
- **Cancelamento de NF-e**: motivos 01 (serviço não prestado), 02 (dados incorretos) e 03 (substituição, com a justificativa exigida pelo ADN).
- **Reenvio ao ADN**: RPS com situação `R`, para corrigir informações após rejeite pelo Ambiente de Dados Nacional.
- **IBS/CBS e ADN**: Registro 4 gerado para todo Registro 2 (inclusive cancelamentos) e Registro 5 gerado automaticamente quando algum campo condicional é preenchido (crédito presumido, compras governamentais, locação de bem móvel, doação e destinatário diferente do tomador).
- **Retenções**: Registro 3 com PIS, COFINS, CSLL, IRRF, INSS e VN (valor não incluso na base de cálculo).
- **Tomador estrangeiro, exportação e serviço fora do município**: campos dos Registros 2 e 4 preenchidos conforme cada cenário do guia.
- **Validação antes do envio**: dados que a prefeitura rejeitaria são recusados localmente, com o código de erro correspondente.
- **Consulta da conversão**: acompanha a situação do lote, baixa o arquivo de retorno e devolve os erros do `.ERR` já traduzidos, com a linha e o RPS em que apareceram.
- **Catálogo de erros V5.6**: todos os códigos da relação de erros, com mensagem, solução, registro e campo.

## 📋 Requisitos

- PHP >= 7.4
- Extensões `soap`, `openssl` e `mbstring`
- Certificado digital A1 (`.pfx` ou `.p12`)

## 🚀 Instalação

```bash
composer require coutinhoedu/barueri-nfe-php
```

## ▶️ Emitindo notas

**1. Configuração**

```php
<?php

require 'vendor/autoload.php';

use BarueriNfe\BarueriNfeClient;
use BarueriNfe\Client\SoapClient;
use BarueriNfe\DTO\Adn;
use BarueriNfe\DTO\NotaFiscal;
use BarueriNfe\DTO\Retencao;
use BarueriNfe\DTO\Servico;
use BarueriNfe\DTO\Tomador;
use BarueriNfe\Enums\Ambiente;

$inscricaoMunicipal = '1234567';          // Inscrição municipal do prestador
$cnpjPrestador      = '00000000000000';   // CNPJ do prestador
$ambiente           = Ambiente::TESTE;    // Ambiente::PRODUCAO em produção

$soapClient = new SoapClient($ambiente, '/caminho/certificado.pfx', 'senha', $inscricaoMunicipal, $cnpjPrestador);
$nfeClient  = new BarueriNfeClient($inscricaoMunicipal, $soapClient);
```

**2. Dados da nota**

```php
// Tomador (dados fictícios)
$tomador = new Tomador();
$tomador->cpfCnpj = '11.222.333/0001-81';   // O dígito verificador é validado (erro 237)
$tomador->razaoSocial = 'EMPRESA CLIENTE LTDA';
$tomador->logradouro = 'AVENIDA EXEMPLO';
$tomador->numero = '100';
$tomador->bairro = 'CENTRO';
$tomador->cidade = 'BARUERI';               // Nome da cidade (Registro 2)
$tomador->estado = 'SP';
$tomador->cep = '06401000';
$tomador->cidadeCodigoIbge = '3505708';     // Código IBGE (Registro 4)
$tomador->email = 'financeiro@cliente.example'; // Até 3 e-mails, separados por ; , ou quebra de linha

// Ambiente de Dados Nacional (Registro 4)
$adn = new Adn();
$adn->codigoNBS = '115022000';                   // NBS correspondente ao código do serviço
$adn->indicadorOperacao = '100301';              // Indicador da operação de fornecimento (obrigatório)
$adn->classificacaoTributariaIbsCbs = '000001';  // cClassTrib
// $adn->situacaoTributariaIbsCbs: se vazio, usa os 3 primeiros dígitos do cClassTrib (erro 819)
$adn->enquadramentoSimples = 1;                  // 1-Não optante, 2-MEI, 3-ME/EPP

// Serviço
$servico = new Servico();
$servico->codigoServico = '010700001';      // 9 dígitos
$servico->discriminacao = "Consultoria em TI\nCompetência 01/2026"; // Até 13 linhas de 100 caracteres
$servico->valorServico = 1500.00;           // Valor unitário
$servico->quantidade = 1;
$servico->adn = $adn;
$servico->retencoes = [
    new Retencao('02', 9.75),   // PIS
    new Retencao('03', 45.00),  // COFINS
];

// RPS
$nota = new NotaFiscal();
$nota->numeroRps = 1001;                    // 1 a 9999999; a numeração é controlada pelo emissor
$nota->serieRps = 'A';
$nota->dataEmissao = new DateTime();
$nota->tomador = $tomador;
$nota->servico = $servico;
```

**3. Envio**

```php
$protocolo = $nfeClient->emitirNota($nota);

// Ou várias notas no mesmo arquivo, com identificação de remessa opcional (até 11 dígitos):
$protocolo = $nfeClient->emitirLote([$nota1, $nota2], '20260101001');
```

O total de retenções do Registro 2 é calculado a partir de `$servico->retencoes` (sem o VN), e o rodapé soma valor × quantidade de todos os RPS.

### Cenários específicos

| Cenário | O que preencher |
|---|---|
| Serviço prestado fora de Barueri | `$nota->localPrestacaoServico = '2'` e `$adn->codigoCidadePrestacao` com o IBGE do município da prestação (erro 804) |
| Endereço do local da prestação (art. 39 da LC 118/2002, prefixos 07.xx e 12, exportação) | `$nota->enderecoPrestacao = new Endereco()` |
| Serviço exportado | `$adn->servicoExportacao = 1`, `$adn->codigoPaisServico`, `$adn->codEnderecoPostalServicoExterior`, `$adn->estadoProvinciaServicoExterior` |
| Tomador estrangeiro | `$tomador->isEstrangeiro = true`, `$tomador->paisCodigo`, `$adn->nifTomador`, `$adn->codEnderecoPostalExterior`, `$adn->estadoProvinciaExterior`, `$adn->vinculoPartes` |
| Eventos (serviços iniciados em 12) | `$adn->nomeEvento`, `$adn->dataInicioEvento`, `$adn->dataFimEvento` |
| Destinatário diferente do tomador | `$adn->indicadorDestinatario = 1` e `$adn->destinatario = new Destinatario()` (gera o Registro 5) |
| ME/EPP do Simples Nacional | `$adn->enquadramentoSimples = 3` e `$adn->regimeApuracaoSimples` (veja o erro 267 abaixo) |

## ❌ Cancelando notas

```php
// Motivo 01 ou 02: $notaOriginal traz os dados do RPS/nota que está sendo cancelada
$protocolo = $nfeClient->cancelarNota(
    ['numero' => 12345, 'serie' => null, 'dataEmissao' => new DateTime('2026-11-20')],
    ['codigo' => '02', 'descricao' => 'Dados do tomador incorretos'],
    $notaOriginal
);

// Motivo 03 (substituição): informe os dados do RPS substituto e a justificativa
// (1, 2, 3, 4, 5 ou 9) que vai para o Registro 4
$protocolo = $nfeClient->cancelarNota(
    ['numero' => 12345, 'dataEmissao' => new DateTime('2026-11-20')],
    ['codigo' => '03', 'descricao' => 'Substituição por erro no valor', 'justificativa' => 9],
    $rpsSubstituto
);
```

Para vários cancelamentos no mesmo arquivo, use `cancelarLote()`. Um mesmo arquivo não mistura emissão e cancelamento.

## 🔁 Reenviando ao ADN

Quando a prefeitura solicitar o reenvio de informações ao Ambiente de Dados Nacional:

```php
$protocolo = $nfeClient->reenviarNota($notaCorrigida);   // ou reenviarLote([...])
```

## 🔎 Consultando a conversão do lote

O processamento é assíncrono. `consultarConversao()` consulta a situação do arquivo e, quando ele termina com erros, baixa o arquivo de crítica (`.ERR`) e traduz cada código:

```php
$resultado = $nfeClient->consultarConversao($protocolo);

if ($resultado->emProcessamento()) {
    // Aguardando ou em processamento: consulte novamente mais tarde
} elseif ($resultado->sucesso()) {
    // Importado (ou apenas validado): $resultado->arquivoRetorno traz o arquivo de NF-e geradas
} else {
    foreach ($resultado->errosPorRps() as $indice => $erros) {
        // $indice = posição do RPS no lote (1 = primeiro); 0 = cabeçalho, rodapé ou estrutura
        foreach ($erros as $erro) {
            echo $erro, PHP_EOL; // [804] Campo Código da Cidade do Local da Prestação ... (RPS A/1001)
        }
    }
}
```

Situações do arquivo (`$resultado->status->situacao`, constantes em `BarueriNfe\Enums\SituacaoArquivo`):

| Código | Situação |
|---|---|
| `-2` | Aguardando Processamento |
| `-1` | Em Processamento |
| `0` | Arquivo Validado (enviado apenas para validação) |
| `1` | Arquivo Importado |
| `2` | Arquivo com Erros |

Cada `ErroRps` traz:

| Propriedade | Conteúdo |
|---|---|
| `codigo`, `mensagem`, `solucao`, `campo` | Dados da relação de erros V5.6 |
| `registro` | Registro a que o erro pertence segundo a relação (`1`, `2`, `3`, `4`, `5`, `9` ou `estrutura`) |
| `registroLinha` | Registro da linha em que a prefeitura apontou o código |
| `linha` | Número da linha no arquivo |
| `indiceRps` | Posição do RPS no lote (o índice + 1 do array enviado) |
| `numeroRps`, `serieRps`, `situacaoRps` | Dados do Registro 2 do RPS (`E`, `C` ou `R`) |
| `numeroNfe` | NF-e a cancelar ou substituir, nos cancelamentos |
| `conteudoLinha` | Linha enviada, sem os códigos de erro |
| `catalogado` | `false` quando o código não consta na relação V5.6 |

`registro` e `registroLinha` podem ser diferentes: o erro 267, por exemplo, é do Registro 2, mas a prefeitura o aponta na linha do Registro 4.

No `.ERR`, cada linha é o registro enviado, completado com espaços até a posição 1970, seguido dos códigos separados por `;` (ex.: `804;` ou `100;101;`). Um `.ERR` salvo pode ser lido sem consultar o Web Service:

```php
$erros = (new \BarueriNfe\Retorno\LeitorArquivoErro())->lerArquivo('/caminho/arquivo.ERR');
```

Os métodos `consultarStatus()` (resposta bruta do Web Service), `baixarRetorno()` e `listarLotes()` continuam disponíveis.

## 🚨 Tratamento de erros

### Validações antes do envio

O builder recusa com `\InvalidArgumentException` o que a prefeitura rejeitaria. A mensagem cita o código da relação de erros:

| Erro | Validação |
|---|---|
| 204 | Número do RPS fora do intervalo 1 a 9999999 |
| 232 | Total de retenções informado diferente da soma do Registro 3 |
| 237 | CPF/CNPJ do tomador com dígito verificador inválido |
| 267 | ME/EPP do Simples Nacional (enquadramento 3) a partir de 01/11/2026: a emissão passa a ser exclusiva pelo Emissor Nacional (Resolução CGSN nº 191/2026) |
| 304 | Código de retenção repetido no mesmo RPS |
| 601 | RPS sem os dados do ADN (Registro 4) |
| 700 | Mais de 1000 RPS no arquivo |
| 801/802 | Enquadramento e regime de apuração do Simples Nacional |
| 804 | Serviço fora do município sem o IBGE do local da prestação (ou com o IBGE de Barueri) |
| 817 | Indicador da operação de fornecimento não informado |
| 819 | CST diferente dos 3 primeiros dígitos do cClassTrib |
| 832 | CPF/CNPJ do destinatário com dígito verificador inválido |
| 900 | Linha com tamanho diferente do layout |

Também são validados o código de serviço com 9 dígitos, o motivo de cancelamento (01, 02 ou 03) com descrição e o destinatário obrigatório quando `indicadorDestinatario = 1`.

### Catálogo de erros

```php
use BarueriNfe\Erros\CatalogoErros;

$erro = CatalogoErros::buscar('204');
echo $erro->registro;   // '2'
echo $erro->campo;      // 'Número do RPS'
echo $erro->mensagem;
echo $erro->solucao;

CatalogoErros::existe('804');           // true
CatalogoErros::codigosDoRegistro('5');  // ['822', '823', ...]
```

Falhas de comunicação SOAP são relançadas como `\Exception` com o XML da requisição e da resposta, para facilitar a depuração.

## 🏗️ Estrutura do arquivo de remessa

| Registro | Conteúdo | Tamanho |
|---|---|---|
| 1 | Cabeçalho: inscrição do prestador e identificação da remessa | 25 |
| 2 | RPS: dados da nota, tomador e serviço (um por RPS) | 1970 |
| 3 | Retenções e valor não incluso na base (0 ou mais por RPS) | 18 |
| 4 | Ambiente de Dados Nacional: IBS/CBS (um por RPS, inclusive cancelamentos) | 531 |
| 5 | Complemento do ADN (condicional) | 697 |
| 9 | Rodapé: total de linhas, valor dos serviços e das retenções | 38 |

Ordem: `1`, depois para cada RPS `2 → 3* → 4 → 5?`, e por fim `9`. O arquivo é gerado em ISO-8859-1, com CR+LF ao fim de cada linha. Cada linha é conferida com o tamanho do layout antes do envio.

Conforme a seção 2.8 do Guia de Conversão, posições não utilizadas são preenchidas com zeros em campos numéricos, datas e CPF/CNPJ, e com espaços em campos de texto. A alíquota do Registro 2 fica em branco quando não informada, porque zeros seriam lidos como alíquota 0 (erro 228).

## 🧪 Testes

Os testes são scripts PHP, sem dependências:

```bash
php test/TesteLayout.php    # Layout: posições, tamanhos, totais, validações e catálogo
php test/TesteRetorno.php   # Leitura do .ERR, situação do lote e consultarConversao()
```

Com Docker:

```bash
docker run --rm -v "$PWD:/app" -w /app php:8.2-cli sh -c "php test/TesteLayout.php && php test/TesteRetorno.php"
```

Para validar também arquivos `.ERR` reais, aponte a pasta onde eles estão. Esses arquivos contêm dados de clientes e não devem ser versionados:

```bash
BARUERI_ERR_DIR=/caminho/dos/arquivos php test/TesteRetorno.php
```

Os documentos usados nos testes são fictícios.

## 📝 Novidades desta versão

- Layout atualizado para a V4.4 (`PMB004`), com Registro 4 para todo RPS e Registro 5 condicional.
- Reenvio ao ADN (situação `R`) e cancelamento por substituição com justificativa.
- `consultarConversao()`, `StatusLote`, `ResultadoConversao` e `LeitorArquivoErro` para acompanhar o lote e ler o `.ERR`.
- Catálogo com os 140 códigos da relação de erros V5.6.
- Validações antes do envio, incluindo dígito verificador de CPF/CNPJ (237/832), IBGE do local da prestação (804) e ME/EPP do Simples Nacional (267).
- Campos vazios preenchidos conforme a seção 2.8 do Guia de Conversão.
- Correções: namespaces, código IBGE fixo, endereço do tomador usado como local da prestação, truncamento do número do RPS, indicador de operação fixo e totalização do rodapé sem a quantidade.
- Compatível com o uso anterior: as mudanças na API são propriedades e métodos novos e opcionais.

## 📚 Referências oficiais

- **Layout do arquivo RPS (V4.4):** https://www.barueri.sp.gov.br/nfe/Manuais/RPS_Layout.pdf
- **Relação de erros (V5.6):** https://www.barueri.sp.gov.br/nfe/Manuais/RPS_ListaErros.pdf
- **Guia de Conversão de RPS em Lote (v1.07):** https://www.barueri.sp.gov.br/nfe/Manuais/Guia_Conversao_RPS_Lote-v107.pdf
- **Manual do Web Service:** https://www.barueri.sp.gov.br/nfe/Manuais/XML_RPS_Versao_01.pdf
- **Layout do arquivo de retorno (NF-e geradas):** https://www.barueri.sp.gov.br/nfe/Manuais/NFE_Layout-v3.pdf
- **Tabela de países:** https://www.barueri.sp.gov.br/nfe/Manuais/RPS_TabelaPaises.pdf
- **Classificação tributária IBS/CBS:** https://dfe-portal.svrs.rs.gov.br/DFE/ClassificacaoTributaria
- **Documentação técnica da NFS-e Nacional (NBS e indicador de operação):** https://www.gov.br/nfse/pt-br/biblioteca/documentacao-tecnica

## 📜 Licença

Distribuído sob a licença MIT. Veja [LICENSE](LICENSE) para mais informações.
