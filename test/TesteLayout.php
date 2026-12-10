<?php

/**
 * Verifica o arquivo de remessa contra o layout RPS V4.4 e o catálogo de erros V5.6.
 * Uso: php test/TesteLayout.php  (sai com código 1 se alguma verificação falhar)
 */

require __DIR__ . '/bootstrap.php';

use BarueriNfe\Builders\ArquivoRemessaBuilder;
use BarueriNfe\DTO\Adn;
use BarueriNfe\DTO\Destinatario;
use BarueriNfe\DTO\Endereco;
use BarueriNfe\DTO\NotaFiscal;
use BarueriNfe\DTO\Retencao;
use BarueriNfe\DTO\Servico;
use BarueriNfe\DTO\Tomador;
use BarueriNfe\Erros\CatalogoErros;

$falhas = 0;
$total = 0;

function verificar(bool $condicao, string $descricao): void
{
    global $falhas, $total;
    $total++;
    if (!$condicao) {
        $falhas++;
        echo "  FALHOU: {$descricao}\n";
    }
}

function igual($esperado, $obtido, string $descricao): void
{
    verificar($esperado === $obtido, $descricao . ' (esperado ' . var_export($esperado, true) . ', obtido ' . var_export($obtido, true) . ')');
}

/** Campo pela posição do manual (início e fim, base 1). */
function campo(string $linha, int $inicio, int $fim): string
{
    return substr($linha, $inicio - 1, $fim - $inicio + 1);
}

function lancaExcecao(callable $fn, string $trecho, string $descricao): void
{
    try {
        $fn();
        verificar(false, "{$descricao}: nenhuma exceção lançada");
    } catch (\Throwable $e) {
        verificar(strpos($e->getMessage(), $trecho) !== false, "{$descricao}: mensagem '{$e->getMessage()}' não contém '{$trecho}'");
    }
}

function novaNota(int $numero = 1001): NotaFiscal
{
    $tomador = new Tomador();
    $tomador->cpfCnpj = '11.222.333/0001-81';
    $tomador->razaoSocial = 'EMPRESA CLIENTE TESTE LTDA';
    $tomador->logradouro = 'ALAMEDA RIO NEGRO';
    $tomador->numero = '500';
    $tomador->bairro = 'ALPHAVILLE';
    $tomador->cidade = 'BARUERI';
    $tomador->estado = 'SP';
    $tomador->cep = '06454-000';
    $tomador->cidadeCodigoIbge = '3505708';
    $tomador->email = "financeiro@cliente.com.br\nfiscal@cliente.com.br";

    $adn = new Adn();
    $adn->codigoNBS = '115022000';
    $adn->indicadorOperacao = '100301';
    $adn->classificacaoTributariaIbsCbs = '000001';

    $servico = new Servico();
    $servico->codigoServico = '010700001';
    $servico->discriminacao = str_repeat('Á', 150) . "\nSegunda linha";
    $servico->valorServico = 500.25;
    $servico->quantidade = 2;
    $servico->adn = $adn;
    $servico->retencoes = [new Retencao('02', 6.50), new Retencao('03', 30.00), new Retencao('VN', 100.00)];

    $nota = new NotaFiscal();
    $nota->numeroRps = $numero;
    $nota->serieRps = 'A';
    $nota->dataEmissao = new DateTime('2026-12-01 10:20:30');
    $nota->tomador = $tomador;
    $nota->servico = $servico;
    $nota->numeroFatura = 77;
    $nota->valorFatura = 1000.50;
    $nota->formaPagamento = 'BOLETO';

    return $nota;
}

// ---------------------------------------------------------------------------
echo "1. Emissão com retenções, ADN e Registro 5\n";
// ---------------------------------------------------------------------------
$nota = novaNota();
$nota->enderecoPrestacao = new Endereco();
$nota->enderecoPrestacao->logradouro = 'RUA DO EVENTO';
$nota->enderecoPrestacao->cep = '6401220';

$destinatario = new Destinatario();
$destinatario->cpfCnpj = '12345678000195';
$destinatario->razaoSocial = 'DESTINATARIO LTDA';
$destinatario->cidadeCodigoIbge = '3550308';
$destinatario->uf = 'SP';
$destinatario->cep = '01001000';
$nota->servico->adn->indicadorDestinatario = 1;
$nota->servico->adn->destinatario = $destinatario;
$nota->servico->adn->chaveNfseReferenciada = str_repeat('9', 50);

