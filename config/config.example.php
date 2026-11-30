<?php
/**
 * Configuracao do banco de dados do RuView.
 *
 * IMPORTANTE:
 * - Preencha os dados exatamente como aparecem em MySQL Databases
 *   no painel da InfinityFree.
 * - Nao compartilhe este arquivo com senhas reais.
 * - Este arquivo deve permanecer fora do controle de versao.
 */

return [
    'database' => [
        // Use o MySQL Hostname exibido no painel. Nao use localhost.
        'host' => 'PREENCHA_COM_O_MYSQL_HOSTNAME',

        // Porta padrao MySQL. Altere somente se o painel informar outra.
        'port' => 3306,

        // Nome completo apresentado pela InfinityFree.
        'dbname' => 'if0_43372993_ruview',

        // Usuario MySQL completo apresentado pela InfinityFree.
        'username' => 'PREENCHA_COM_O_MYSQL_USERNAME',

        // Senha do usuario MySQL.
        'password' => 'PREENCHA_COM_A_SENHA_DO_MYSQL',

        'charset' => 'utf8mb4',
    ],
];
