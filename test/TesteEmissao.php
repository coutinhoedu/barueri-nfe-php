<?php

require __DIR__ . '/vendor/autoload.php'; // Ajuste o caminho conforme seu autoloader

use BarueriNfe\Builders\ArquivoRemessaBuilder;
use BarueriNfe\DTO\NotaFiscal;
use BarueriNfe\DTO\Servico;
use BarueriNfe\DTO\Tomador;
use BarueriNfe\DTO\Adn;
use BarueriNfe\DTO\Retencao;

try {
    echo "Iniciando geração do lote de Emissão (Layout PMB004)...\n";

    // 1. Instancia o Builder com a Inscrição Municipal do Prestador
    $builder = new ArquivoRemessaBuilder("1234567");

    // =========================================================================
    // ETAPA 1: Configurar o ADN (Ambiente de Dados Nacional) - Registros 4 e 5
    // =========================================================================
    $adn = new Adn();
    
    // Simples Nacional: 1-Não, 2-MEI, 3-ME/EPP
    $adn->enquadramentoSimples = 1; 
    
    // Código NBS (9 dígitos) - Obrigatório
    $adn->codigoNBS = '123456789'; 

    // NOVOS CAMPOS IBS/CBS (Layout V4)
    // Estes códigos devem ser consultados nas tabelas do SPED/Receita
    $adn->classificacaoTributariaIbsCbs = '101010'; // Exemplo 6 dígitos
    $adn->situacaoTributariaIbsCbs = '001';         // Exemplo 3 dígitos
    
    // Indicadores Operacionais
    $adn->usoConsumoPessoal = 0;   // 0=Não, 1=Sim
    $adn->indicadorDestinatario = 0; // 0=Próprio Tomador, 1=Terceiro

    // (Opcional) Teste do Registro Tipo 5 - Crédito Presumido
    // Se preenchido, o Builder gerará automaticamente a linha tipo 5
    $adn->creditoPresumido = '05'; 

    // =========================================================================
    // ETAPA 2: Configurar as Retenções (Registro Tipo 3)
    // =========================================================================
    $retencoes = [];
    // 02-PIS/PASEP
    $retencoes[] = new Retencao('02', 6.50); 
    // 03-COFINS
    $retencoes[] = new Retencao('03', 30.00); 

    // =========================================================================
    // ETAPA 3: Configurar o Serviço e Vincular ADN/Retenções
    // =========================================================================
    $servico = new Servico();
    $servico->codigoServico = '01.07'; // Item da LC 116
    $servico->discriminacao = 'DESENVOLVIMENTO DE SOFTWARE - COMPETENCIA 01/2026';
    $servico->valorServico = 1000.00; // Valor bruto
    $servico->issRetido = false;
    
    // Vínculos Importantes
    $servico->adn = $adn;           // Anexa dados do IBS/CBS
    $servico->retencoes = $retencoes; // Anexa as retenções

    // =========================================================================
    // ETAPA 4: Configurar o Tomador
    // =========================================================================
    $tomador = new Tomador();
    $tomador->tipoPessoa = 'J'; 
    $tomador->documento = '50666838000199'; // CNPJ sem formatação
    $tomador->razaoSocial = 'EMPRESA CLIENTE TESTE LTDA';
    
    // Endereço (Novas regras V4 exigem CEP numérico)
    $tomador->endereco = 'ALAMEDA RIO NEGRO';
    $tomador->numero = '500';
    $tomador->bairro = 'ALPHAVILLE';
    $tomador->cidade = 'BARUERI'; // Se for Barueri, usar código IBGE no ADN é boa prática
    $tomador->uf = 'SP';
    $tomador->cep = '06454000'; // CEP Numérico 8 dígitos
    $tomador->email = 'teste@cliente.com.br';

    // =========================================================================
    // ETAPA 5: Montar a Nota e Adicionar ao Lote
    // =========================================================================
    $nota = new NotaFiscal();
    $nota->numeroRps = '1001'; // Seu controle sequencial
    $nota->serieRps = 'RPS';
    $nota->dataEmissao = new \DateTime('now');
    $nota->tomador = $tomador;
    $nota->servico = $servico;
    
    // Campos obrigatórios adicionais V4
    $nota->valorFatura = 1000.00;
    $nota->formaPagamento = 'BOLETO'; 

    // Adiciona ao builder
    $builder->addNota($nota);

    // =========================================================================
    // ETAPA 6: Gerar Arquivo
    // =========================================================================
    $conteudo = $builder->build();
    
    $nomeArquivo = 'REMESSA_EMISSAO_' . date('Ymd_His') . '.txt';
    file_put_contents(__DIR__ . '/' . $nomeArquivo, $conteudo);

    echo "Sucesso! Arquivo gerado: {$nomeArquivo}\n";
    echo "Verifique se o Registro Tipo 4 e 5 foram gerados corretamente.\n";

} catch (\Exception $e) {
    echo "Erro ao gerar arquivo: " . $e->getMessage() . "\n";
}