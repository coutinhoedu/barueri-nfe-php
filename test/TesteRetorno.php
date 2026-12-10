<?php

/**
 * Verifica a leitura do arquivo de crítica (.ERR) e a consulta de conversão do lote.
 *
 * Uso: php test/TesteRetorno.php
 * Para validar também arquivos .ERR reais (não versionados), informe a pasta:
 *   BARUERI_ERR_DIR=/caminho/dos/arquivos php test/TesteRetorno.php
 */

require __DIR__ . '/bootstrap.php';

use BarueriNfe\BarueriNfeClient;
use BarueriNfe\Builders\ArquivoRemessaBuilder;
use BarueriNfe\DTO\Adn;
use BarueriNfe\DTO\NotaFiscal;
use BarueriNfe\DTO\Servico;
use BarueriNfe\DTO\StatusLote;
use BarueriNfe\DTO\Tomador;
use BarueriNfe\Enums\SituacaoArquivo;
use BarueriNfe\Interfaces\ClientInterface;
use BarueriNfe\Retorno\LeitorArquivoErro;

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

function notaSimples(int $numero): NotaFiscal
{
    $tomador = new Tomador();
    $tomador->cpfCnpj = '11.222.333/0001-81';
    $tomador->razaoSocial = 'CLIENTE ÁGUA LTDA';
    $tomador->logradouro = 'ALAMEDA RIO NEGRO';
    $tomador->numero = '500';
    $tomador->bairro = 'ALPHAVILLE';
    $tomador->cidade = 'BARUERI';
    $tomador->estado = 'SP';
    $tomador->cep = '06454000';
    $tomador->cidadeCodigoIbge = '3505708';

    $adn = new Adn();
    $adn->codigoNBS = '115022000';
    $adn->indicadorOperacao = '100301';
    $adn->classificacaoTributariaIbsCbs = '000001';

    $servico = new Servico();
    $servico->codigoServico = '010700001';
    $servico->discriminacao = 'Serviço de teste';
    $servico->valorServico = 100.00;
    $servico->adn = $adn;

    $nota = new NotaFiscal();
    $nota->numeroRps = $numero;
    $nota->serieRps = 'A';
    $nota->dataEmissao = new DateTime('2026-12-01 10:00:00');
    $nota->servico = $servico;
    $nota->tomador = $tomador;

    return $nota;
}

/**
 * Monta um .ERR como a prefeitura devolve: cada linha completada até 1970 posições,
 * códigos a partir da 1971, em ISO-8859-1 e CR+LF.
 *
 * @param array<int, string> $codigosPorLinha índice da linha (base 0) => "804;" etc.
 */
function montarErr(string $remessa, array $codigosPorLinha): string
{
    $linhas = explode("\r\n", rtrim($remessa, "\r\n"));
    foreach ($linhas as $i => $linha) {
        $linhas[$i] = str_pad($linha, LeitorArquivoErro::TAMANHO_LINHA, ' ') . ($codigosPorLinha[$i] ?? '');
    }

    return implode("\r\n", $linhas) . "\r\n";
}

$emissao = (new ArquivoRemessaBuilder('1234567'))
    ->addNota(notaSimples(501))
    ->addNota(notaSimples(502))
    ->build();
$cancelamento = (new ArquivoRemessaBuilder('1234567'))
    ->addCancelamento(notaSimples(0), [
        'motivoCodigo' => '01',
        'nfeNumero' => 7788,
        'nfeData' => '2026-11-20',
        'descricao' => 'SERVIÇO NÃO PRESTADO',
    ])
    ->build();
