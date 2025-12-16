<?php

require __DIR__ . '/vendor/autoload.php';

use BarueriNfe\Builders\ArquivoRemessaBuilder;
use BarueriNfe\DTO\NotaFiscal;
use BarueriNfe\DTO\Servico;

try {
    echo "Iniciando geração do lote de Cancelamento...\n";

    $builder = new ArquivoRemessaBuilder("1234567");

    // 1. Identificar a Nota Original que será cancelada
    $notaOriginal = new NotaFiscal();
    $notaOriginal->numeroRps = '1001'; // O mesmo número do RPS original
    $notaOriginal->serieRps = 'RPS';
    
    // É necessário instanciar o serviço apenas para validar o valor no rodapé (se necessário),
    // mas num cancelamento puro, o valor do serviço muitas vezes vai zerado ou mantém o original.
    // Vamos manter o original para consistência.
    $notaOriginal->servico = new Servico();
    $notaOriginal->servico->valorServico = 1000.00;

    [cite_start]// 2. Dados do Cancelamento [cite: 592]
    $dadosCancelamento = [
        // 01-Cancelamento Serviço, 02-Dados Incorretos, 03-Substituição
        'codigo_motivo' => '02', 
        
        // Descrição do motivo (até 180 caracteres)
        'descricao_motivo' => 'ERRO NA ALÍQUOTA INFORMADA NO CADASTRO',
        
        // Se a nota JÁ FOI convertida em NF-e pela prefeitura, informe o número.
        // Se ainda é apenas RPS não convertido, pode ser 0 ou o número provisório.
        'numero_nfe' => 12345, 
        
        // Data de emissão da nota original (AAAAMMDD)
        'data_emissao_nfe' => '20260115',
        
        // Série da NF-e (se houver, senão vazio)
        'serie_nfe' => ''
    ];

    // 3. Adiciona a operação de cancelamento
    $builder->addCancelamento($notaOriginal, $dadosCancelamento);

    // 4. Gera Arquivo
    $conteudo = $builder->build();
    
    $nomeArquivo = 'REMESSA_CANCELAMENTO_' . date('Ymd_His') . '.txt';
    file_put_contents(__DIR__ . '/' . $nomeArquivo, $conteudo);

    echo "Sucesso! Arquivo de cancelamento gerado: {$nomeArquivo}\n";

} catch (\Exception $e) {
    echo "Erro ao gerar arquivo: " . $e->getMessage() . "\n";
}