$arquivo = (new ArquivoRemessaBuilder('1234567'))
    ->setIdentificacaoRemessa('20261201001')
    ->addNota($nota)
    ->addNota(novaNota(1002))
    ->build();

$linhas = explode("\r\n", $arquivo);
igual('', array_pop($linhas), 'arquivo termina com CR+LF');
igual('1233345233349', implode('', array_map(function ($l) { return $l[0]; }, $linhas)), 'sequência 1,2,3,3,3,4,5,2,3,3,3,4,9');
foreach ($linhas as $i => $l) {
    igual(ArquivoRemessaBuilder::TAMANHO_REGISTRO[$l[0]], strlen($l), 'tamanho da linha ' . ($i + 1) . " (tipo {$l[0]})");
}

[$h, $r2] = [$linhas[0], $linhas[1]];
igual('1234567', campo($h, 2, 8), 'header: inscrição');
igual('PMB004', campo($h, 9, 14), 'header: versão');
igual('20261201001', campo($h, 15, 25), 'header: identificação');

igual('RPS  ', campo($r2, 2, 6), 'reg2: tipo RPS');
igual('0000001001', campo($r2, 16, 25), 'reg2: número do RPS sem truncar');
igual('20261201', campo($r2, 26, 33), 'reg2: data');
igual('102030', campo($r2, 34, 39), 'reg2: hora');
igual('E', campo($r2, 40, 40), 'reg2: situação');
igual('010700001', campo($r2, 243, 251), 'reg2: código do serviço');
igual('RUA DO EVENTO', rtrim(campo($r2, 254, 328)), 'reg2: endereço da prestação (não o do tomador)');
igual('06401220', campo($r2, 450, 457), 'reg2: CEP da prestação com zero à esquerda');
igual('000002', campo($r2, 458, 463), 'reg2: quantidade');
igual('000000000050025', campo($r2, 464, 478), 'reg2: valor unitário');
igual('     ', campo($r2, 479, 483), 'reg2: alíquota fora do município em branco');
igual('000000000003650', campo($r2, 484, 498), 'reg2: total de retenções sem VN');
igual('2', campo($r2, 499, 499), 'reg2: tomador brasileiro');
igual('2', campo($r2, 503, 503), 'reg2: não exportação');
igual('2', campo($r2, 504, 504), 'reg2: indicador CNPJ');
igual('11222333000181', campo($r2, 505, 518), 'reg2: CNPJ');
igual('06454000', campo($r2, 775, 782), 'reg2: CEP do tomador');
igual('financeiro@cliente.com.br|fiscal@cliente.com.br', rtrim(campo($r2, 783, 934)), 'reg2: e-mails separados por |');
igual('000077', campo($r2, 935, 940), 'reg2: fatura');
$disc = rtrim(campo($r2, 971, 1970));
igual(chr(0xC1), $disc[0], 'reg2: discriminação em ISO-8859-1');
igual(100, strpos($disc, '|'), 'reg2: "|" após 100 caracteres');
igual('|Segunda linha', substr($disc, 151), 'reg2: quebra de linha do texto vira "|"');

$r3 = $linhas[2];
igual('02000000000000650', campo($r3, 2, 18), 'reg3: código e valor');

$r4 = $linhas[5];
igual('1', campo($r4, 2, 2), 'reg4: enquadramento');
igual('0', campo($r4, 3, 3), 'reg4: regime zerado fora do ME/EPP');
igual('000', campo($r4, 4, 6), 'reg4: país zerado (serviço no Brasil)');
igual('3505708', campo($r4, 7, 13), 'reg4: IBGE da prestação (Barueri por padrão)');
igual('3505708', campo($r4, 14, 20), 'reg4: IBGE do tomador');
igual('115022000', campo($r4, 61, 69), 'reg4: NBS');
igual('100301', campo($r4, 515, 520), 'reg4: indicador de operação');
igual('000001', campo($r4, 521, 526), 'reg4: cClassTrib');
igual('000', campo($r4, 527, 529), 'reg4: CST derivado do cClassTrib');
igual('1', campo($r4, 531, 531), 'reg4: indicador do destinatário');

$r5 = $linhas[6];
igual(str_repeat('9', 50), campo($r5, 6, 55), 'reg5: chave de 50 dígitos sem perder precisão');
igual('2', campo($r5, 218, 218), 'reg5: destinatário nacional');
igual('12345678000195', campo($r5, 219, 232), 'reg5: CNPJ do destinatário');
igual('3550308', campo($r5, 487, 493), 'reg5: IBGE do destinatário');
igual('01001000', campo($r5, 499, 506), 'reg5: CEP do destinatário');

