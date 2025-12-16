<?php

namespace Barueri\Builders\Registros;

use Barueri\DTO\Adn;
use Barueri\Utils\Formatter;

class DetalheComplementarAdn
{
    private Adn $adn;

    public function __construct(Adn $adn)
    {
        $this->adn = $adn;
    }

    public function build(): string
    {
        // 1. Tipo (Pos 1) 
        $line = '5';

        // 2. Crédito Presumido (Pos 2-3) 
        $credito = $this->adn->creditoPresumido ?? 0;
        $line .= Formatter::numero($credito, 2);

        // --- Campos Opcionais (Preenchimento Padrão para "Não Ocorrência") ---
        
        // Compras Gov (Pos 4-5) [cite: 199]
        $line .= '00'; 
        
        // Chave NFS-e Ref (Pos 6-55) [cite: 199]
        $line .= Formatter::numero(0, 50); 

        // Locação / NCM (Pos 56-63) [cite: 206]
        $line .= Formatter::numero(0, 8);
        
        // Descrição Bem (Pos 64-213) [cite: 206]
        $line .= Formatter::texto('', 150);

        // Qtd Bem (Pos 214-216) [cite: 206]
        $line .= Formatter::numero(0, 3);

        // Doação (Pos 217) [cite: 215]
        $line .= '0';

        // Destinatário Estrangeiro? (Pos 218) [cite: 215]
        // Se 2=Não, os campos seguintes de endereço são do Brasil ou vazios
        $line .= '2'; 

        // CPF/CNPJ Destinatário (Pos 219-232) [cite: 215]
        $line .= Formatter::numero(0, 14);

        // Razão Social Dest (Pos 233-292) [cite: 215]
        $line .= Formatter::texto('', 60);

        // Endereço Destinatário (Pos 293-498) - Vários campos [cite: 223, 228]
        // Somando tamanhos: Log(75)+Num(9)+Comp(30)+Bairro(40)+Cid(40)+CodCid(7)+UF(2)+Pais(3)
        // Total = 206 caracteres de endereço padrão vazio
        $line .= Formatter::texto('', 194); // Campos texto
        $line .= Formatter::numero(0, 7);   // Cód Cidade
        $line .= Formatter::texto('', 5);   // UF + Pais

        // CEP Destinatário (Pos 499-506) [cite: 235]
        $line .= Formatter::numero(0, 8);

        // Email Dest (Pos 507-586) [cite: 235]
        $line .= Formatter::texto('', 80);

        // NIF Dest (Pos 587-626) [cite: 235]
        $line .= Formatter::texto('', 40);

        // Endereço Postal Ext (Pos 627-637) [cite: 235]
        $line .= Formatter::texto('', 11);

        // Estado/Provincia Ext (Pos 638-697) 
        $line .= Formatter::texto('', 60);

        // Fim de Linha (Pos 698) 
        $line .= "\r\n";

        return $line;
    }
}