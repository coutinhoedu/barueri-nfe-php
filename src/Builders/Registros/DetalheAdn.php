<?php

namespace BarueriNfe\Builders\Registros;

use BarueriNfe\DTO\Adn;
use BarueriNfe\Utils\Formatter;

class DetalheAdn
{
    private Adn $adn;

    public function __construct(Adn $adn)
    {
        $this->adn = $adn;
    }

    public function build(): string
    {
        $line = '4'; // Tipo

        $line .= Formatter::numero($this->adn->enquadramentoSimples, 1);
        $line .= Formatter::numero($this->adn->regimeApuracaoSimples, 1);

        // [cite: 701] Código do País (3 dígitos). Padrão 076 (Brasil) se nulo.
        $pais = $this->adn->codigoPaisTomador ?? 76;
        $line .= Formatter::numero($pais, 3); 

        // Códigos IBGE Cidade Serviço e Tomador (Exemplos fixos aqui, devem vir do DTO na real)
        $line .= Formatter::numero(3505708, 7); 
        $line .= Formatter::numero(3550308, 7); 

        // [cite: 468] NIF (Identificação Fiscal Exterior) ou Brancos
        $line .= Formatter::texto($this->adn->nifTomador ?? '', 40);

        // Código NBS
        $line .= Formatter::numero($this->adn->codigoNBS, 9);
        
        // --- Endereço Estrangeiro (Pos 70-140)  ---
        if ($pais != 76 && $this->adn->codEnderecoPostalExterior) {
             $line .= Formatter::texto($this->adn->codEnderecoPostalExterior, 11);
             $line .= Formatter::texto($this->adn->estadoProvinciaExterior, 60);
        } else {
             $line .= Formatter::texto('', 71); // Espaços em branco
        }

        // Vínculo (Pos 141)  e Reservado (142-171)
        $line .= Formatter::numero(0, 1); // 0 = Sem vínculo
        $line .= Formatter::texto('', 30); // Reservado

        // Endereço Serviço no Exterior (172-242) [cite: 713]
        // (Simplificado: assumindo vazio, preencher se serviço for lá fora)
        $line .= Formatter::texto('', 71); 

        // --- DADOS DE EVENTO (Pos 243-513)  ---
        // Obrigatório se serviço começar com "12"
        if ($this->adn->nomeEvento) {
            $line .= Formatter::texto($this->adn->nomeEvento, 255);
            $line .= Formatter::numero($this->adn->dataInicioEvento, 8); // AAAAMMDD
            $line .= Formatter::numero($this->adn->dataFimEvento, 8);   // AAAAMMDD
        } else {
            $line .= Formatter::texto('', 255);
            $line .= Formatter::numero(0, 8);
            $line .= Formatter::numero(0, 8);
        }
        
        // Justificativa Substituição (514) [cite: 628]
        $line .= '0'; 

        // Indicador Op. Fornecimento (515-520)
        $line .= Formatter::numero(0, 6);

        // --- NOVOS CAMPOS IBS/CBS (521-531) ---
        $line .= Formatter::numero($this->adn->classificacaoTributariaIbsCbs, 6);
        $line .= Formatter::numero($this->adn->situacaoTributariaIbsCbs, 3);
        $line .= Formatter::numero($this->adn->usoConsumoPessoal, 1);
        $line .= Formatter::numero($this->adn->indicadorDestinatario, 1); // [cite: 376]

        $line .= "\r\n"; // Pos 532

        return $line;
    }
}