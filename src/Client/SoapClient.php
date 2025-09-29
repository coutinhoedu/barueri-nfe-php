<?php

namespace BarueriNfe\Client;

use BarueriNfe\Enums\Ambiente;
use BarueriNfe\Interfaces\ClientInterface;
use SoapFault;

class SoapClient implements ClientInterface
{
    private const URL_PRODUCAO = 'https://www.barueri.sp.gov.br/nfeservice/wsrps.asmx?wsdl';
    private const URL_TESTE = 'https://testeeiss.barueri.sp.gov.br/nfeservice/wsrps.asmx?wsdl';

    private string $wsdl;
    private array $soapOptions = [];

    /**
     * @param string $ambiente 'teste' ou 'producao'.
     * @param string $caminhoCertificadoPfx Caminho para o arquivo do certificado digital (.pfx ou .p12).
     * @param string $senhaCertificado Senha do arquivo de certificado.
     */
    public function __construct(string $ambiente, string $caminhoCertificadoPfx, string $senhaCertificado)
    {
        $this->wsdl = ($ambiente === Ambiente::PRODUCAO) ? self::URL_PRODUCAO : self::URL_TESTE;

        if (!file_exists($caminhoCertificadoPfx)) {
            throw new \Exception("Arquivo do certificado digital não encontrado em: {$caminhoCertificadoPfx}");
        }

        // Converte o certificado .pfx para .pem, pois é o formato esperado pelo SoapClient
        $pfxContent = file_get_contents($caminhoCertificadoPfx);
        $certStore = [];
        if (!openssl_pkcs12_read($pfxContent, $certStore, $senhaCertificado)) {
            throw new \Exception('Não foi possível ler o certificado PFX. Verifique a senha.');
        }

        // Cria um arquivo .pem temporário para a conexão
        $pemPath = tempnam(sys_get_temp_dir(), 'nfe_cert_');
        file_put_contents($pemPath, $certStore['pkey'] . $certStore['cert']);
        
        // Opções para o cliente SOAP, incluindo o certificado digital
        $this->soapOptions = [
            'stream_context' => stream_context_create([
                'ssl' => [
                    'local_cert' => $pemPath,
                    'passphrase' => $senhaCertificado,
                ]
            ]),
            'trace' => true, // Habilita o rastreamento para debug
            'exceptions' => true, // Lança exceções em caso de erro
            'cache_wsdl' => WSDL_CACHE_NONE,
        ];
    }
    
    /**
     * {@inheritdoc}
     */
    public function enviarLote(string $conteudoArquivo): string
    {
        // O manual "XML RPS Versao 01.pdf" (mencionado no guia) deve detalhar
        // a estrutura exata do XML. A estrutura abaixo é uma suposição comum
        // para este tipo de serviço. O arquivo é geralmente enviado como uma string
        // em base64.
        $params = [
            'Arquivo' => base64_encode($conteudoArquivo),
            // Outros parâmetros podem ser necessários, como Inscrição Municipal, etc.
            // Verifique o manual específico do XML.
        ];

        try {
            $client = new \SoapClient($this->wsdl, $this->soapOptions);

            // Chama o método 'NFeLoteEnviarArquivo' do Web Service
            $response = $client->NFeLoteEnviarArquivo($params);

            // Valida a resposta
            if (!isset($response->NFeLoteEnviarArquivoResult->Protocolo)) {
                throw new \Exception('A resposta do Web Service não contém o número do protocolo.');
            }
            
            // Retorna o protocolo em caso de sucesso
            return (string) $response->NFeLoteEnviarArquivoResult->Protocolo;

        } catch (SoapFault $e) {
            // Em caso de erro, lança uma exceção mais detalhada para facilitar o debug
            $requestHeaders = $client->__getLastRequestHeaders() ?? 'N/A';
            $requestBody = $client->__getLastRequest() ?? 'N/A';
            $responseHeaders = $client->__getLastResponseHeaders() ?? 'N/A';
            $responseBody = $client->__getLastResponse() ?? 'N/A';
            
            $errorMessage = "Erro na chamada SOAP: " . $e->getMessage() . "\n\n"
                . "--- Request Headers ---\n" . $requestHeaders . "\n"
                . "--- Request Body ---\n" . $requestBody . "\n"
                . "--- Response Headers ---\n" . $responseHeaders . "\n"
                . "--- Response Body ---\n" . $responseBody;

            throw new \Exception($errorMessage, $e->getCode(), $e);
        }
    }
}