$r9 = end($linhas);
igual('0000013', campo($r9, 2, 8), 'reg9: total de linhas (1,2,3,4,5,9)');
igual('000000000200100', campo($r9, 9, 23), 'reg9: serviços = 2 x (500,25 x 2)');
igual('000000000027300', campo($r9, 24, 38), 'reg9: registro 3 com VN = 2 x 136,50');

// ---------------------------------------------------------------------------
echo "2. Cancelamento por substituição (motivo 03)\n";
// ---------------------------------------------------------------------------
$cancel = novaNota(2001);
$cancel->servico->retencoes = [];
$arquivo = (new ArquivoRemessaBuilder('1234567'))
    ->addCancelamento($cancel, [
        'motivoCodigo' => '03',
        'nfeNumero' => 12345,
        'nfeData' => '2026-11-20',
        'descricao' => 'SUBSTITUICAO POR ERRO NO VALOR',
        'justificativa' => 9,
    ])
    ->build();
$linhas = explode("\r\n", rtrim($arquivo, "\r\n"));
igual('1249', implode('', array_map(function ($l) { return $l[0]; }, $linhas)), 'cancelamento leva Registro 4');
igual('0000002001', campo($linhas[1], 16, 25), 'reg2 C: número do novo RPS no motivo 03');
igual('C03', campo($linhas[1], 40, 42), 'reg2 C: situação e motivo');
igual('0012345', campo($linhas[1], 43, 49), 'reg2 C: NF-e substituída');
igual('20261120', campo($linhas[1], 55, 62), 'reg2 C: data da NF-e');
igual('9', campo($linhas[2], 514, 514), 'reg4 C: justificativa da substituição');
foreach ($linhas as $i => $l) {
    igual(ArquivoRemessaBuilder::TAMANHO_REGISTRO[$l[0]], strlen($l), 'cancelamento: tamanho da linha ' . ($i + 1));
}

// ---------------------------------------------------------------------------
echo "3. Reenvio após rejeite do ADN e tomador estrangeiro\n";
// ---------------------------------------------------------------------------
$reenvio = novaNota(3001);
$reenvio->tomador->isEstrangeiro = true;
$reenvio->tomador->paisCodigo = '249';
$reenvio->servico->adn->nifTomador = 'NIF-123';
$reenvio->servico->adn->servicoExportacao = 1;
$reenvio->servico->adn->codigoPaisServico = '249';
$arquivo = (new ArquivoRemessaBuilder('1234567'))->addReenvio($reenvio)->build();
$linhas = explode("\r\n", rtrim($arquivo, "\r\n"));
igual('R', campo($linhas[1], 40, 40), 'reg2: situação R');
igual('1', campo($linhas[1], 499, 499), 'reg2: tomador estrangeiro');
igual('249', campo($linhas[1], 500, 502), 'reg2: país do tomador');
igual('1', campo($linhas[1], 503, 503), 'reg2: exportação');
igual('000000000000000', campo($linhas[1], 504, 518), 'reg2: CPF/CNPJ zerado para estrangeiro');
igual('ALAMEDA RIO NEGRO', rtrim(campo($linhas[1], 579, 653)), 'reg2: endereço do tomador estrangeiro mantido');
igual('  00000000', campo($linhas[1], 773, 782), 'reg2: UF em branco e CEP zerado para estrangeiro');
$r4 = $linhas[5];
igual('249', campo($r4, 4, 6), 'reg4: país do serviço na exportação');
igual('00000000000000', campo($r4, 7, 20), 'reg4: IBGEs zerados (exterior/estrangeiro)');
igual('NIF-123', rtrim(campo($r4, 21, 60)), 'reg4: NIF');

