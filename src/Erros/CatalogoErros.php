<?php

namespace BarueriNfe\Erros;

use BarueriNfe\DTO\ErroRps;

/**
 * Relação de erros do arquivo texto RPS - V5.6 (Prefeitura de Barueri, 06/11/2026).
 * Fonte: https://www.barueri.sp.gov.br/nfe/Manuais/RPS_ListaErros.pdf
 *
 * Mensagens e soluções transcritas do manual; erros de digitação do original foram mantidos.
 */
final class CatalogoErros
{
    public const VERSAO = '5.6';

    public const REGISTRO_ESTRUTURA = 'estrutura';

    /**
     * código => [registro, campo, mensagem, solução]
     */
    private const ERROS = [
        // --- Cabeçalho - Registro Tipo 1 ---
        '100' => ['1', 'Tipo do Registro', 'Tipo de Registro Inválido', 'Informar Tipo Especificado: 1'],
        '101' => ['1', 'Inscrição do Contribuinte', 'Inscrição do Prestador de Serviços não encontrada na base de dados da PMB', 'Informar Número Correto do Prestador de Serviços'],
        '102' => ['1', 'Identificação da Remessa do Contribuinte', 'Identificação da Remessa do Contribuinte inválida ou já informada em outro arquivo de remessa', 'Informar Número válido e único/exclusivo. Um número já enviado jamais poderá ser enviado novamente'],
        '103' => ['1', 'Versão do Lay-Out', 'Versão do Layout inválida', 'Versão atual "PMB004"'],

        // --- Detalhe - Registro Tipo 2 ---
        '200' => ['2', 'Tipo do Registro', 'Tipo de Registro Inválido', 'Informar Tipo Especificado: 2'],
        '201' => ['2', 'Tipo do RPS', 'Tipo de RPS Inválido', 'Informar Tipo Especificado: RPS / RPS-C'],
        '202' => ['2', 'Série do RPS', 'Número de Série do RPS Inválida', 'Informar o Número de Série do RPS Válida'],
        '203' => ['2', 'Série da NF-e', 'Número de Série da Nf-e Inválida', 'Informar o Número de Série da NF-e Válida'],
        '204' => ['2', 'Número do RPS', 'Número de RPS não Informado ou inválido. Numeração máxima permitida 0009999999', 'Informar o Número do RPS'],
        '205' => ['2', 'Número do RPS', 'Número de RPS já enviado', 'Informar um Número de RPS Válido'],
        '206' => ['2', 'Número do RPS', 'Numero do RPS enviado em Duplicidade no Arquivo', 'Informar o RPS apenas uma vez no arquivo, caso envie vários arquivos simultâneos enviar o RPS uma vez em apenas 1 dos arquivos.'],
        '207' => ['2', 'Número do RPS', 'NF-e não consta na base de dados da PMB, não pode ser cancelada/substituida', 'Informar NF-e Válida.'],
        '208' => ['2', 'Data do RPS', 'Data Inválida', 'A data informada deverá estar no formato AAAAMMDD, ou seja, 4 dígitos para ano seguido de 2 dígitos para o mês seguido de 2 dígitos para o dia.'],
        '209' => ['2', 'Data do RPS', 'Data de Emissão não poderá ser inferior a 09/09/2008', 'Informar uma Data Válida'],
        '210' => ['2', 'Data do RPS', 'Data de Emissão do RPS não pode ser superior a Data de Hoje', 'Informar uma Data Válida'],
        '211' => ['2', 'Hora do RPS', 'Hora de Emissão do RPS Inválida', 'A hora informada deverá estar no formato HHMMSS, ou seja, 2 dígitos para hora em seguida 2 dígitos para os minutos e 2 dígitos para os segundos.'],
        '212' => ['2', 'Situação do RPS', 'Situação do RPS Inválida', 'Informar a Situação Especificada: E para RPS Enviado / C para RPS Cancelado / R para Reenvio, correção de informação após rejeite pelo ADN'],
        '213' => ['2', 'Código Motivo Cancelamento', 'Código do Motivo de Cancelamento Inválido', 'Informar o Código Especificado: 01 para Extravio / 02 para Dados Incorretos / 03 para Substituição'],
        '214' => ['2', 'Descrição do Cancelamento', 'Campo Descrição do Cancelamento não informado', 'Informar a Descrição do Cancelamento'],
        '215' => ['2', 'Cancelamento RPS', 'NFe não pode ser cancelada, guia em aberto para nota fiscal correspondente', 'Cancelar a guia correspondente a nota fiscal'],
        '216' => ['2', 'Atividade do Serviço', 'Código de Atividade não encontrada na base da PMB', 'Informar Código de Atividade Válido'],
        '217' => ['2', 'Local da Prestação do Serviço', 'Local da Prestação do Serviço Inválido', 'Informar o Local Especificado: 1 para serviço prestado no Município / 2 para serviço prestado fora do Município'],
        '218' => ['2', 'Serviço Prestado em Vias Públicas', 'Serviço Prestado em Vias Públicas Inválido', 'Informe 1 para serviço prestado em vias públicas / 2 para serviço não prestado em vias públicas.'],
        '219' => ['2', 'Endereço Logradouro do local do Serviço Prestado', 'Campo Endereco do Serviço Prestado é obrigatório', 'Informar Endereço'],
        '220' => ['2', 'Numero Logradouro do local do Serviço Prestado', 'Campo Número do Logradouro do Serviço Prestado é obrigatório', 'Informar Número'],
        '221' => ['2', 'Bairro Logradouro do local do Serviço Prestado', 'Campo Bairro do Serviço Prestado é obrigatório', 'Informar Bairro'],
        '222' => ['2', 'Cidade Logradouro do local do Serviço Prestado', 'Campo Cidade do Serviço Prestado é obrigatório', 'Informar Cidade'],
        '223' => ['2', 'UF Logradouro do local do Serviço Prestado', 'Campo UF do Serviço Prestado é obrigatório', 'Informar UF'],
        '224' => ['2', 'UF Logradouro do local do Serviço Prestado', 'Campo UF do Serviço Prestado invalido', 'Informar UF Válido'],
        '225' => ['2', 'CEP Logradouro do local do Serviço Prestado', 'Campo CEP do Serviço Prestado invalido', 'Informar CEP'],
        '226' => ['2', 'Quantidade de Serviço', 'Quantidade de Serviço não deverá ser inferior a zero e/ou Quantidade de Serviço deverá ser numérico', 'Informar um Valor Válido.'],
        '227' => ['2', 'Valor do Serviço', 'Valor do Serviço não pode ser menor que zero e/ou Valor do Serviço deverá ser numérico', 'Informar um Valor Válido.'],
        '228' => ['2', 'Alíquota Fora Município', 'O valor da alíquota ISSQN devido a outro município não pode ser menor que 2 e/ou maior que 5', 'Informar um Valor Válido.'],
        '229' => ['2', 'Reservado', 'Reservado', '-'],
        '230' => ['2', 'Valor Total das Retenções', 'Valor Total das Retenções não deverá ser inferior a zero e/ou Valor Total das Retenções deverá ser numérico', 'Informar um Valor Válido.'],
        '231' => ['2', 'Valor Total das Retenções', 'Valor Total das Retenções não poderá ser superior ao Valor Total do serviço prestado', 'Informar um Valor Válido.'],
        '232' => ['2', 'Valor Total das Retenções', 'Valor Total dos Retenções não confere com os valores deduçoes informadas para este RPS', 'Informar Somatória dos Valores de Retenções informadas no registro 3 referente a este RPS'],
        '233' => ['2', 'Tomador Estrangeiro', 'Identificador de tomodor estrangeiro inválido', 'Informe 1 Para Tomador Estrangeiro 2 para Tomador Brasileiro'],
        '234' => ['2', 'Pais de Nacionalidade do Tomador Estrangeiro', 'Código do Pais de Nacionalidade do Tomador Estrangeiro inválido', 'Informe um código de pais válido'],
        '235' => ['2', 'Serviço Prestado é exportação', 'Identificador se Serviço Prestado é exportação inválido', 'Informe 1 Para Serviço exportado 2 para Serviço não exportado.'],
        '236' => ['2', 'Indicador do CPF/CNPJ do Tomador', 'Indicador CPF/CNPJ Inválido', 'Informar Indicador do CPF/CNPJ Especificado: 1 para CPF / 2 para CNPJ'],
        '237' => ['2', 'CPF/CNPJ do Tomador', 'CPNJ do Tomador Inválido', 'Informar o CPNJ do Tomador Válido'],
        '238' => ['2', 'Razão Social / Nome do Tomador', 'Campo Nome ou Razão Social do Tomador de Serviços é Obrigatório', 'Informar Razão Social'],
        '239' => ['2', 'Endereço Logradouro Tomador', 'Campo Endereço do Tomador de Serviços é Obrigatório', 'Informar Endereço'],
        '240' => ['2', 'Numero Logradouro Tomador', 'Campo Número do Logradouro do Tomador de Serviços', 'Informar Número'],
        '241' => ['2', 'Bairro Logradouro Tomador', 'Campo Bairro do Tomador de Serviços é Obrigatório', 'Informar Bairro'],
        '242' => ['2', 'Cidade Logradouro Tomador', 'Campo Cidade do Tomador de Serviços é Obrigatório', 'Informar Cidade'],
        '243' => ['2', 'UF Logradouro Tomador', 'Campo UF do Tomador de Serviços é Obrigatório', 'Informar UF Tomador'],
        '244' => ['2', 'UF Logradouro Tomador', 'Campo UF do Tomador de Serviços Inválido', 'Informar UF Tomador Válida'],
        '245' => ['2', 'CEP Logradouro Tomador', 'Campo CEP do Tomador de Serviços Inválido', 'Informar CEP'],
        '246' => ['2', 'e-mail Tomador', 'Email do Tomador de Serviços Inválido', 'Informar e-mail Válido'],
        '247' => ['2', 'Fatura', 'Campo Fatura deverá ser numérico', 'Informar um conteudo válido.'],
        '248' => ['2', 'Valor Fatura', 'Valor da Fatura não deverá ser inferior a zero e/ou Valor da Fatura deverá ser numérico', 'Informar um Valor Válido.'],
        '249' => ['2', 'Forma de Pagamento', 'Campo Forma de Pagamento não informado', 'Informar Forma de Pagamento'],
        '250' => ['2', 'Discriminação do Serviço', 'Campo Discriminação de Serviço não informado e/ou fora dos padrões estabelecidos no layout', 'Informar a Discriminação do Serviço'],
        '251' => ['2', 'Valor Total do Serviço', 'Valor Total do Serviço superior ao permitido (campo valor do serviço multiplicado pelo campo quantidade)', 'Informar valores validos'],
        '252' => ['2', 'Data de emissão da NF-e a ser Cancelada/substituida', 'Data Inválida', 'A data informada deverá estar no formato AAAAMMDD, ou seja, 4 dígitos para ano seguido de 2 dígitos para o mês seguido de 2 dígitos para o dia.'],
        '253' => ['2', 'Data de emissão da NF-e a ser Cancelada/substituida', 'NFe não pode ser cancelada, data de emissão superior a 90 dias', 'Informar NF-e valida para cancelamento/substituição'],
        '254' => ['2', 'Numero da NF-e a ser Cancelada/substituida', 'Nota Fiscal Já Cancelada', 'Informar NF-e valida para cancelamento/substituição'],
        '255' => ['2', 'Valor Nota Fiscal', 'Nota Fiscal com valores zerados', "O valor da nota fiscal é calculado: (quantidade do serviço x preço unitário) + valor 'VN' informado no registro 3. Esse resultado pode ser zero desde que o valor do serviço ou VN seja diferente de zero."],
        '256' => ['2', 'Condição do Contribuinte', 'Contribuinte com condição diferente de ativo', 'Artigo 3º. Os contribuintes com restrições cadastrais estão impedidos de utilizar os sistemas ora instituídos. Contribuinte com situação diferente de ativo não poderá converter RPS emitidos após a data da alteração da situação. Dúvidas entrar em contato com o Depto. Técnico de Tributos Mobiliários no Tel. 4199-8050.'],
        '257' => ['2', 'Numero da NF-e a ser Cancelada/substituida', 'Nota Fiscal enviada em Duplicidade no Arquivo', 'Informar a Nota Fiscal apenas uma vez no arquivo, caso envie vários arquivos simultâneos enviar a Nota uma vez em apenas 1 dos arquivos.'],
        '258' => ['2', 'Numero da NF-e a ser Cancelada/substituida', 'NFe não pode ser cancelada ou substituida competência já encerrada', 'Para prosseguir é necessário retificar o movimento através do menu "Retificar Serviços Prestados"'],
        '259' => ['2', 'Data do RPS', 'Data de Emissão do RPS refere-se a competência já encerrada', 'Para prosseguir é necessário retificar o movimento através do menu "Retificar Serviços Prestados"'],
        '260' => ['2', 'Atividade do Serviço', 'Código de Atividade não permitido', 'Informar um Código de Atividade vinculado ao Perfil do Contribuinte ou um Código de Atividade tributada.'],
        '261' => ['2', 'Atividade do Serviço', 'Código de Atividade Bloqueado', 'Informar um Código de Atividade vinculado ao Perfil do Contribuinte (Atingido o limite permitido de notas para atividade não vinculadas ao cadastro do contribuinte).'],
        '262' => ['2', 'Situação do RPS', 'Situação do RPS "R" para correção de informação junto ao ADN, não permitida', 'Não há apontamento de rejeito pelo ADN para o RPS informado, logo não é possível reenvio de informação'],
        '263' => ['2', 'Endereço Logradouro do Tomador', 'Campo Endereco do Tomador é obrigatório', 'Informar Endereço'],
        '264' => ['2', 'Numero Logradouro do Tomador', 'Campo Número do Logradouro do Tomador é obrigatório', 'Informar Número'],
        '265' => ['2', 'Bairro Logradouro do Tomador', 'Campo Bairro do Tomador é obrigatório', 'Informar Bairro'],
        '266' => ['2', 'Cidade Logradouro do Tomador', 'Campo Cidade do Tomador é obrigatório', 'Informar Cidade'],
        '267' => ['2', 'Data RPS', 'Contribuinte não habilitado para emitir Nota Fiscal Eletrônica de Serviços no município OU, conforme estabelecido pela Resolução CGSN nº 191/2026, a partir de 1º de novembro de 2026, as microempresas (ME) e empresas de pequeno porte (EPP) optantes pelo Simples Nacional deverão emitir a NFS-e exclusivamente por meio do Emissor Nacional.', 'Caso seja optante pelo Simples Nacional, emitir a Nota Fiscal de Serviços Eletrônica (NFS-e) diretamente pelo Emissor Nacional, disponível no Portal Nacional da NFS-e.'],

        // --- Detalhe - Registro Tipo 3 ---
        '300' => ['3', 'Tipo do Registro', 'Tipo de Registro Inválido', 'Informar Tipo Especificado: 3'],
        '301' => ['3', 'Código de Outros Valores', 'Código de Outros Valores Inválido', 'Informar o Código Especificado: 01 - para IRRF / 02 - para PIS/PASEP / 03 - para COFINS / 04 - para CSLL / 05 - para Contribuição Previdenciária / VN - para Valor não Incluso na Base de Cálculo (exceto tributos federais). Esse campo somado ao valor total dos serviços resulta no Valor total da nota.'],
        '302' => ['3', 'Valor', "Caso seja retenção: Valor da Retenção não poderá ser menor/igual a zero. Caso seja 'VN': Valor deve ser diferente de zero", "Caso não tenha retenção não informar o registro ou informe um valor maior que zero. Se for 'VN' informar um valor diferente de zero ou simplesmente não informe esse registro"],
        '303' => ['3', 'Valor', "Soma do serviço prestado e valor 'VN' não poderá ser inferior a zero.", 'Informar um Valor Válido.'],
        '304' => ['3', 'Código de Outros Valores', 'Código de Outros Valores enviado em Duplicidade no mesmo RPS', 'Informar uma única vez cada código por registro RPS'],
        '305' => ['3', "Código de Outros Valores Tipo 'VN'", 'Conforme Lei Complementar 419 / 2017, ficam revogados, a partir de 30 de dezembro de 2017, todos os regimes especiais e soluções de consulta cujo resultado permitiu redução do preço do serviço ou da base de cálculo do Imposto Sobre Serviço de Qualquer Natureza.', 'Não informar este tipo de dedução para RPS cuja a data base de cálculo seja superior à 29/12/2017.'],

        // --- Detalhe - Registro Tipo 4 ---
        '800' => ['4', 'Tipo do Registro', 'Tipo de Registro Inválido', 'Informar Tipo Especificado: 4'],
        '801' => ['4', 'Enquadramento do Prestador do serviço no Optante Simples Nacional', 'Campo Optante Simples Nacional não informado e/ou fora dos padrões estabelecidos no layout', 'Informar Situação do Prestador de Serviço / contribuinte perante o Simples Nacional: 1 - Não Optante; 2 - Optante - Microempreendedor Individual (MEI); 3 - Optante - Microempresa ou Empresa de Pequeno Porte (ME/EPP)'],
        '802' => ['4', 'Regime de Apuração Tributária pelo Simples Nacional do Prestador de Serviço', 'Campo Regime de Apuração Tributária pelo Simples Nacional do Prestador de Serviço não informado e/ou fora dos padrões estabelecidos no layout', "Informar somente quando o campo 'Enquadramento do Prestador do Serviço no Simples Nacional' estiver preenchido com a opção '3': 1 – Regime de apuração dos tributos federais e municipal pelo Simples Nacional; 2 – Regime de apuração dos tributos federais pelo Simples Nacional e o ISSQN pela NFS-e conforme respectiva legislação municipal do tributo; 3 – Regime de apuração dos tributos federais e municipal pela NFS-e conforme respectivas legilações federal e municipal de cada tributo"],
        '803' => ['4', 'Código do País do local do Serviço Prestado', 'Campo Código do País do local do Serviço Prestado não informado e/ou fora dos padrões estabelecidos no layout', 'Informar código do pais do local do Serviço Prestado, conforme tabela de paises, informado somente quando o campo "Serviço prestado é exportação" no registro tipo "2". *Exceto para serviços prestados no Brasil.'],
        '804' => ['4', 'Código da Cidade do Local da Prestação do Serviço', 'Campo Código da Cidade do Local da Prestação do Serviço não informado e/ou fora dos padrões estabelecidos no layout', 'Informar o código do município do endereço do prestador do serviço conforme tabela do IBGE, somente para serviços prestados no Brasil. Tabela disponível em: https://www.ibge.gov.br/explica/codigos-dos-municipios.php'],
        '805' => ['4', 'Código Cidade do Tomador', 'Campo Código Cidade do Tomador não informado e/ou fora dos padrões estabelecidos no layout', 'Informar o código do município do Tomador conforme tabela do IBGE, somente para Tomador nacional. Tabela disponível em: https://www.ibge.gov.br/explica/codigos-dos-municipios.php'],
        '806' => ['4', 'NIF', 'Campo NIF não informado e/ou fora dos padrões estabelecidos no layout', 'Obrigatório somente quando tomador de serviço estrangeiro, identificado no Registro tipo "2". Número de identificação fiscal fornecido por órgão de administração tributária no exterior.'],
        '807' => ['4', 'Código NBS', 'Campo Código NBS não informado e/ou fora dos padrões estabelecidos no layout', 'Informar o Código NBS correspondente ao respectivo código de serviço prestado. Essa correspondência deve considerar os quatro primeiros dígitos do código de serviço (Item da LC 116/03 x NBS), conforme a Tabela do Anexo VIII - CorrelaçãoItemNBSIndOp. Tabela disponível em: https://www.gov.br/nfse/pt-br/biblioteca/documentacao-tecnica'],
        '808' => ['4', 'Código de Endereço Postal - Tomador Estrangeiro', 'Campo Código de Endereço Postal - Tomador Estrangeiro não informado e/ou fora dos padrões estabelecidos no layout', 'Obrigatório somente quando tomador de serviço estrangeiro, identificado no Registro tipo "2". Informar o código alfanumérico do Endereçamento Postal no exterior do tomador do serviço.'],
        '809' => ['4', 'Estado/Província/Região - Tomador Estrangeiro', 'Campo Estado/Província/Região - Tomador Estrangeiro não informado e/ou fora dos padrões estabelecidos no layout', 'Obrigatório somente quando tomador de serviço estrangeiro, identificado no Registro tipo "2". Informar o Estado/província/região no exerior do tomador do serviço.'],
        '810' => ['4', 'Vinculo entre as partes do negócio', 'Campo Vinculo entre as partes do negócio não informado e/ou fora dos padrões estabelecidos no layout', "Obrigatório somente quando tomador de serviço estrangeiro, identificado no Registro tipo \"2\" ou quando o local de prestação do serviço é no exterior (campo 'serviço prestado é exportação' no registro tipo '2'): 0 - Sem vínculo com o Tomador / Prestador; 1 - Controlada; 2 - Controladora; 3 - Coligada; 4 - Matriz; 5 - Filial ou sucursal; 6 - Outro vínculo"],
        '811' => ['4', 'Código de Endereço Postal - Serviço prestado no Exterior', 'Campo Código de Endereço Postal - Serviço prestado no Exterior não informado e/ou fora dos padrões estabelecidos no layout', "Obrigatório somente quando o local de prestação do serviço é no exterior (campo 'serviço prestado é exportação' no registro tipo '2'). Informar o Código de Endereçamento Postal alfanumérico do endereço quando o serviço é prestado no exterior"],
        '812' => ['4', 'Estado/Província/Região - Serviço prestado no Exterior', 'Campo Estado/Província/Região - Serviço prestado no Exterior não informado e/ou fora dos padrões estabelecidos no layout', "Obrigatório somente quando o local de prestação do serviço é no exterior (campo 'serviço prestado é exportação' no registro tipo '2'). Inrormar Estado/província/região no exerior do local de prestação do serviço"],
        '813' => ['4', 'Nome do Evento', 'Campo Nome do Evento não informado e/ou fora dos padrões estabelecidos no layout', 'Obrigatório somente para atividades com código de serviço iniciados em 12 (Serviços relativos à atividades de eventos, diversões, lazer, entretenimento e congeneres). Informar Nome do evento Artístico, Cultural, Esportivo, entre outros.'],
        '814' => ['4', 'Data de início da atividade de evento', 'Campo Data de início da atividade de evento não informado e/ou fora dos padrões estabelecidos no layout', 'Obrigatório somente para atividades com código de serviço iniciados em 12 (Serviços relativos à atividades de eventos, diversões, lazer, entretenimento e congeneres). Informar Data válida de início da atividade de evento. Ano, Mês e Dia (AAAAMMDD).'],
        '815' => ['4', 'Data de fim da atividade de evento', 'Campo Data de fim da atividade de evento não informado e/ou fora dos padrões estabelecidos no layout', 'Obrigatório somente para atividades com código de serviço iniciados em 12 (Serviços relativos à atividades de eventos, diversões, lazer, entretenimento e congeneres). Informar Data válida de fim da atividade de evento. Ano, Mês e Dia (AAAAMMDD)'],
        '816' => ['4', 'Código de justificativa de cancelamento substituição', 'Campo Código de justificativa de cancelamento substituição: não informado e/ou fora dos padrões estabelecidos no layout', 'Obrigatório somente para os casos de RPS com Código de Motivo de Cancelamento "03 - Substitução" no registro Tipo "2". Informar Código de justificativa de cancelamento substituição: 1 - Desenquadramento de NFS-e do Simples Nacional; 2 - Enquadramento de NFS-e no Simples Nacional; 3 - Inclusão Retroativa de Imunidade/Isenção para NFS-e; 4 - Exclusão Retroativa de Imunidade/Isenção para NFS-e; 5 - Rejeição de NFS-e pelo tomador ou pelo intermediário se responsável pelo recolhimento do tributo; 9 - Outros'],
        '817' => ['4', 'Código Indicador da operação de fornecimento', 'Campo Código Indicador da operação de fornecimento não informado e/ou fora dos padrões estabelecidos no layout', 'Informar o código Indicador de Operação, que deve corresponder: aos 4 primeiros dígitos do código do serviço prestado, conforme relação do Anexo VIII (Item LC116 x indOp); ao código NBS informado, de acordo com o Anexo VIII - (NBS x indOp). Tabela disponível em: https://www.gov.br/nfse/pt-br/biblioteca/documentacao-tecnica/rtc'],
        '818' => ['4', 'Código de Classificação Tributária do IBS e da CBS', 'Campo Código de Classificação Tributária do IBS e da CBS não informado e/ou fora dos padrões estabelecidos no layout', 'Informar o código de classificação tributária, que deve corresponder: aos 4 primeiros dígitos do código do serviço prestado, conforme relação do Anexo VIII (Item LC116 x cClassTrib); ao código NBS informado, de acordo com o Anexo VIII - (NBS x cClassTrib); ao Código Indicador de Operação conforme relação do Anexo VIII (indOp x cClassTrib). Anexo VIII: https://www.gov.br/nfse/pt-br/biblioteca/documentacao-tecnica'],
        '819' => ['4', 'Código de Situação Tributária IBS CBS', 'Campo Código de Situação Tributária IBS CBS não informado e/ou fora dos padrões estabelecidos no layout', 'Informar Código de Situação Tributária do IBS e da CBS. Tabela disponível em: https://dfe-portal.svrs.rs.gov.br/DFE/TabelaClassificacaoTributaria. *O preenchimento do Código de Situação Tributária deve corresponder exatamente aos 3 primeiros dígitos do código informado no campo "Código de Classificação Tributária do IBS e da CBS".'],
        '820' => ['4', 'Operação de uso ou consumo pessoal', 'Campo Operação de uso ou consumo pessoal não informado e/ou fora dos padrões estabelecidos no layout', 'Indicar se a operação da nota fiscal de serviços é de uso ou consumo pessoal. (O Art. 57 LC 214/2025 estabelece situação onde um bem ou serviço adquirido é de caráter pessoal.) Opções: 0=Não | 1=Sim'],
        '821' => ['4', 'Indicador do Destinatário do Serviço', 'Campo Indicador do Destinatário do Serviço não informado e/ou fora dos padrões estabelecidos no layout', 'Informar uma das opções: 0 – Destinatário é o próprio tomador/adquirente identificado na NFS-e (tomador=adquirente=destinatário); 1 – Destinatário não é o próprio adquirente, podendo ser outra pessoa, física ou jurídica (ou equiparada), ou um estabelecimento diferente do indicado como tomador (tomador=adquirente≠destinatário)'],

        // --- Detalhe - Registro Tipo 5 ---
        '822' => ['5', 'Tipo do Registro', 'Tipo de Registro Inválido', 'Informar Tipo Especificado: 5'],
        '823' => ['5', 'Código e classificação do crédito presumido IBS e CBS', 'Campo Código e classificação do crédito presumido IBS e CBS. não informado e/ou fora dos padrões estabelecidos no layout', 'Obrigatório somente quando o código da classificação tributária informado no Registro 4 exigir a informação do código do crédito presumido. O código de crédito presumido deve corresponder à classificação tributária (filtro de visão aberta por cClassTrib): https://dfe-portal.svrs.rs.gov.br/DFE/ClassificacaoTributaria. Tabela com Códigos Crédito Presumido IBS/CBS: https://dfe-portal.svrs.rs.gov.br/DFE/TabelaCreditoPresumido'],
        '824' => ['5', 'Tipo de Ente Governamental para o caso de aquisição de serviços pela administração pública', 'Campo Tipo de Ente Governamental para o caso de aquisição de serviços pela administração pública não informado e/ou fora dos padrões estabelecidos no layout', 'Obrigatório somente para compras governamentais. Este campo deve ser preenchido quando o adquirente/tomador do serviço for um dos órgãos públicos: 1 = União; 2 = Estado; 3 = Distrito Federal; 4 = Município'],
        '825' => ['5', 'Tipo de Operação com entes Governamentais ou sobre bens imóveis', 'Campo Tipo de Operação com entes Governamentais ou sobre bens imóveis. não informado e/ou fora dos padrões estabelecidos no layout', "Obrigatório somente quando atividade com código de serviço iniciado em '25.05', '15.09', '17.12' ou '10.05', ou quando o campo 'tipo de ente governamental' é preenchido. Opções: 1 – Fornecimento com pagamento posterior; 2 - Recebimento do pagamento com fornecimento já realizado; 3 – Fornecimento com pagamento já realizado; 4 – Recebimento do pagamento com fornecimento posterior; 5 – Fornecimento e recebimento do pagamento concomitantes."],
        '826' => ['5', 'Chave da NFS-e referenciada', 'Campo Chave da NFS-e referenciada não informado e/ou fora dos padrões estabelecidos no layout', "Obrigatório somente quando o campo 'Tipo de Operação com entes Governamentais ou sobre bens imóveis' é preenchido com 2 ou 3."],
        '827' => ['5', 'Código da Nomenclatura Comum do Mercosul - NCM do bem móvel objeto de locação', 'Campo Código da Nomenclatura Comum do Mercosul - NCM do bem móvel objeto de locação não informado e/ou fora dos padrões estabelecidos no layout', "Obrigatório somente quando o código de serviço prestado é iniciado em '990401'. Preencher com código NCM da tabela disponível em: https://www.gov.br/receitafederal/pt-br/assuntos/aduana-e-comercio-exterior/classificacao-fiscal-de-mercadorias/download-ncm-nomenclatura-comum-do-mercosul"],
        '828' => ['5', 'Descrição do bem móvel objeto de locação', 'Campo Descrição do bem móvel objeto de locação não informado e/ou fora dos padrões estabelecidos no layout', "Obrigatório somente quando o código de serviço prestado é iniciado em '990401'"],
        '829' => ['5', 'Quantidade para bem móvel objeto de locação', 'Campo Quantidade para bem móvel objeto de locação não informado e/ou fora dos padrões estabelecidos no layout', "Obrigatório somente quando o código de serviço prestado é iniciado em '990401'"],
        '830' => ['5', 'Indicador de operação de doação', 'Campo Indicador de operação de doação não informado e/ou fora dos padrões estabelecidos no layout', "Obrigatório somente quando o campo 'Código de Classificação Tributária do IBS e da CBS' do registro 4 é preenchido com '410003' ou '410026'. Opções: 1 - Doação com contraprestação; 2 - Doação sem contraprestação"],
        '831' => ['5', 'Destinatário do serviço é estrangeiro?', 'Campo Destinatário do serviço é estrangeiro? não informado e/ou fora dos padrões estabelecidos no layout', "Obrigatório somente quando o campo 'Indicador do Destinatário do Serviço' do Registro 4 é preenchido com '1'. Opções: 1 - Sim; 2 - Não"],
        '832' => ['5', 'CPF/ CNPJ do Destinatário do Serviço', 'Campo CPF/ CNPJ do Destinatário do Serviço não informado e/ou fora dos padrões estabelecidos no layout', "Obrigatório somente quando o campo 'Indicador do Destinatário do Serviço' do Registro 4 é preenchido com '1' e o campo 'Destinatário do serviço é estrangeiro?' é preenchido com '2' - Não."],
        '833' => ['5', 'Razão Social / Nome do Destinatário do Serviço', 'Campo Razão Social / Nome do Destinatário do Serviço não informado e/ou fora dos padrões estabelecidos no layout', "Obrigatório quando o campo 'Indicador do Destinatário do Serviço' do Registro 4 é preenchido com '1'."],
        '834' => ['5', 'Endereço Logradouro do Destinatário do Serviço', 'Campo Endereço Logradouro do Destinatário do Serviço não informado e/ou fora dos padrões estabelecidos no layout', "Obrigatório somente quando o campo 'Indicador do Destinatário do Serviço' do Registro 4 é preenchido com '1'."],
        '835' => ['5', 'Numero Logradouro do Destinatário do Serviço', 'Campo Numero Logradouro do Destinatário do Serviço não informado e/ou fora dos padrões estabelecidos no layout', "Obrigatório somente quando o campo 'Indicador do Destinatário do Serviço' do Registro 4 é preenchido com '1'."],
        '836' => ['5', 'Complemento Logradouro do Destinatário do Serviço', 'Campo Complemento Logradouro do Destinatário do Serviço não informado e/ou fora dos padrões estabelecidos no layout', "Quando existir a informação, obrigatório quando o campo 'Indicador do Destinatário do Serviço' do Registro 4 é preenchido com '1'."],
        '837' => ['5', 'Bairro Logradouro do Destinatário do Serviço', 'Campo Bairro Logradouro do Destinatário do Serviço não informado e/ou fora dos padrões estabelecidos no layout', "Obrigatório somente quando o campo 'Indicador do Destinatário do Serviço' do Registro 4 é preenchido com '1'."],
        '838' => ['5', 'Cidade Logradouro do Destinatário do Serviço', 'Campo Cidade Logradouro do Destinatário do Serviço não informado e/ou fora dos padrões estabelecidos no layout', "Obrigatório quando o campo 'Indicador do Destinatário do Serviço' do Registro 4 é preenchido com '1'."],
        '839' => ['5', 'Código da Cidade do Destinatário do Serviço', 'Campo Código da Cidade do Destinatário do Serviço não informado e/ou fora dos padrões estabelecidos no layout', "Obrigatório somente quando o campo 'Indicador do Destinatário do Serviço' do Registro 4 é preenchido com '1' e o campo 'Destinatário do serviço é estrangeiro?' do Registro 5 é preenchido com '2' (Não). Preencher com o código do município conforme tabela do IBGE: https://www.ibge.gov.br/explica/codigos-dos-municipios.php"],
        '840' => ['5', 'UF Logradouro do Destinatário do Serviço', 'Campo UF Logradouro do Destinatário do Serviço não informado e/ou fora dos padrões estabelecidos no layout', "Obrigatório somente quando o campo 'Indicador do Destinatário do Serviço' é preenchido com '1' e o campo 'Destinatário do Serviço é estrangeiro?' é preenchido com '2 - Não'."],
        '841' => ['5', 'Código do País do Destinatário do Serviço', 'Campo Código do País do Destinatário do Serviço não informado e/ou fora dos padrões estabelecidos no layout', "Código País do Destinatário - conforme tabela de paises. Informar somente quando o campo 'Indicador do Destinatário do Serviço' é preenchido com '1' e o campo 'Destinatário do Serviço é estrangeiro?' é preenchido com '1 - Sim'."],
        '842' => ['5', 'CEP Logradouro do Destinatário do Serviço', 'Campo CEP Logradouro do Destinatário do Serviço não informado e/ou fora dos padrões estabelecidos no layout', "Informar somente quando o campo 'Indicador do Destinatário do Serviço' é preenchido com '1' e o campo 'Destinatário do Serviço é estrangeiro?' é preenchido com '2 - Não'. Para CEP que não possui os 8 dígitos, completar com zeros a esquerda. Exemplos: 06401220, 00206540"],
        '843' => ['5', 'e-mail do Destinatário do Serviço', 'Campo e-mail do Destinatário do Serviço não informado e/ou fora dos padrões estabelecidos no layout', "Permitido no máximo 3 e-mails, usando o caracter \"|\" (pipe ou barra vertical) como delimitador de e-mail, sendo o primeiro considerado principal. Poderá ser preenchido quando o campo 'Destinatário do Serviço' do Registro 4 é preenchido com '1'."],
        '844' => ['5', 'NIF do Destinatário', 'Campo NIF do Destinatário não informado e/ou fora dos padrões estabelecidos no layout', "Informar somente quando o campo 'Indicador do Destinatário do Serviço' é preenchido com '1' e o campo 'Destinatário do Serviço é estrangeiro?' é preenchido com '1 - Sim'."],
        '845' => ['5', 'Código de Endereço Postal - Destinatário Estrangeiro', 'Campo Código de Endereço Postal - Destinatário Estrangeiro não informado e/ou fora dos padrões estabelecidos no layout', "Informar somente quando o campo 'Indicador do Destinatário do Serviço' é preenchido com '1' e o campo 'Destinatário do Serviço é estrangeiro?' é preenchido com '1 - Sim'."],
        '846' => ['5', 'Estado/Província/Região - Destinatário Estrangeiro', 'Campo Estado/Província/Região - Destinatário Estrangeiro não informado e/ou fora dos padrões estabelecidos no layout', "Informar somente quando o campo 'Indicador do Destinatário do Serviço' é preenchido com '1' e o campo 'Destinatário do Serviço é estrangeiro?' é preenchido com '1 - Sim'."],

        // --- Rodapé - Registro Tipo 9 ---
        '400' => ['9', 'Tipo do Registro', 'Tipo de Registro Inválido', 'Informar Tipo Especificado: 9'],
        '401' => ['9', 'Número Total de Linhas do Arquivo', 'Número de Linhas não confere com número de linhas do tipo 1,2,3 e 9 enviadas no arquivo', 'Informe o número de linhas (tipo 1,2,3 e 9)'],
        '402' => ['9', 'Valor Total dos Serviços contidos no Arquivo', 'Valor Total dos Serviços não confere os valores de serviços enviados no arquivo', 'Informar Somatória dos Valores Totais de Serviços Prestados (Soma dos valores dos serviços multiplicados pelas quantidades de cada serviço)'],
        '403' => ['9', 'Valor Total dos Valores contidos no registro 3', 'Valor Total das Retenções e Total de outros valores informados no registro 3 não confere com total informado', 'Informar Somatória dos Valores Totais lançados no Registro tipo 3.'],

        // --- Erros de Estrutura do Arquivo ---
        '000' => [self::REGISTRO_ESTRUTURA, 'Estrutura do Arquivo', 'Lay-Out do arquivo fora dos padrões', 'O arquivo enviado não é um arquivo de Remessa da NFe de Barueri. Enviar um arquivo com os Registros: 1, 2, 4, 9 e opcionalmente o registro tipo 3'],
        '500' => [self::REGISTRO_ESTRUTURA, 'Estrutura do Arquivo', 'Lay-Out do arquivo fora dos padrões', 'Os registros válidos esperados no arquivo são tipo: 1,2,3,4 e 9'],
        '600' => [self::REGISTRO_ESTRUTURA, 'Estrutura do Arquivo', 'Lay-Out do arquivo fora dos padrões', 'Deve haver apenas um registro tipo 9 e esse deve ser o último registro do arquivo'],
        '601' => [self::REGISTRO_ESTRUTURA, 'Estrutura do Arquivo', 'Não foi informado um registro do tipo 4 para um registro do tipo 2', 'Um registro do tipo 4 é obrigatório para cada registro 2'],
        '602' => [self::REGISTRO_ESTRUTURA, 'Estrutura do Arquivo', 'Foi detectado dois ou mais registros tipo 4 e apenas um registro tipo 2.', 'A relação de registros tipo 2 e tipo 4 é de um para um, ou seja, para cada registro tipo 2 deve existir apenas um registro tipo 4.'],
        '603' => [self::REGISTRO_ESTRUTURA, 'Estrutura do Arquivo', 'Registro fora de sequência', 'O registro atual está fora da sequência esperada.'],
        '604' => [self::REGISTRO_ESTRUTURA, 'Estrutura do Arquivo', 'Não foi informado um registro do tipo 5 para um registro do tipo 4', 'O Registro 5 é obrigatório quando as informações no Registro 4 ativam regras de validação que exigem sua inclusão.'],
        '605' => [self::REGISTRO_ESTRUTURA, 'Estrutura do Arquivo', 'Foi detectado dois ou mais registros tipo 5 e apenas um registro tipo 4.', 'A relação de registros tipo 4 e tipo 5 é de um para um, ou seja, para cada registro tipo 4 pode existir apenas um registro tipo 5.'],
        '700' => [self::REGISTRO_ESTRUTURA, 'Estrutura do Arquivo', 'Quantidade de RPS superior ao padrão', 'Enviar um arquivo com no máximo 1000 RPS'],
        '900' => [self::REGISTRO_ESTRUTURA, 'Tamanho de Registro', 'Tamanho do Registro diferente da especificação do layout', 'Reveja as posições/tamanho para cada registro, certifique-se que o tamanho dos registros conferem com o layout e contém o caracter de fim de linha conforme especificado no layout'],
        '901' => [self::REGISTRO_ESTRUTURA, 'Estrutura do Arquivo', 'Arquivo com ausência de um dos Registros: 1, 2, 4, 5 ou 9', 'Reveja os registros do arquivo, certifique-se que todos registros mencionados estão presentes em seu arquivo. Também certifique-se que todos os registros do arquivo contém o caracter de fim de linha conforme especificado no layout'],
    ];

