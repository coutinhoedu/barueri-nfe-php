<?php

namespace BarueriNfe\Builders\Registros;

/**
 * Classe base para todos os tipos de registro do arquivo de lote.
 * Força a implementação do método toString(), que é responsável por
 * converter os dados do objeto em uma linha formatada para o arquivo .txt.
 */
abstract class AbstratoRegistro
{
    /**
     * Converte o objeto de registro em sua representação de string formatada
     * para o arquivo de lote, incluindo a quebra de linha no final.
     *
     * @return string
     */
    abstract public function toString(): string;
}