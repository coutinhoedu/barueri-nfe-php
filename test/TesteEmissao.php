<?php

require __DIR__ . '/bootstrap.php';

use BarueriNfe\Builders\ArquivoRemessaBuilder;
use BarueriNfe\DTO\NotaFiscal;
use BarueriNfe\DTO\Servico;
use BarueriNfe\DTO\Tomador;
use BarueriNfe\DTO\Adn;
use BarueriNfe\DTO\Retencao;

try {
    echo "Iniciando geração do lote de Emissão (Layout RPS V4.4 - PMB004)...\n";

    // 1. Instancia o Builder com a Inscrição Municipal do Prestador
    $builder = new ArquivoRemessaBuilder("1234567");

    // =========================================================================
    // ETAPA 1: Configurar o ADN (Ambiente de Dados Nacional) - Registros 4 e 5
    // =========================================================================
    $adn = new Adn();

    // Simples Nacional: 1-Não, 2-MEI, 3-ME/EPP (3 exige $adn->regimeApuracaoSimples)
    $adn->enquadramentoSimples = 1;

    // Código NBS (9 dígitos) - Obrigatório
    $adn->codigoNBS = '115022000';

    // Indicador da operação de fornecimento (Anexo VII) - Obrigatório
    $adn->indicadorOperacao = '100301';

    // IBS/CBS: consulte as tabelas do portal DFe (o CST é derivado do cClassTrib se ficar vazio)
    $adn->classificacaoTributariaIbsCbs = '000001'; // 6 dígitos

    // Indicadores Operacionais
    $adn->usoConsumoPessoal = 0;   // 0=Não, 1=Sim
    $adn->indicadorDestinatario = 0; // 0=Próprio Tomador, 1=Terceiro (exige $adn->destinatario)

    // (Opcional) Registro Tipo 5 - Crédito Presumido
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
    $servico->codigoServico = '010700001'; // Código da atividade em Barueri (9 dígitos)
    $servico->discriminacao = 'DESENVOLVIMENTO DE SOFTWARE - COMPETENCIA 01/2026';
    $servico->valorServico = 1000.00; // Valor unitário
    $servico->quantidade = 1;

    // Vínculos Importantes
    $servico->adn = $adn;           // Anexa dados do IBS/CBS
    $servico->retencoes = $retencoes; // Anexa as retenções (o total do Registro 2 é calculado)

    // =========================================================================
    // ETAPA 4: Configurar o Tomador
    // =========================================================================
    $tomador = new Tomador();
    $tomador->cpfCnpj = '11222333000181'; // CNPJ sem formatação
    $tomador->razaoSocial = 'EMPRESA CLIENTE TESTE LTDA';
    $tomador->logradouro = 'ALAMEDA RIO NEGRO';
    $tomador->numero = '500';
    $tomador->bairro = 'ALPHAVILLE';
    $tomador->cidade = 'BARUERI';
    $tomador->estado = 'SP';
    $tomador->cep = '06454000'; // CEP Numérico 8 dígitos
    $tomador->cidadeCodigoIbge = '3505708'; // Registro 4
    $tomador->email = 'teste@cliente.com.br';

    // =========================================================================
    // ETAPA 5: Montar a Nota e Adicionar ao Lote
    // =========================================================================
    $nota = new NotaFiscal();
    $nota->numeroRps = 1001; // Seu controle sequencial (máximo 9999999)
    $nota->serieRps = 'RPS';
    $nota->dataEmissao = new \DateTime('now');
    $nota->tomador = $tomador;
    $nota->servico = $servico;

    // Fatura (opcional)
    $nota->numeroFatura = 1;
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
