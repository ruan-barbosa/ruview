# Aplicar a Etapa 8 — Assistente RuView AI com Gemini

## 1. Aplicar os arquivos

1. Faça uma cópia de segurança da pasta atual do RuView.
2. Extraia o ZIP desta atualização na raiz do projeto, preservando a estrutura de pastas.
3. Aceite substituir os arquivos indicados.
4. **Preserve `config/config.php`**; ele não faz parte do pacote.
5. Não importe o banco de dados novamente: esta etapa não cria tabelas nem altera o SQL.

## 2. Remover os arquivos antigos da integração OpenAI

Como esta versão substitui a integração anterior, depois de aplicar o ZIP, remova estes dois arquivos antigos, caso existam:

- `app/services/OpenAiService.php`
- `tests/openai_service_test.php`

A configuração `openai` também não será mais utilizada. Se você chegou a adicioná-la em `config/config.php`, pode removê-la. Preserve as seções `database` e `tmdb`.

## 3. Criar uma chave Gemini

1. Acesse [Google AI Studio — API Keys](https://aistudio.google.com/apikey).
2. Entre com sua conta Google.
3. Crie ou selecione um projeto e gere uma chave Gemini API.
4. Copie a chave e mantenha-a privada. Não a envie por mensagens, capturas de tela ou Git.

O modelo configurado por padrão é `gemini-3.8-flash`, que aparece com entrada e saída sem custo no nível gratuito da tabela oficial de preços. A utilização gratuita está sujeita às cotas e limites do projeto, que podem variar. Consulte o painel de limites no AI Studio.

**Atenção à privacidade:** no nível gratuito, o Google informa que o conteúdo enviado pode ser usado para melhorar seus produtos. O RuView envia apenas as mensagens da conversa, sem perfil, e-mail, senha, avaliações ou listas pessoais. Oriente os usuários a não enviar informações pessoais ou sensíveis.

## 4. Configurar `config/config.php`

Abra o arquivo local `config/config.php`. Dentro do array principal retornado por `return [ ... ];`, acrescente a seção abaixo no mesmo nível de `database` e `tmdb`:

```php
    'gemini' => [
        'api_key' => 'SUA_CHAVE_GEMINI',
        'model' => 'gemini-3.8-flash',
    ],
```

Não substitua o arquivo inteiro. Preserve suas configurações atuais de banco e TMDB. Como alternativa, o servidor também pode receber a variável de ambiente `GEMINI_API_KEY`.

A chave é enviada pelo PHP no cabeçalho `x-goog-api-key`; não é enviada ao JavaScript ou ao navegador.

## 5. Testar localmente

Com o servidor PHP em execução:

1. Entre em uma conta do RuView.
2. Abra **RuView AI** no menu ou acesse `/assistente`.
3. Envie uma pergunta em português.
4. Faça uma segunda pergunta para conferir a continuidade do contexto.
5. Clique em **Limpar conversa** e confirme que o contexto reinicia.
6. Atualize a página e confirme que a conversa anterior não é restaurada.
7. Saia da conta e tente abrir `/assistente`; o sistema deve redirecionar para `/login`.

Teste também uma chave ausente/inválida e o limite de requisições. A página deve mostrar mensagens compreensíveis, sem exibir a chave nem detalhes internos.

### Teste isolado sem chamada externa

O teste usa um transporte HTTP simulado e não consome a cota da API:

```bash
php tests/gemini_service_test.php
```

Os testes de interface estão em `cypress/e2e/assistant.cy.js`. Com o servidor local e Cypress instalados, execute:

```bash
npm test
```

## 6. Privacidade e limitações

- Somente usuários autenticados podem utilizar o chatbot.
- O RuView não grava as conversas no MariaDB. O histórico fica somente na memória JavaScript da página e desaparece ao atualizar ou sair dela.
- A requisição usa `store=false`, opção que evita armazenar a interação para recuperação posterior pela Gemini Interactions API. Isso não significa que o provedor não processe o conteúdo.
- No nível gratuito da Gemini API, o Google informa que o conteúdo enviado pode ser usado para melhorar seus produtos. Não envie informações pessoais ou sensíveis.
- O RuView envia somente o texto da conversa; não envia e-mail, senha, ID de usuário, avaliações ou listas pessoais nesta etapa.
- Limite do RuView: oito solicitações por minuto por sessão e até 1.200 caracteres por mensagem. Os limites de uso da API são definidos pelo Google e podem variar por projeto/modelo.
- As recomendações ainda não são confirmadas contra o catálogo TMDB nesta etapa. A validação de títulos e a personalização serão tratadas nas etapas seguintes.

## 7. Publicação

Depois de testar a chave real localmente, revise os arquivos preparados no Git. Não adicione `config/config.php`, `.git/`, `node_modules/` nem qualquer chave. Na InfinityFree, preserve o `config/config.php` do servidor e acrescente a seção `gemini` com a chave privada.
