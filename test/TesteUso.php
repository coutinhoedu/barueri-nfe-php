<?php

require 'vendor/autoload.php';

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

try {
    // 1. Instancia o cliente SOAP com as credenciais
    $soapClient = new SoapClient($ambiente, $caminhoCertificado, $senhaCertificado); 
    
    // 2. Instancia o cliente principal da biblioteca
    $nfeClient = new BarueriNfeClient($inscricaoMunicipal, $soapClient);
    
    // 3. Cria os dados da nota (mesmo código do exemplo anterior)
    $tomador = new Tomador();
    // ... preencha os dados do tomador
    $servico = new Servico();
    // ... preencha os dados do serviço
    $nota = new NotaFiscal();
    // ... preencha os dados da nota
    $nota->numeroRps = 3; // Incremente o número do RPS a cada envio
    $nota->dataEmissao = new DateTime();
    $nota->tomador = $tomador;
    $nota->servico = $servico;
    
    // 4. Envia para a prefeitura
    $protocolo = $nfeClient->emitirNota($nota);
    
    echo "Lote enviado com sucesso para o ambiente de {$ambiente}! Protocolo: " . $protocolo;

} catch (Exception $e) {
    echo "Ocorreu um erro: " . $e->getMessage();
}