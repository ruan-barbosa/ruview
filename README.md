# RuView

Plataforma web de descoberta, avaliação e recomendação de filmes e séries.

## Tecnologias

- PHP com PDO
- MariaDB / MySQL
- HTML5, CSS3 e JavaScript
- Bootstrap 5.3.9 via CDN
- Cypress para testes de interface

## Estrutura

```text
ruview/
├── app/
│   ├── controllers/
│   ├── core/
│   ├── models/
│   ├── services/
│   └── views/
│       ├── errors/
│       ├── catalog/
│       ├── home/
│       ├── lists/
│       ├── account/
│       └── layouts/
├── config/
│   ├── config.example.php
│   └── config.php          # criar localmente; não versionar
├── cypress/
│   └── e2e/
├── database/
├── docs/
├── public/
│   └── assets/css/
├── index.php
├── router.php
└── .htaccess
```

## Executar localmente

1. Tenha PHP 8.0 ou superior com as extensões PDO e pdo_mysql habilitadas.
2. Tenha um servidor MariaDB/MySQL disponível e o banco RuView criado.
3. Copie `config/config.example.php` para `config/config.php`.
4. Preencha host, nome do banco, usuário e senha em `config/config.php`.
5. No terminal, entre na pasta raiz do projeto e execute:

```bash
php -S 127.0.0.1:8000 router.php
```

6. Acesse `http://127.0.0.1:8000`.

O servidor embutido do PHP é destinado ao desenvolvimento local, não à publicação em produção.

## Publicar na InfinityFree

1. Envie o conteúdo da raiz do projeto para a pasta `htdocs` vinculada ao domínio.
2. Mantenha `app`, `config`, `database` e `docs` fora da pasta `public`, conforme a estrutura acima.
3. Envie o `.htaccess` da raiz do projeto. Ele direciona rotas amigáveis para `index.php` e bloqueia acesso HTTP direto às pastas internas.
4. Configure `config/config.php` com os dados MySQL exibidos no painel InfinityFree. O hostname não é `localhost`.
5. Não publique `config/config.php` em repositórios ou pacotes compartilhados.

## Rotas principais

| Método | Caminho | Descrição |
|---|---|---|
| GET | `/` ou `/inicio` | Catálogo inicial com tendências, pesquisa, categoria e gênero |
| GET | `/sobre` | Apresentação do projeto |
| GET | `/cadastro` | Formulário de cadastro |
| POST | `/cadastro` | Criação de conta |
| GET | `/login` | Formulário de login |
| POST | `/login` | Autenticação |
| POST | `/logout` | Encerramento da sessão |
| GET | `/buscar?q=...&tipo=all` | Busca de filmes e séries no TMDB |
| GET | `/titulo?id=...&tipo=movie&regiao=BR` | Detalhes e disponibilidade de um filme por região (`tipo=tv` para série) |
| GET | `/minhas-listas` | Listas pessoais do usuário autenticado |
| GET | `/perfil` | Visualização e edição dos dados da conta autenticada |
| POST | `/perfil/atualizar` | Atualiza nome e e-mail após confirmação da senha atual |
| GET | `/historico` | Histórico privado de avaliações, resenhas e itens das listas |
| GET | `/assistente` | Assistente conversacional de recomendações (usuário autenticado) |
| GET | `/preferencias` | Consulta e edição dos gêneros preferidos do usuário |
| POST | `/preferencias/salvar` | Salva gêneros preferidos, com CSRF e validação no TMDB |
| POST | `/assistente/enviar` | Envia uma mensagem ao assistente por JSON, com CSRF |
| POST | `/listas/adicionar` | Adiciona título a uma lista pessoal |
| POST | `/listas/remover` | Remove título de uma lista pessoal |

A autenticação foi implementada na Etapa 2; o catálogo foi integrado ao TMDB na Etapa 3; as avaliações e resenhas foram implementadas na Etapa 4; as listas pessoais, na Etapa 5; e o perfil e histórico de atividades, na Etapa 6. Disponibilidade de streaming e assistente de recomendações permanecem nas próximas etapas.

## Testes Cypress

Com o servidor PHP local em execução, abra outro terminal na raiz do projeto:

```bash
npm install
npm test
```

Para abrir a interface interativa do Cypress:

```bash
npm run open
```

Os testes atuais verificam a apresentação inicial, a navegação, formulários de autenticação e catálogo, filtros de busca, respostas 404 e o bloqueio de acesso não autenticado às rotas de listas. Os testes que gravam dados dependem de um banco de testes configurado.

## Autenticação (Etapa 2)

