# Correção da integração Gemini — Etapa 8

Esta atualização corrige os cabeçalhos REST da Gemini Interactions API e melhora o diagnóstico de falhas sem expor a chave da API no navegador.

## Aplicação

1. Faça backup da pasta atual.
2. Extraia este pacote na raiz do RuView, substituindo os arquivos indicados.
3. Preserve `config/config.php`.
4. Confirme que o bloco `gemini` permanece no `config/config.php` local e também no arquivo correspondente da hospedagem InfinityFree. Não coloque a chave em arquivos versionados.

## Testes

Teste simulado, sem chamada externa:

```bash
php tests/gemini_service_test.php
```

Teste real, que consome uma requisição da cota Gemini e lê a chave do `config/config.php` local:

```bash
php tests/gemini_live_test.php
```

O teste real deve ser executado no computador local. Ele não testa a configuração separada que está no servidor InfinityFree.

## Depois de aplicar

1. Atualize também no InfinityFree os dois arquivos PHP deste pacote: `app/services/GeminiService.php` e `app/controllers/AssistenteController.php`.
2. Teste `/assistente` no navegador.
3. Se a chamada continuar falhando, observe a mensagem exibida. O log PHP no InfinityFree gratuito não fica normalmente disponível para consulta; a mensagem agora diferencia falhas de conexão, solicitação recusada, chave/permissão, modelo e cota.

Não envie `config/config.php`, chaves, prints que revelem a chave ou o pacote completo ao GitHub.
