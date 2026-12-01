<?php
/**
 * Copie este arquivo para config.php e preencha os dados do ambiente.
 * Nunca envie config.php com credenciais reais ao Git ou em pacotes públicos.
 */
return [
    'database' => [
        'host' => '',       // MySQL Hostname do painel InfinityFree; não use localhost na hospedagem.
        'port' => 3306,
        'dbname' => '',     // Ex.: if0_43372993_ruview
        'username' => '',   // MySQL Username do painel
        'password' => '',   // Senha MySQL do painel
        'charset' => 'utf8mb4',
    ],
    'tmdb' => [
        'read_access_token' => '', // API Read Access Token da conta TMDB (não publicar).
    ],
    'gemini' => [
        'api_key' => '', // Chave da Gemini API; manter somente no servidor.
        'model' => 'gemini-3.8-flash', // Modelo com nível gratuito; sujeito às cotas do projeto.
    ],
];
