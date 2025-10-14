<?php

require 'vendor/autoload.php';

// Importa todas as classes necessárias
use BarueriNfe\BarueriNfeClient;
use BarueriNfe\Client\SoapClient;
use BarueriNfe\DTO\NotaFiscal;
use BarueriNfe\DTO\Servico;
use BarueriNfe\DTO\Tomador;
use BarueriNfe\Enums\Ambiente;

// --- Configuração ---
$inscricaoMunicipal = '1234567';
$ambiente = Ambiente::TESTE; // Mude para Ambiente::PRODUCAO quando estiver pronto

// --- Configuração do Certificado Digital ---
// Substitua pelos caminhos e senhas reais
$caminhoCertificado = '/caminho/para/seu/certificado.pfx';
$senhaCertificado = 'sua-senha-secreta';

/**
 * Função para testar a emissão de uma nova NF-e a partir de um RPS.
 */
function testarEmissao(BarueriNfeClient $nfeClient)
{
    echo "--- INICIANDO TESTE DE EMISSÃO ---\n";
    try {
        // 1. Dados do Tomador (cliente)
        $tomador = new Tomador();
        $tomador->cpfCnpj = '99999999000191';
        $tomador->razaoSocial = 'EMPRESA DE TECNOLOGIA TOMADORA LTDA';
        $tomador->logradouro = 'AVENIDA DOS TESTES';
        $tomador->numero = '123';
        $tomador->bairro = 'BAIRRO EXEMPLO';
        $tomador->cidadeCodigoIbge = '3505708'; // Barueri
        $tomador->cep = '06401000';
        $tomador->email = 'financeiro@empresa-tomadora.com';

        // 2. Dados do Serviço Prestado
        $servico = new Servico();
        $servico->codigoServico = '01070';
        $servico->discriminacao = 'Serviços de desenvolvimento de software (emissão de teste).';
        $servico->valorServico = 150.25;
        $servico->valorAliquota = 2.0;

        // 3. Dados do RPS
        $nota = new NotaFiscal();
        $nota->numeroRps = rand(1000, 9999); // Use um número único a cada teste
        $nota->dataEmissao = new DateTime();
        $nota->tomador = $tomador;
        $nota->servico = $servico;
        
        echo "Enviando RPS número {$nota->numeroRps} para emissão...\n";
        
        $protocolo = $nfeClient->emitirNota($nota);
        
        echo ">>> SUCESSO! Lote de emissão recebido. Protocolo: {$protocolo}\n";
    } catch (Exception $e) {
        echo ">>> ERRO na emissão: " . $e->getMessage() . "\n";
    }
    echo "--- FIM DO TESTE DE EMISSÃO ---\n\n";
}

/**
 * Função para testar o cancelamento de uma NF-e existente.
 */
function testarCancelamento(BarueriNfeClient $nfeClient)
{
    echo "--- INICIANDO TESTE DE CANCELAMENTO ---\n";
    try {
        // 1. Defina os dados da NF-e que você deseja cancelar
        $nfeParaCancelar = [
            'numero' => 12345, // **IMPORTANTE: Insira aqui o número de uma NF-e VÁLIDA emitida no ambiente de testes**
            'serie' => null,   // Preencha se houver
            'dataEmissao' => new DateTime('2025-09-20'), // Data de emissão da nota a ser cancelada
        ];

        // 2. Defina o motivo do cancelamento
        $motivo = [
            'codigo' => '02', // '01' para Cancelamento do Serviço, '02' para Dados Incorretos
            'descricao' => 'Cancelamento realizado para fins de teste de integração.'
        ];

        // 3. Recrie os DTOs com os dados EXATOS da nota original que está sendo cancelada.
        // O layout exige que os dados da nota original sejam reenviados no registro de cancelamento.
        $tomadorOriginal = new Tomador();
        $tomadorOriginal->cpfCnpj = '99999999000191';
        $tomadorOriginal->razaoSocial = 'EMPRESA DE TECNOLOGIA TOMADORA LTDA';
        // ... Preencha TODOS os outros dados do tomador original

        $servicoOriginal = new Servico();
        $servicoOriginal->codigoServico = '01070';
        $servicoOriginal->discriminacao = 'Serviços de desenvolvimento de software (emissão de teste).';
        $servicoOriginal->valorServico = 150.25;
        $servicoOriginal->valorAliquota = 2.0;
        
        $notaOriginal = new NotaFiscal();
        $notaOriginal->tomador = $tomadorOriginal;
        $notaOriginal->servico = $servicoOriginal;
        
        echo "Enviando pedido de cancelamento para a NF-e número {$nfeParaCancelar['numero']}...\n";

        $protocolo = $nfeClient->cancelarNota($nfeParaCancelar, $motivo, $notaOriginal);

        echo ">>> SUCESSO! Lote de cancelamento recebido. Protocolo: {$protocolo}\n";
    } catch (Exception $e) {
        echo ">>> ERRO no cancelamento: " . $e->getMessage() . "\n";
    }
    echo "--- FIM DO TESTE DE CANCELAMENTO ---\n\n";
}

/**
 * Função para testar a consulta de status de um lote.
 */
function testarConsultaStatus(BarueriNfeClient $nfeClient, string $protocolo)
{
    echo "--- INICIANDO TESTE DE CONSULTA DE STATUS ---\n";
    if (empty($protocolo)) {
        echo "Protocolo não fornecido. Teste de consulta ignorado.\n";
        echo "--- FIM DO TESTE DE CONSULTA DE STATUS ---\n\n";
        return;
    }

    echo "Consultando status para o protocolo: {$protocolo}\n";

    try {
        $statusResult = $nfeClient->consultarStatus($protocolo);
        
        echo ">>> SUCESSO! Resposta da consulta:\n";
        print_r($statusResult); // Exibe a estrutura completa da resposta

        // Exemplo de como você poderia usar a resposta:
        // if (isset($statusResult->Status)) {
        //     echo "Status do Lote: " . $statusResult->Status . "\n";
        //     echo "Mensagem: " . ($statusResult->Mensagem ?? 'N/A') . "\n";
        // }

    } catch (Exception $e) {
        echo ">>> ERRO na consulta de status: " . $e->getMessage() . "\n";
    }
    echo "--- FIM DO TESTE DE CONSULTA DE STATUS ---\n\n";
}

// --- BLOCO DE EXECUÇÃO PRINCIPAL ---

// 1. Configurações
$inscricaoMunicipal = '1234567';
$ambiente = Ambiente::TESTE;
$caminhoCertificado = '/caminho/completo/para/seu/certificado.p12';
$senhaCertificado = 'senha-do-certificado';

try {
    // 2. Instanciação dos clientes (feito uma única vez)
    $soapClient = new SoapClient($ambiente, $caminhoCertificado, $senhaCertificado);
    $nfeClient = new BarueriNfeClient($inscricaoMunicipal, $soapClient);

    // 3. Execução dos testes
    testarEmissao($nfeClient);
    sleep(2); // Pequena pausa para separar os logs
    // Execute o teste de emissão primeiro para obter um protocolo
    // (O ideal é salvar o protocolo retornado para usar no teste de consulta)
    // testarEmissao($nfeClient); 

    // Para testar, substitua pela string de um protocolo real e válido
    $protocoloReal = '123456789'; // << COLOQUE UM PROTOCOLO VÁLIDO AQUI
    
    testarConsultaStatus($nfeClient, $protocoloReal);
    sleep(2); // Pequena pausa para separar os logs
    testarCancelamento($nfeClient);

} catch (Exception $e) {
    die("Erro Crítico na configuração: " . $e->getMessage());
}