    /**
     * Indica se o código consta na relação de erros.
     */
    public static function existe(string $codigo): bool
    {
        return isset(self::ERROS[self::normalizar($codigo)]);
    }

    /**
     * Monta o erro a partir do código. Códigos fora da relação retornam um ErroRps
     * com $catalogado = false, para que nenhum erro devolvido pela prefeitura se perca.
     */
    public static function buscar(string $codigo): ErroRps
    {
        $codigo = self::normalizar($codigo);
        $erro = new ErroRps();
        $erro->codigo = $codigo;

        if (!isset(self::ERROS[$codigo])) {
            $erro->catalogado = false;
            $erro->registro = '';
            $erro->campo = '';
            $erro->mensagem = "Código de erro {$codigo} não consta na relação de erros V" . self::VERSAO;
            $erro->solucao = 'Consulte a relação de erros atualizada da Prefeitura de Barueri.';
            return $erro;
        }

        [$erro->registro, $erro->campo, $erro->mensagem, $erro->solucao] = self::ERROS[$codigo];

        return $erro;
    }

    /**
     * Todos os códigos conhecidos, na ordem do manual.
     *
     * @return string[]
     */
    public static function codigos(): array
    {
        return array_map('strval', array_keys(self::ERROS));
    }

    /**
     * Códigos de um registro ('1', '2', '3', '4', '5', '9' ou 'estrutura').
     *
     * @return string[]
     */
    public static function codigosDoRegistro(string $registro): array
    {
        $codigos = [];
        foreach (self::ERROS as $codigo => $dados) {
            if ($dados[0] === $registro) {
                $codigos[] = (string) $codigo;
            }
        }

        return $codigos;
    }

    private static function normalizar(string $codigo): string
    {
        $codigo = trim($codigo);
        return ctype_digit($codigo) ? str_pad($codigo, 3, '0', STR_PAD_LEFT) : $codigo;
    }
}