// ---------------------------------------------------------------------------
echo "4. Validações antes do envio\n";
// ---------------------------------------------------------------------------
lancaExcecao(function () {
    $n = novaNota();
    $n->servico->adn = null;
    (new ArquivoRemessaBuilder('1234567'))->addNota($n)->build();
}, '601', 'sem ADN');
lancaExcecao(function () {
    $n = novaNota(10000000);
    (new ArquivoRemessaBuilder('1234567'))->addNota($n)->build();
}, '204', 'número do RPS acima do máximo');
lancaExcecao(function () {
    $n = novaNota();
    $n->servico->codigoServico = '01.07';
    (new ArquivoRemessaBuilder('1234567'))->addNota($n)->build();
}, '9 dígitos', 'código de serviço curto');
lancaExcecao(function () {
    $n = novaNota();
    $n->servico->retencoes[] = new Retencao('02', 1.00);
    (new ArquivoRemessaBuilder('1234567'))->addNota($n)->build();
}, '304', 'código de retenção duplicado');
lancaExcecao(function () {
    $n = novaNota();
    $n->valorTotalRetencoes = 99.99;
    (new ArquivoRemessaBuilder('1234567'))->addNota($n)->build();
}, '232', 'total de retenções divergente');
lancaExcecao(function () {
    $n = novaNota();
    $n->servico->adn->indicadorOperacao = null;
    (new ArquivoRemessaBuilder('1234567'))->addNota($n)->build();
}, '817', 'sem indicador de operação');
lancaExcecao(function () {
    $n = novaNota();
    $n->servico->adn->situacaoTributariaIbsCbs = '200';
    (new ArquivoRemessaBuilder('1234567'))->addNota($n)->build();
}, '819', 'CST diferente do cClassTrib');
lancaExcecao(function () {
    $n = novaNota();
    $n->servico->adn->indicadorDestinatario = 1;
    (new ArquivoRemessaBuilder('1234567'))->addNota($n)->build();
}, 'destinatário', 'indicador de destinatário sem destinatário');
lancaExcecao(function () {
    $n = novaNota();
    $n->tomador->cpfCnpj = '11.222.333/0001-82'; // fictício, dígito verificador errado
    (new ArquivoRemessaBuilder('1234567'))->addNota($n)->build();
}, '237', 'CNPJ do tomador com dígito verificador inválido');
lancaExcecao(function () {
    $n = novaNota();
    $n->localPrestacaoServico = '2';
    (new ArquivoRemessaBuilder('1234567'))->addNota($n)->build();
}, '804', 'serviço fora do município sem código IBGE da prestação');
lancaExcecao(function () {
    $n = novaNota();
    $n->localPrestacaoServico = '2';
    $n->servico->adn->codigoCidadePrestacao = '3505708';
    (new ArquivoRemessaBuilder('1234567'))->addNota($n)->build();
}, '804', 'serviço fora do município com IBGE de Barueri');
lancaExcecao(function () {
    $n = novaNota();
    $n->servico->adn->enquadramentoSimples = 3;
    $n->servico->adn->regimeApuracaoSimples = 1;
    (new ArquivoRemessaBuilder('1234567'))->addNota($n)->build();
}, '267', 'ME/EPP do Simples após 01/11/2026');
$foraDoMunicipio = novaNota();
$foraDoMunicipio->localPrestacaoServico = '2';
$foraDoMunicipio->servico->adn->codigoCidadePrestacao = '3534401';
$r4Fora = explode("\r\n", (new ArquivoRemessaBuilder('1234567'))->addNota($foraDoMunicipio)->build())[5];
igual('3534401', campo($r4Fora, 7, 13), 'reg4: IBGE do local da prestação fora do município');
lancaExcecao(function () {
    $b = new ArquivoRemessaBuilder('1234567');
    for ($i = 1; $i <= 1001; $i++) {
        $b->addNota(novaNota($i));
    }
    $b->build();
}, '700', 'mais de 1000 RPS');

// ---------------------------------------------------------------------------
echo "5. Catálogo de erros V5.6\n";
// ---------------------------------------------------------------------------
igual(140, count(CatalogoErros::codigos()), 'quantidade de códigos');
$erro = CatalogoErros::buscar('204');
igual('2', $erro->registro, '204: registro');
igual('Número do RPS', $erro->campo, '204: campo');
verificar(strpos($erro->mensagem, '0009999999') !== false, '204: mensagem');
igual('estrutura', CatalogoErros::buscar('0')->registro, '000 aceita código sem zeros à esquerda');
igual('Lay-Out do arquivo fora dos padrões', CatalogoErros::buscar('000')->mensagem, '000: mensagem');
igual('4', CatalogoErros::buscar('817')->registro, '817: registro 4');
igual('5', CatalogoErros::buscar('846')->registro, '846: registro 5');
igual(false, CatalogoErros::buscar('999')->catalogado, 'código desconhecido não se perde');
igual(['100', '101', '102', '103'], CatalogoErros::codigosDoRegistro('1'), 'códigos do registro 1');
igual(68, count(CatalogoErros::codigosDoRegistro('2')), 'códigos do registro 2 (200 a 267)');

echo "\n" . ($total - $falhas) . "/{$total} verificações passaram.\n";
exit($falhas > 0 ? 1 : 0);
