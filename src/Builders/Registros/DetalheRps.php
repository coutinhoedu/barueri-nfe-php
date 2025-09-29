<?php

namespace BarueriNfe\Builders\Registros;

use BarueriNfe\DTO\NotaFiscal;
use BarueriNfe\Enums\SituacaoRps;
use BarueriNfe\Utils\Formatter;

class DetalheRps extends AbstratoRegistro
{
    private NotaFiscal $nota;
    private SituacaoRps $situacao;

    public function __construct(NotaFiscal $nota, SituacaoRps $situacao)
    {
        $this->nota = $nota;
        $this->situacao = $situacao;
    }

    public function toString(): string
    {
        // Registro de emissão
        if ($this->situacao === SituacaoRps::ENVIADO) {
            return $this->buildEmissao();
        }
        
        // Futuramente, implementar o registro de cancelamento
        // if ($this->situacao === SituacaoRps::CANCELADO) {
        //     return $this->buildCancelamento();
        // }

        return '';
    }

    private function buildEmissao(): string
    {
        $line = '2'; // Tipo do Registro
        $line .= Formatter::texto('RPS', 5);
        $line .= Formatter::texto(null, 4); // Série do RPS
        $line .= Formatter::texto(null, 5); // Série da NF-e
        $line .= Formatter::numero($this->nota->numeroRps, 10);
        $line .= $this->nota->dataEmissao->format('Ymd');
        $line .= $this->nota->dataEmissao->format('His');
        $line .= $this->situacao->value; // 'E' para Enviado

        // Campos de cancelamento (vazios para emissão)
        $line .= Formatter::texto('', 202); // Posição 41 a 242

        // Dados do Serviço
        $line .= Formatter::texto($this->nota->servico->codigoServico, 9);
        $line .= Formatter::texto('1', 1); // Local da Prestação (1 = no município)
        $line .= Formatter::texto('2', 1); // Serviço não prestado em vias públicas
        $line .= Formatter::texto('', 204); // Endereço da prestação (pos 254-457)
        $line .= Formatter::numero(1, 6); // Quantidade
        $line .= Formatter::numero($this->nota->servico->valorServico, 15, 2);
        
        // ... continuar preenchendo TODOS os campos do registro tipo 2
        // ... com base no manual, até a última posição (1000).
        // A seguir, um exemplo simplificado:
        
        $line .= Formatter::numero($this->nota->servico->valorAliquota, 7, 4);
        $line .= Formatter::texto('2', 1); // Tomador brasileiro
        $line .= Formatter::texto('', 3); // Cód. País (vazio para brasileiro)
        // ... etc
        
        // Preenchimento final até o fim da linha
        $currentLength = strlen($line);
        $line .= Formatter::texto('', 1000 - $currentLength);

        $line .= "\r\n";
        return $line;
    }
}