// O builder não mistura emissão e cancelamento; para o leitor basta a sequência de registros.
$le = explode("
", rtrim($emissao, "
"));
$lc = explode("
", rtrim($cancelamento, "
"));
$remessa = implode("
", array_merge(array_slice($le, 0, -1), array_slice($lc, 1, 2), array_slice($le, -1))) . "
";
// Linhas: 0=1, 1=2(501), 2=4, 3=2(502), 4=4, 5=2(C), 6=4, 7=9
$err = montarErr($remessa, [
    0 => '100;101;',
    2 => '804;',
    3 => '237;',
    6 => '267;',
    7 => '999;',
]);

// ---------------------------------------------------------------------------
echo "1. Leitura do arquivo .ERR\n";
// ---------------------------------------------------------------------------
$erros = (new LeitorArquivoErro())->ler($err);
igual(6, count($erros), 'quantidade de códigos lidos');
igual(['100', '101', '804', '237', '267', '999'], array_map(function ($e) { return $e->codigo; }, $erros), 'códigos na ordem do arquivo');

[$e100, $e101, $e804, $e237, $e267, $e999] = $erros;
igual(1, $e100->linha, '100: linha do cabeçalho');
igual('1', $e100->registroLinha, '100: registro da linha');
igual(null, $e100->indiceRps, '100: cabeçalho sem RPS');
igual('1', $e101->registro, '101: registro do catálogo');

igual(3, $e804->linha, '804: linha 3');
igual('4', $e804->registroLinha, '804: apontado no Registro 4');
igual('4', $e804->registro, '804: registro do catálogo');
igual(1, $e804->indiceRps, '804: primeiro RPS do lote');
igual(501, $e804->numeroRps, '804: número do RPS');
igual('A', $e804->serieRps, '804: série do RPS');
igual('E', $e804->situacaoRps, '804: situação E');
verificar(strpos($e804->mensagem, 'Cidade') !== false || strpos($e804->mensagem, 'cidade') !== false, '804: mensagem do catálogo');
verificar(strpos($e804->conteudoLinha, '804') === false && $e804->conteudoLinha[0] === '4', '804: conteúdo da linha sem os códigos');

igual(2, $e237->indiceRps, '237: segundo RPS');
igual(502, $e237->numeroRps, '237: número do RPS');
igual('2', $e237->registroLinha, '237: Registro 2');
verificar(strpos($e237->conteudoLinha, 'CLIENTE ÁGUA LTDA') !== false, '237: conteúdo convertido para UTF-8');

igual(3, $e267->indiceRps, '267: terceiro RPS (cancelamento)');
igual(null, $e267->numeroRps, '267: RPS zerado no cancelamento 01');
igual(7788, $e267->numeroNfe, '267: NF-e a cancelar');
igual('C', $e267->situacaoRps, '267: situação C');
igual('4', $e267->registroLinha, '267: apontado na linha do Registro 4');
igual('2', $e267->registro, '267: catálogo diz Registro 2');
verificar(strpos((string) $e267, 'NF-e 7788') !== false, '267: __toString identifica a NF-e');

igual(false, $e999->catalogado, '999: código fora do catálogo');
igual(null, $e999->indiceRps, '999: rodapé sem RPS');

$semPadding = "1PMB0041234567\r\n2 RPS curto 204;205;\r\n";
$curtos = (new LeitorArquivoErro())->ler($semPadding);
igual(['204', '205'], array_map(function ($e) { return $e->codigo; }, $curtos), 'linha sem preenchimento até 1970');
igual(0, count((new LeitorArquivoErro())->ler($remessa)), 'remessa sem códigos não gera erros');

// ---------------------------------------------------------------------------
echo "2. Status do lote\n";
// ---------------------------------------------------------------------------
$status = StatusLote::fromResposta((object) [
    'NomeArquivoOrginal' => 'remessa.txt',
    'DataEnvioArq' => '2026-12-09T16:00:49',
    'CodigoRemessa' => '00000000123',
    'ApenasValidaArq' => 'false',
    'SituacaoArq' => '2-Arquivo com Erros',
    'NomeArqRetorno' => 'ENV4XX.ERR',
]);
igual(SituacaoArquivo::ERROS, $status->situacao, 'situação extraída do texto');
igual(true, $status->comErros(), 'comErros');
igual(false, $status->apenasValidacao, 'ApenasValidaArq "false"');
igual('Arquivo com Erros', $status->descricao(), 'descrição');
igual(true, StatusLote::fromResposta((object) ['SituacaoArq' => '-1'])->emProcessamento(), '-1 em processamento');
igual(true, StatusLote::fromResposta((object) ['SituacaoArq' => 1])->sucesso(), '1 importado');

// ---------------------------------------------------------------------------
echo "3. consultarConversao()\n";
// ---------------------------------------------------------------------------
$clienteFalso = new class implements ClientInterface {
    public object $status;
    public string $arquivo = '';
    public array $baixados = [];

    public function enviarLote(string $conteudoArquivo): string { return 'PROTO'; }
    public function consultarStatusLote(string $protocolo): object { return $this->status; }
    public function baixarArquivoRetorno(string $nomeArquivoRetorno): string
    {
        $this->baixados[] = $nomeArquivoRetorno;
        return $this->arquivo;
    }
    public function listarArquivos(\DateTimeInterface $data, ?string $status = null): array { return []; }
};
$client = new BarueriNfeClient('1234567', $clienteFalso);

$clienteFalso->status = (object) ['SituacaoArq' => '-2', 'NomeArqRetorno' => ''];
$r = $client->consultarConversao('PROTO');
igual(true, $r->emProcessamento(), 'aguardando: em processamento');
igual([], $clienteFalso->baixados, 'aguardando: nada baixado');

$clienteFalso->status = (object) ['SituacaoArq' => '2', 'NomeArqRetorno' => 'ENV4XX.ERR'];
$clienteFalso->arquivo = $err;
$r = $client->consultarConversao('PROTO');
igual(['ENV4XX.ERR'], $clienteFalso->baixados, 'erros: baixa o .ERR');
igual(true, $r->possuiErros(), 'erros: possuiErros');
igual(6, count($r->erros), 'erros: códigos lidos');
$porRps = $r->errosPorRps();
igual([0, 1, 2, 3], array_keys($porRps), 'errosPorRps: chaves (0 = cabeçalho/rodapé)');
igual(3, count($porRps[0]), 'errosPorRps: cabeçalho e rodapé');

$clienteFalso->status = (object) ['SituacaoArq' => '1', 'NomeArqRetorno' => 'ENV4XX.RET'];
$clienteFalso->arquivo = "1RETORNO\r\n";
$r = $client->consultarConversao('PROTO');
igual(true, $r->sucesso(), 'importado: sucesso');
igual([], $r->erros, 'importado: sem erros');
igual("1RETORNO\r\n", $r->arquivoRetorno, 'importado: arquivo de NF-e disponível');

// ---------------------------------------------------------------------------
$pasta = getenv('BARUERI_ERR_DIR');
if ($pasta) {
    echo "4. Arquivos .ERR reais em {$pasta}\n";
    $arquivos = glob(rtrim($pasta, '/\\') . '/*.ERR') ?: [];
    verificar(count($arquivos) > 0, 'há arquivos .ERR na pasta');
    foreach ($arquivos as $arquivo) {
        $errosReais = (new LeitorArquivoErro())->lerArquivo($arquivo);
        verificar(count($errosReais) > 0, basename($arquivo) . ': ao menos um erro');
        foreach ($errosReais as $erro) {
            verificar($erro->catalogado, basename($arquivo) . ": código {$erro->codigo} catalogado");
            verificar($erro->indiceRps !== null, basename($arquivo) . ": código {$erro->codigo} associado a um RPS");
            echo "  " . basename($arquivo) . " linha {$erro->linha} (reg {$erro->registroLinha}, RPS #{$erro->indiceRps}, {$erro->situacaoRps}): {$erro}\n";
        }
    }
}

echo "\n" . ($total - $falhas) . "/{$total} verificações passaram.\n";
exit($falhas > 0 ? 1 : 0);
