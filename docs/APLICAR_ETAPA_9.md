# Aplicar a Etapa 9 — Recomendações personalizadas

## Arquivos

Extraia o pacote da Etapa 9 na raiz do projeto, aceitando substituir os arquivos correspondentes. Preserve o arquivo `config/config.php` e não envie `.git/`, `node_modules/` ou credenciais em pacotes.

## Banco de dados

Não há migração SQL nesta etapa. A tabela `preferencia_usuario` já faz parte do script inicial do RuView e contém `id_usuario`, `genero_tmdb_id` e `tipo_midia`.

## Configuração

A Etapa 9 reutiliza a configuração Gemini da Etapa 8 em `config/config.php`:

```php
'gemini' => [
    'api_key' => 'SUA_CHAVE_GEMINI',
    'model' => 'gemini-3.8-flash',
],
```

Não copie a chave para o JavaScript, HTML, README ou Git.

## Testes locais

Na raiz do projeto, execute:

```powershell
php tests/recommendation_context_test.php
php tests/gemini_service_test.php
```

Com o servidor local e um banco de testes configurado, execute também:

```powershell
npm test
```

A suíte Cypress utiliza a aplicação em execução e os testes que gravam dados dependem de um banco de testes.

## Validação manual

1. Entre com uma conta cadastrada.
2. Abra `Preferências` pelo menu ou por `/preferencias`.
3. Selecione até oito gêneros para filmes e até oito para séries.
4. Salve e atualize a página para confirmar que a seleção foi preservada.
5. Abra `/assistente`.
6. Envie uma mensagem com a opção de personalização desmarcada e confirme que o chatbot funciona sem usar o perfil.
7. Marque `Personalizar esta mensagem com meu perfil` e envie outra pergunta.
8. Desmarque a opção e envie uma nova mensagem; o resumo não deve ser enviado nessa solicitação.
9. Entre com outra conta e confirme que as preferências da primeira conta não aparecem.

## Privacidade

A personalização é opt-in por mensagem. Quando marcada, o RuView envia ao Gemini somente gêneros escolhidos e indicadores agregados de avaliações e listas. Não são enviados nome, e-mail, senha, texto de resenhas, IDs de conta ou identificadores individuais dos títulos. No nível gratuito do Gemini, o Google informa que o conteúdo enviado pode ser usado para melhorar seus produtos; a interface exibe esse aviso ao usuário.
