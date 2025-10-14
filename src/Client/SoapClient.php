<?php

namespace BarueriNfe\Client;

use BarueriNfe\Enums\Ambiente;
use BarueriNfe\Interfaces\ClientInterface;
use SoapFault;
use DOMDocument;

class SoapClient implements ClientInterface
{
    private const URL_PRODUCAO = 'https://www.barueri.sp.gov.br/nfeservice/wsrps.asmx?wsdl';
    private const URL_TESTE = 'https://testeeiss.barueri.sp.gov.br/nfeservice/wsrps.asmx?wsdl';
    private const XML_NAMESPACE = 'http://www.barueri.sp.gov.br/nfe';
    private const VERSAO_SCHEMA = 1;

    private string $wsdl;
    private array $soapOptions = [];
    private string $inscricaoMunicipal;
    private string $cnpjPrestador;

    public function __construct(
        string $ambiente,
        string $caminhoCertificadoPfx,
        string $senhaCertificado,
        string $inscricaoMunicipal,
        string $cnpjPrestador
    ) {
        $this->wsdl = ($ambiente === Ambiente::PRODUCAO) ? self::URL_PRODUCAO : self::URL_TESTE;
        $this->inscricaoMunicipal = $inscricaoMunicipal;
        $this->cnpjPrestador = preg_replace('/[^0-9]/', '', $cnpjPrestador);

        if (!file_exists($caminhoCertificadoPfx)) {
            throw new \Exception("Arquivo do certificado digital não encontrado em: {$caminhoCertificadoPfx}");
        }
        $pfxContent = file_get_contents($caminhoCertificadoPfx);
        $certStore = [];
        if (!openssl_pkcs12_read($pfxContent, $certStore, $senhaCertificado)) {
            throw new \Exception('Não foi possível ler o certificado PFX. Verifique a senha.');
        }
        $pemPath = tempnam(sys_get_temp_dir(), 'nfe_cert_');
        file_put_contents($pemPath, $certStore['pkey'] . $certStore['cert']);
        $this->soapOptions = [
            'stream_context' => stream_context_create([
                'ssl' => [ 'local_cert' => $pemPath, 'passphrase' => $senhaCertificado ]
            ]),
            'trace' => true, 'exceptions' => true, 'cache_wsdl' => WSDL_CACHE_NONE
        ];
    }

    private function buildMensagemXML(string $rootNodeName, array $params): string
    {
        $xmlDoc = new DOMDocument('1.0', 'UTF-8');
        $xmlDoc->preserveWhiteSpace = false;
        $xmlDoc->formatOutput = true; // Melhora a legibilidade para depuração

        $root = $xmlDoc->createElementNS(self::XML_NAMESPACE, $rootNodeName);
        $xmlDoc->appendChild($root);
        
        foreach ($params as $key => $value) {
            $root->appendChild($xmlDoc->createElement($key, $value));
        }

        // Retorna o XML do nó raiz e seus filhos, sem a declaração <?xml ...
        return $xmlDoc->saveXML($root);
    }

    private function callSoapMethod(string $method, array $internalParams): object
    {
        $mensagemXml = $this->buildMensagemXML($method, $internalParams);
        
        $params = [
            'VersaoSchema' => self::VERSAO_SCHEMA,
            'MensagemXML'  => $mensagemXml
        ];

        try {
            $client = new \SoapClient($this->wsdl, $this->soapOptions);
            $response = $client->$method($params);
            $result = $response->{$method . 'Result'};
            $this->validarResposta($result);
            return $result;
        } catch (SoapFault $e) {
            $requestBody = $client->__getLastRequest() ?? 'N/A';
            $responseBody = $client->__getLastResponse() ?? 'N/A';
            $errorMsg = "Erro na chamada SOAP ao método {$method}: " . $e->getMessage() . "\n\n" .
                        "--- Request Body ---\n" . $requestBody . "\n\n" .
                        "--- Response Body ---\n" . $responseBody;
            throw new \Exception($errorMsg, $e->getCode(), $e);
        }
    }

    public function enviarLote(string $conteudoArquivo): string
    {
        $internalParams = [
            'InscricaoMunicipal' => $this->inscricaoMunicipal,
            'CPFCNPJContrib'     => $this->cnpjPrestador,
            'NomeArquivoRPS'   => $this->cnpjPrestador . time() . '-RPS.txt',
            'ApenasValidaArq'  => 'false',
            'ArquivoRPSBase64' => base64_encode($conteudoArquivo)
        ];
        
        $result = $this->callSoapMethod('NFeLoteEnviarArquivo', $internalParams);
        return (string) $result->ProtocoloRemessa;
    }

    public function consultarStatusLote(string $protocolo): object
    {
        $internalParams = [
            'InscricaoMunicipal' => $this->inscricaoMunicipal,
            'CPFCNPJContrib'     => $this->cnpjPrestador,
            'ProtocoloRemessa'   => $protocolo,
        ];
        $result = $this->callSoapMethod('NFeLoteStatusArquivo', $internalParams);
        return $result->ListaNfeArquivosRPS;
    }

    public function baixarArquivoRetorno(string $nomeArquivoRetorno): string
    {
        $internalParams = [
            'InscricaoMunicipal' => $this->inscricaoMunicipal,
            'CPFCNPJContrib'     => $this->cnpjPrestador,
            'NomeArqRetorno'     => $nomeArquivoRetorno,
        ];
        $result = $this->callSoapMethod('NFeLoteBaixarArquivo', $internalParams);
        
        if (!isset($result->ArquivoRPSBase64)) {
            throw new \Exception('A resposta do Web Service para baixar o arquivo não continha o conteúdo esperado.');
        }
        return $result->ArquivoRPSBase64;
    }
    public function listarArquivos(\DateTimeInterface $data, ?string $status = null): array
    {
        $internalParams = [
            'InscricaoMunicipal' => $this->inscricaoMunicipal,
            'CPFCNPJContrib'     => $this->cnpjPrestador,
            'DataEnvioArq' => $data->format('Y-m-d'),
            'SituacaoArq'  => $status ?? 'TODAS'
        ];

        $result = $this->callSoapMethod('NFeLoteListarArquivos', $internalParams);
        
        if (isset($result->ListaNfeArquivosRPS)) {
            // Garante que o retorno seja sempre um array, mesmo com um único resultado
            return is_object($result->ListaNfeArquivosRPS) ? [$result->ListaNfeArquivosRPS] : $result->ListaNfeArquivosRPS;
        }
        return [];
    }

    private function validarResposta(object $result)
    {
        if (isset($result->ListaMensagemRetorno, $result->ListaMensagemRetorno->Codigo)) {
            $retorno = $result->ListaMensagemRetorno;
            if ($retorno->Codigo !== 'OK200') {
                $errorMsg = "Erro retornado pelo Web Service: [Código: {$retorno->Codigo}] {$retorno->Mensagem} | Correção: {$retorno->Correcao}";
                throw new \Exception($errorMsg);
            }
        }
    }
}