- Cadastro e login usam e-mail.
- Senhas são armazenadas com `password_hash()` e verificadas com `password_verify()`.
- Cadastro e criação das três listas padrão (`FAVORITOS`, `QUERO_ASSISTIR`, `JA_ASSISTIDOS`) ocorrem na mesma transação PDO.
- As listas são criadas pelo PHP, sem trigger, para compatibilidade com a hospedagem gratuita.
- Cadastro, login e logout possuem proteção CSRF.
- Logout é realizado por POST.

Consulte `docs/ETAPA_2_AUTENTICACAO.md` para detalhes.

## Integração com TMDB (Etapa 3)

1. Crie uma conta no [TMDB](https://www.themoviedb.org/) e solicite uma chave de API nas configurações da conta.
2. Na seção de API, copie o **API Read Access Token**.
3. Abra `config/config.php` e acrescente a configuração abaixo, sem substituir a seção `database`:

```php
    'tmdb' => [
        'read_access_token' => 'COLE_SEU_TOKEN_AQUI',
    ],
```

4. Salve o arquivo. O token é usado pelo PHP no cabeçalho `Authorization: Bearer`; ele nunca é enviado ao navegador.
5. Teste `/buscar?q=matrix&tipo=all` no ambiente local e depois na hospedagem.

Nunca coloque o token em JavaScript, HTML, arquivos públicos ou no Git. A configuração de exemplo (`config/config.example.php`) não contém credenciais reais.

## Rotas de catálogo (Etapa 3)

| Método | Caminho | Descrição |
|---|---|---|
| GET | `/buscar` | Formulário de busca |
| GET | `/buscar?q=...&tipo=all` | Busca de filmes e séries |
| GET | `/titulo?id=...&tipo=movie` | Detalhes de um filme; use `tipo=tv` para séries |

O catálogo utiliza o idioma `pt-BR`. A busca geral consulta filmes e séries e descarta resultados de pessoas. Os detalhes incluem gêneros, sinopse, data, avaliação do TMDB e elenco quando esses dados estiverem disponíveis.

Consulte `docs/ETAPA_3_TMDB.md` para instruções de configuração e testes.

## Avaliações e resenhas (Etapa 4)

- Usuários autenticados podem atribuir notas de 1 a 5 estrelas a filmes e séries.
- Cada usuário pode manter uma avaliação e uma resenha por título; novos envios atualizam os registros existentes.
- O usuário pode editar ou excluir suas próprias contribuições.
- Visitantes podem consultar a média e as resenhas, mas precisam entrar para publicar.
- As notas do RuView são independentes das notas exibidas pelo TMDB.

Consulte `docs/ETAPA_4_AVALIACOES_RESENHAS.md` e `docs/APLICAR_ETAPA_4.md`.

## Observações

- A página inicial apresenta diretamente o catálogo do TMDB, com pesquisa, filtros por categoria (todos, filmes e séries) e gênero. A página institucional permanece disponível em `/sobre`.
- A classe `Database` abre a conexão PDO apenas quando for chamada. A página inicial não depende do banco.
- O cadastro cria o usuário e suas três listas padrão (`FAVORITOS`, `QUERO_ASSISTIR`, `JA_ASSISTIDOS`) dentro de uma única transação.
- As chaves do TMDB e do provedor de IA deverão permanecer no servidor, fora do JavaScript público.


## Listas pessoais (Etapa 5)

- Cada usuário possui as listas padrão Favoritos, Quero Assistir e Já Assistidos.
- Na página de detalhes, o usuário autenticado pode adicionar ou remover o título de cada lista.
- A página `/minhas-listas` mostra as quantidades e os títulos de uma categoria por vez, com paginação.
- As operações usam POST e token CSRF. O usuário da sessão determina a titularidade; não se aceita `id_usuario` ou `id_lista` enviados pelo navegador.
- O banco impede repetição do mesmo título dentro da mesma lista. O mesmo título pode estar em categorias diferentes.
- As listas não dependem de avaliações ou resenhas.

Consulte `docs/ETAPA_5_LISTAS_PESSOAIS.md` e `docs/APLICAR_ETAPA_5.md`.

## Perfil e histórico (Etapa 6)

- `/perfil` exibe nome, e-mail e data de cadastro; permite alterar nome/e-mail após confirmação da senha atual.
- A atualização valida o formato do e-mail e respeita a unicidade definida no banco.
- `/historico` reúne avaliações, resenhas e títulos adicionados às listas em ordem cronológica.
- O histórico é sempre filtrado pelo ID do usuário autenticado; não recebe identificador de usuário pelo navegador.
- As informações de pôster, título e ano são enriquecidas pelo TMDB. Se o serviço estiver indisponível, os registros continuam visíveis com uma indicação de indisponibilidade.
- Nenhuma migração SQL é necessária: a etapa utiliza as colunas e tabelas existentes.

Consulte `docs/ETAPA_6_PERFIL_HISTORICO.md` e `docs/APLICAR_ETAPA_6.md`.


## Disponibilidade em streaming (Etapa 7)

- A página de detalhes consulta os provedores de filmes (`/movie/{id}/watch/providers`) ou séries (`/tv/{id}/watch/providers`) no TMDB.
- O seletor de região utiliza a lista de países com dados de provedores do TMDB (`/watch/providers/regions`) e inicia em Brasil (`BR`).
- As ofertas são separadas em assinatura, aluguel, compra, grátis e grátis com anúncios, quando esses dados existem para o país selecionado.
- Os dados de disponibilidade são fornecidos em parceria com a JustWatch. A interface exibe a atribuição exigida e utiliza somente o link de consulta do TMDB quando ele é retornado e validado.
- A ausência de resultados para um país não é apresentada como indisponibilidade definitiva. O RuView não reproduz, aluga nem vende conteúdo.
- Nenhuma migração SQL é necessária; a etapa utiliza os endpoints públicos de consulta do TMDB. O token Bearer continua restrito ao PHP no servidor.

Consulte `docs/ETAPA_7_DISPONIBILIDADE_STREAMING.md` e `docs/APLICAR_ETAPA_7.md`.

### Teste isolado do cliente TMDB

O teste abaixo usa respostas simuladas e não precisa de token real, banco de dados ou acesso à internet:

```bash
php tests/tmdb_watch_providers_test.php
```


## Assistente de recomendações com IA (Etapa 8)

- O chatbot `/assistente` é acessível somente a usuários autenticados.
- O RuView utiliza a Gemini Interactions API pelo servidor PHP; a chave nunca é enviada ao navegador.
- O usuário pode conversar em português sobre gêneros, temas, clima, duração e estilos de filmes/séries. O assistente oferece sugestões acompanhadas de justificativas.
- O histórico é mantido somente na memória da página enquanto ela permanece aberta. O RuView não salva as conversas no banco e envia `store=false` à API para não armazenar a interação para recuperação posterior.
- O servidor limita o tamanho das mensagens e o ritmo de solicitações por sessão, valida CSRF e aceita somente papéis `user` e `assistant` no contexto recebido.
- As recomendações são informativas e ainda não são confirmadas contra o catálogo do TMDB nesta etapa. A validação formal dos títulos pertence à Etapa 10.

Para ativar o serviço, inclua no array de `config/config.php`:

```php
    'gemini' => [
        'api_key' => 'SUA_CHAVE_GEMINI',
        'model' => 'gemini-3.8-flash',
    ],
```

Consulte `docs/ETAPA_8_ASSISTENTE_IA.md` e `docs/APLICAR_ETAPA_8.md`. Nunca adicione a chave ao Git, HTML ou JavaScript. O modelo padrão possui nível gratuito sujeito a cotas; no nível gratuito, o Google pode usar o conteúdo enviado para melhorar seus produtos. Não envie dados pessoais ou sensíveis pelo chat.


## Recomendações personalizadas (Etapa 9)

- `/preferencias` permite selecionar até oito gêneros de filmes e oito de séries, obtidos e validados pela API do TMDB.
- Os IDs selecionados são armazenados na tabela `preferencia_usuario`, já existente no banco. Nenhuma migração SQL é necessária.
- No chatbot, a personalização é opcional por mensagem e vem desmarcada por padrão.
- Quando o usuário ativa a opção, o servidor monta um resumo com gêneros escolhidos, médias/contagens agregadas das avaliações e quantidades por categoria das listas pessoais.
- O resumo não inclui nome, e-mail, senha, texto de resenhas, identificador de conta ou IDs individuais de títulos. A chave Gemini permanece no PHP.
- O contexto é enviado ao Gemini somente na mensagem em que a opção está marcada; caso contrário, nenhum dado de preferência ou atividade é enviado.
- O cache dos nomes de gêneros do TMDB fica na sessão por até 24 horas. Nenhum contexto de personalização é salvo como conversa no banco.

Consulte `docs/ETAPA_9_RECOMENDACOES_PERSONALIZADAS.md` e `docs/APLICAR_ETAPA_9.md`.


## Catálogo como página inicial (Reformulação 9.1)

- A rota `/` apresenta diretamente títulos em alta do TMDB, sem exigir que o visitante passe por uma página institucional.
- O visitante pode alternar entre Todos, Filmes e Séries.
- O filtro de gênero utiliza os catálogos oficiais de gêneros do TMDB. Quando a categoria é Todos, os IDs de gênero de filmes e séries são tratados separadamente e os resultados são combinados por popularidade.
- A barra de pesquisa utiliza a mesma combinação de categoria e gênero.
- A rota `/buscar` permanece disponível para compatibilidade com links existentes.
- Se o TMDB estiver indisponível, o restante do site continua acessível e a página inicial apresenta uma mensagem de falha compreensível.

Consulte `docs/ATUALIZACAO_9_1_CATALOGO_INICIAL.md`.
