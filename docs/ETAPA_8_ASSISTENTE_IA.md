# Etapa 8 — Assistente de recomendações com IA (Gemini)

## Objetivo

Atender ao RF-11 da Ficha de Levantamento de Requisitos: disponibilizar um chatbot capaz de interpretar solicitações em linguagem natural e recomendar filmes e séries de acordo com as preferências informadas, apresentando justificativas.

## Implementação

- Interface em `/assistente`, adicionada ao menu de usuários autenticados.
- Endpoint JSON `POST /assistente/enviar`.
- Cliente de IA implementado em `app/services/GeminiService.php`, usando a Gemini Interactions API (`POST https://generativelanguage.googleapis.com/v1beta/interactions`).
- Controller `app/controllers/AssistenteController.php` valida autenticação, CSRF, tamanho do corpo, tamanho da mensagem e limite de solicitações por sessão.
- A chave é lida da seção `gemini` de `config/config.php` (ou da variável de ambiente `GEMINI_API_KEY`) e enviada somente pelo servidor no cabeçalho `x-goog-api-key`.
- Modelo padrão configurável: `gemini-3.8-flash`.
- A resposta aceita somente conteúdo textual dos passos `model_output` da Interaction.
- O JavaScript cria as bolhas com `textContent`; não interpreta a resposta da IA como HTML.

## Privacidade

- Nenhuma tabela nova foi criada e nenhuma conversa é gravada no MariaDB.
- O histórico existe somente na memória JavaScript da página e é enviado ao serviço como contexto em cada turno. Ele é apagado ao atualizar, sair da página ou clicar em Limpar conversa.
- A chamada utiliza `store=false`, evitando o armazenamento da Interaction para recuperação posterior pela API. Essa opção não é uma garantia geral de que o provedor não processe o conteúdo.
- No nível gratuito, o Google informa que o conteúdo enviado pode ser utilizado para melhorar seus produtos. Não envie dados pessoais ou sensíveis pelo chat.
- O RuView não envia perfil, senha, e-mail, ID de usuário, avaliações nem listas pessoais nesta etapa; envia apenas o texto digitado na conversa.

## Segurança e disponibilidade

- A página e o endpoint exigem sessão autenticada.
- O endpoint verifica token CSRF.
- Limite por sessão: oito chamadas por janela móvel de 60 segundos.
- Mensagem do usuário: máximo de 1.200 caracteres.
- Corpo JSON: máximo de 20 KB.
- Conexão HTTP com TLS validado, timeout de conexão de 8 segundos e timeout total de 35 segundos.
- A chave nunca é retornada ao navegador nem registrada em logs.
- Erros HTTP comuns (400, 401/403, 404, 429 e falhas temporárias) recebem mensagens próprias; detalhes internos do provedor não são enviados ao cliente.

## Limites funcionais nesta etapa

- Recomendações são informativas e podem conter títulos ainda não localizados no catálogo.
- A validação dos títulos com identificadores reais do TMDB é requisito da Etapa 10.
- O uso de preferências, avaliações e listas pessoais para personalização está reservado à Etapa 9.
- O chatbot não consulta disponibilidade de streaming em tempo real nem abre reprodução.

## Configuração

Acrescente ao array principal de `config/config.php`:

```php
    'gemini' => [
        'api_key' => 'SUA_CHAVE_GEMINI',
        'model' => 'gemini-3.8-flash',
    ],
```

O modelo padrão possui nível gratuito sujeito às cotas do Google AI Studio. O conteúdo enviado pelo plano gratuito pode ser utilizado para melhorar os produtos do Google.

## Testes

- `php tests/gemini_service_test.php`: teste isolado com transporte HTTP simulado, sem chamada externa.
- `cypress/e2e/assistant.cy.js`: verifica redirecionamento de visitantes e bloqueio por método/autenticação.
- Teste manual necessário: autenticar e enviar mensagens com uma chave Gemini real configurada em `config/config.php`.
