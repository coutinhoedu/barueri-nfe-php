<?php

require __DIR__ . '/bootstrap.php';

use BarueriNfe\Builders\ArquivoRemessaBuilder;
use BarueriNfe\DTO\Adn;
use BarueriNfe\DTO\NotaFiscal;
use BarueriNfe\DTO\Servico;
use BarueriNfe\DTO\Tomador;

try {
    echo "Iniciando geração do lote de Cancelamento...\n";

    $builder = new ArquivoRemessaBuilder("1234567");

    // 1. Dados da Nota Original que será cancelada.
    // O Registro 2 de cancelamento repete os dados da nota e, como toda linha tipo 2,
    // exige um Registro 4 (ADN) logo em seguida (erro 601).
    $tomador = new Tomador();
    $tomador->cpfCnpj = '11222333000181';
    $tomador->razaoSocial = 'EMPRESA CLIENTE TESTE LTDA';
    $tomador->logradouro = 'ALAMEDA RIO NEGRO';
    $tomador->numero = '500';
    $tomador->bairro = 'ALPHAVILLE';
    $tomador->cidade = 'BARUERI';
    $tomador->estado = 'SP';
    $tomador->cep = '06454000';
    $tomador->cidadeCodigoIbge = '3505708';
    $tomador->email = 'teste@cliente.com.br';

    $adn = new Adn();
    $adn->codigoNBS = '115022000';
    $adn->indicadorOperacao = '100301';
    $adn->classificacaoTributariaIbsCbs = '000001';

    $notaOriginal = new NotaFiscal();
    $notaOriginal->numeroRps = 1001; // Só é gravado no motivo 03 (número do novo RPS)
    $notaOriginal->serieRps = 'RPS';
    $notaOriginal->dataEmissao = new \DateTime('2026-01-15');
    $notaOriginal->tomador = $tomador;
    $notaOriginal->servico = new Servico();
    $notaOriginal->servico->codigoServico = '010700001';
    $notaOriginal->servico->discriminacao = 'DESENVOLVIMENTO DE SOFTWARE - COMPETENCIA 01/2026';
    $notaOriginal->servico->valorServico = 1000.00;
    $notaOriginal->servico->adn = $adn;

    // 2. Dados do Cancelamento
    $dadosCancelamento = [
        // 01-Cancelamento do Serviço, 02-Dados Incorretos, 03-Substituição
        'motivoCodigo' => '02',

        // Descrição do motivo (até 180 caracteres)
        'descricao' => 'ERRO NA ALÍQUOTA INFORMADA NO CADASTRO',

        // Número, série (regime especial) e data de emissão da NF-e a ser cancelada
        'nfeNumero' => 12345,
        'nfeSerie' => null,
        'nfeData' => new \DateTime('2026-01-15'),

        // Somente no motivo 03: 1, 2, 3, 4, 5 ou 9 (Registro 4, posição 514)
        'justificativa' => null,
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
