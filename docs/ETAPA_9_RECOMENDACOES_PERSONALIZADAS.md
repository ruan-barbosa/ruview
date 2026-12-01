# Etapa 9 — Recomendações personalizadas

## Requisito relacionado

**RF-12 — Personalização de recomendações:** utilizar preferências, avaliações e listas pessoais do usuário autenticado para oferecer recomendações mais relevantes, sem acessar dados de outras contas.

## Funcionalidades

- Nova página `/preferencias`, acessível apenas após login.
- Consulta de gêneros oficiais do TMDB para filmes e séries.
- Seleção de até oito gêneros por tipo de mídia.
- Gravação das escolhas na tabela `preferencia_usuario` existente.
- Link para preferências no menu principal, no perfil e no chatbot.
- Controle opt-in no chatbot para personalizar cada mensagem.
- Resumo de contexto construído no servidor a partir do usuário autenticado.

## Dados usados no contexto

Quando a opção estiver marcada, o contexto pode incluir:

- nomes dos gêneros que o usuário selecionou para filmes e séries;
- quantidade, média, quantidade de notas altas e quantidade de notas baixas das avaliações, agrupadas por tipo de mídia;
- quantidade de filmes e séries em Favoritos, Quero Assistir e Já Assistidos.

O resumo não inclui nome, e-mail, senha, textos de resenhas, IDs de conta ou identificadores individuais de títulos. Os IDs dos gêneros são convertidos em nomes usando a lista do TMDB, mantida em cache de sessão por até 24 horas.

## Consentimento e privacidade

- A caixa de personalização vem desmarcada por padrão.
- A cada mensagem, o navegador envia somente um booleano `personalize` junto do pedido.
- O servidor consulta as informações somente quando esse valor é `true` e deriva o usuário exclusivamente da sessão autenticada.
- Se desmarcada, nenhuma preferência ou indicador do usuário é enviado à Gemini API.
- Os dados são agregados e enviados apenas para a solicitação atual; não são armazenados como histórico de conversa no banco.
- O usuário é informado que, no nível gratuito da Gemini API, o conteúdo enviado pode ser usado pelo Google para melhorar seus produtos.

## Segurança

- Login obrigatório nas rotas `/preferencias` e `/preferencias/salvar`.
- POST e token CSRF para salvar preferências.
- IDs dos gêneros são validados contra as listas oficiais atuais do TMDB.
- Limite de oito gêneros por tipo de mídia.
- Consultas SQL sempre filtradas pelo ID do usuário autenticado.
- Chave Gemini e token TMDB permanecem exclusivamente no servidor.

## Banco de dados

Nenhuma alteração estrutural é necessária. O projeto já possui a tabela `preferencia_usuario` com unicidade por usuário, gênero e tipo de mídia.

## Limitações

Esta etapa prepara contexto personalizado para o Gemini. O funcionamento com resposta real da IA depende de a Gemini API estar disponível e da chave/modelo configurados. O teste de contexto pode ser realizado sem conexão com a IA.
