# RuView

Plataforma web para descobrir, pesquisar, avaliar e organizar filmes e séries. O RuView reúne informações de títulos fornecidas pelo TMDB, avaliações e resenhas da comunidade, listas pessoais, preferências de gêneros e um assistente de recomendações com inteligência artificial.

## Funcionalidades

- **Catálogo:** página inicial com títulos em alta, pesquisa e filtros por filmes, séries e gênero.
- **Detalhes dos títulos:** sinopse, gêneros, data de lançamento, avaliação e elenco, conforme os dados disponíveis no TMDB.
- **Disponibilidade em streaming:** consulta de serviços de assinatura, aluguel, compra e opções gratuitas por região, quando esses dados são fornecidos pelo TMDB.
- **Contas de usuário:** cadastro, login, logout e edição de nome e e-mail.
- **Avaliações e resenhas:** usuários autenticados podem avaliar títulos de 1 a 5 estrelas e publicar, editar ou excluir suas próprias resenhas.
- **Listas pessoais:** cada conta possui as categorias Favoritos, Quero Assistir e Já Assistidos.
- **Histórico:** consulta privada das avaliações, resenhas e inclusões em listas realizadas pela conta.
- **Preferências:** seleção de até oito gêneros de filmes e oito gêneros de séries.
- **RuView AI:** assistente conversacional que sugere filmes e séries com base no pedido do usuário. A personalização com preferências e dados agregados da conta é opcional e desativada por padrão.

As sugestões do assistente são informativas e podem precisar de confirmação na busca do catálogo. O RuView não reproduz, aluga nem vende filmes ou séries.

## Tecnologias

- PHP 8.0 ou superior
- PDO e MySQL (`pdo_mysql`)
- MySQL ou MariaDB
- HTML5, CSS3 e JavaScript
- Bootstrap 5.3.9 por CDN
- Google Fonts (DM Sans e Space Grotesk)
- APIs do [TMDB](https://www.themoviedb.org/) e da [Gemini](https://ai.google.dev/)
- Cypress para testes de interface e navegação

Para chamadas HTTP às APIs, o PHP utiliza cURL quando disponível ou `allow_url_fopen` como alternativa. É necessário permitir conexões HTTPS de saída para o TMDB e, quando o assistente for utilizado, para a API Gemini.

## Estrutura do projeto

```text
ruview/
├── app/
│   ├── controllers/   # Controladores das rotas
│   ├── core/          # Roteador, conexão PDO, sessão e controller base
│   ├── models/        # Acesso e regras dos dados do usuário
│   ├── services/      # Integrações TMDB, Gemini e contexto de recomendações
│   └── views/         # Telas organizadas por funcionalidade
├── config/
│   ├── config.example.php
│   └── config.php     # Criado localmente; não versionar
├── cypress/
│   ├── e2e/           # Testes de interface e navegação
│   ├── fixtures/
│   └── support/
├── database/
│   └── script_ruview.sql
├── docs/              # Requisitos e diagramas do projeto
├── public/
│   ├── assets/
│   │   ├── css/
│   │   ├── img/
│   │   └── js/
│   └── index.php      # Front controller
├── tests/             # Testes isolados dos serviços
├── index.php          # Entrada da aplicação na raiz do domínio
├── router.php         # Auxiliar para servidor PHP local
├── .htaccess
├── cypress.config.js
├── package.json
└── README.md
```

## Banco de dados

O esquema está em `database/script_ruview.sql`. Ele cria as tabelas da aplicação no banco que estiver selecionado; não cria o banco de dados em si.

O script define as seguintes tabelas:

- `usuario`: contas, e-mail e hash da senha.
- `lista_pessoal`: categorias de listas pertencentes a cada usuário.
- `item_lista`: filmes e séries adicionados às listas.
- `avaliacao`: notas atribuídas pelos usuários.
- `resenha`: textos publicados pelos usuários.
- `preferencia_usuario`: gêneros preferidos por tipo de mídia.

### Preparar o banco

1. Crie um banco MySQL/MariaDB com codificação `utf8mb4`.
2. Selecione esse banco no phpMyAdmin e importe `database/script_ruview.sql`.
3. Anote o host, a porta, o nome do banco, o usuário e a senha para configurar a aplicação.

Não é necessário executar migrações adicionais para as funcionalidades descritas neste README quando o banco foi criado a partir do script atual.

## Configuração

1. Copie `config/config.example.php` para `config/config.php`.
2. Preencha as configurações do banco de dados.
3. Informe o token de leitura da API do TMDB em `tmdb.read_access_token`.
4. Para habilitar o assistente, informe a chave da Gemini API em `gemini.api_key` e mantenha ou ajuste o modelo em `gemini.model`.

Exemplo da estrutura esperada:

```php
<?php
return [
    'database' => [
        'host' => 'HOST_DO_BANCO',
        'port' => 3306,
        'dbname' => 'NOME_DO_BANCO',
        'username' => 'USUARIO_DO_BANCO',
        'password' => 'SENHA_DO_BANCO',
        'charset' => 'utf8mb4',
    ],
    'tmdb' => [
        'read_access_token' => 'TOKEN_DE_LEITURA_TMDB',
    ],
    'gemini' => [
        'api_key' => 'CHAVE_GEMINI',
        'model' => 'gemini-3.8-flash',
    ],
];
```

O serviço Gemini também aceita a variável de ambiente `GEMINI_API_KEY` como alternativa à chave definida no arquivo de configuração.

**Importante:** `config/config.php` contém credenciais e não deve ser enviado ao GitHub nem incluído em pacotes públicos. As chaves do TMDB e da Gemini são utilizadas pelo PHP no servidor; não as coloque em HTML, CSS ou JavaScript.

O catálogo depende da configuração válida do TMDB. O RuView AI depende da configuração da Gemini. As páginas que consultam ou armazenam dados de contas também precisam de uma conexão válida com o banco.

## Executar localmente

Requisitos locais: PHP 8.0 ou superior com `pdo_mysql`, banco MySQL/MariaDB configurado e as credenciais preenchidas em `config/config.php`.

1. Abra um terminal na pasta raiz do projeto.
2. Inicie o servidor embutido do PHP:

   ```bash
   php -S 127.0.0.1:8000 router.php
   ```

3. Acesse [http://127.0.0.1:8000](http://127.0.0.1:8000).

O servidor embutido do PHP é destinado ao desenvolvimento e aos testes locais, não à hospedagem de produção.

## Rotas da aplicação

As rotas são registradas em `public/index.php`. As páginas privadas exigem uma sessão autenticada; as rotas de alteração de dados utilizam requisições POST e validação CSRF.

| Método | Caminho | Finalidade |
|---|---|---|
| GET | `/` ou `/inicio` | Catálogo inicial e filtros |
| GET | `/sobre` | Apresentação do projeto |
| GET | `/buscar?q=...&tipo=all` | Busca de filmes e séries (`tipo=movie` ou `tipo=tv` também são aceitos) |
| GET | `/titulo?id=...&tipo=movie&regiao=BR` | Detalhes do título e disponibilidade por região (`tipo=tv` para série) |
| GET | `/cadastro` | Formulário de criação de conta |
| POST | `/cadastro` | Criação da conta e das listas padrão |
| GET | `/login` | Formulário de entrada |
| POST | `/login` | Autenticação |
| POST | `/logout` | Encerramento da sessão |
| GET | `/minhas-listas` | Listas pessoais do usuário autenticado |
| POST | `/listas/adicionar` | Adiciona título a uma lista |
| POST | `/listas/remover` | Remove título de uma lista |
| GET | `/perfil` | Consulta dos dados da conta |
| POST | `/perfil/atualizar` | Atualiza nome e e-mail após confirmação da senha atual |
| GET | `/historico` | Histórico privado de atividades |
| GET | `/preferencias` | Consulta de gêneros preferidos |
| POST | `/preferencias/salvar` | Salva as preferências de gêneros |
| GET | `/assistente` | Interface do RuView AI |
| POST | `/assistente/enviar` | Envia uma mensagem ao assistente em JSON |
| POST | `/avaliacao/salvar` | Cria ou atualiza uma avaliação |
| POST | `/avaliacao/excluir` | Exclui a avaliação do próprio usuário |
| POST | `/resenha/salvar` | Cria ou atualiza uma resenha |
| POST | `/resenha/excluir` | Exclui a resenha do próprio usuário |

## Segurança e privacidade

- As senhas são armazenadas com `password_hash()` e verificadas com `password_verify()`.
- As consultas ao banco utilizam PDO e instruções preparadas.
- As sessões utilizam cookies `HttpOnly` e `SameSite=Lax`; o identificador da sessão é regenerado no login.
- Os formulários e as operações de alteração de dados verificam tokens CSRF.
- O usuário autenticado é identificado pela sessão; as operações não confiam em identificadores de usuário enviados pelo navegador para definir a titularidade dos dados.
- O histórico do chat é mantido no navegador enquanto a página permanece aberta e não é salvo como conversa no banco pelo RuView. A chamada à Gemini utiliza `store=false`.
- A personalização do assistente é opcional e vem desmarcada. Quando ativada, o servidor envia um resumo agregado de gêneros preferidos, avaliações e quantidades das listas. O resumo não inclui nome, e-mail, senha, texto de resenhas nem identificadores individuais de títulos.

Não envie senhas ou outras informações sensíveis ao assistente. O tratamento de dados enviado à API Gemini também está sujeito às condições e políticas do provedor, que podem variar conforme o plano utilizado.

## Testes

### Testes isolados em PHP

Os testes abaixo utilizam respostas simuladas e não precisam de banco de dados nem de chaves reais:

```bash
php tests/tmdb_catalog_test.php
php tests/tmdb_watch_providers_test.php
php tests/gemini_service_test.php
php tests/recommendation_context_test.php
```

O arquivo `tests/gemini_live_test.php` realiza uma chamada real à API Gemini. Execute-o somente depois de configurar uma chave válida e quando desejar testar a comunicação externa; a chamada está sujeita às cotas e condições da API.

```bash
php tests/gemini_live_test.php
```

### Testes de interface com Cypress

Com o servidor PHP local em execução, abra outro terminal na raiz do projeto e execute:

```bash
npm install
npm test
```

Para abrir o Cypress em modo interativo:

```bash
npm run open
```

A suíte Cypress cobre páginas públicas, navegação, formulários de autenticação, catálogo, métodos HTTP e restrições básicas de acesso às áreas autenticadas. Cenários que dependam de serviços externos precisam de conectividade e configuração correspondentes.

## Publicação na InfinityFree

1. Configure o banco no painel da InfinityFree e importe `database/script_ruview.sql` pelo phpMyAdmin.
2. Crie `config/config.php` a partir de `config/config.example.php`, preenchendo os dados MySQL exibidos no painel. Na hospedagem, use o hostname fornecido pela InfinityFree; não presuma que seja `localhost`.
3. Envie a aplicação para a pasta `htdocs` vinculada ao domínio, preservando a estrutura de diretórios.
4. Mantenha o `index.php` da raiz e o `.htaccess` na raiz de `htdocs`. O `.htaccess` direciona as rotas amigáveis para o front controller e bloqueia o acesso HTTP direto às pastas internas configuradas nele.
5. Não envie `config/config.php` ao GitHub ou a pacotes compartilhados.

**Para a hospedagem de produção, não envie as pastas `tests/` e `cypress/`, nem `router.php`, `cypress.config.js`, `package.json` ou `package-lock.json`.** Esses arquivos são destinados ao desenvolvimento e aos testes. A pasta `docs/` e o diretório `database/` também não são necessários para a execução do site depois que o banco estiver criado. Não envie a pasta `.git` ou `node_modules`.

O projeto utiliza `public/index.php` como front controller e mantém os arquivos de CSS, JavaScript e imagens em `public/assets/`. As referências dos arquivos estáticos já consideram essa estrutura.

## Documentação do projeto

Os documentos disponíveis no repositório são:

- [Ficha de levantamento de requisitos](docs/Ficha_Levantamento_Requisitos_RuView.docx)
- [Diagrama de classes](docs/Diagrama_de_Classes.png)
- [Diagrama de casos de uso](docs/RuView_Diagrama_Casos_de_Uso.png)

## Créditos de dados e imagens

Este produto utiliza a API do TMDB, mas não é endossado nem certificado pelo TMDB. Dados e imagens de filmes e séries são fornecidos pelo [The Movie Database (TMDB)](https://www.themoviedb.org/). As informações de disponibilidade em streaming são fornecidas pelo TMDB em parceria com a JustWatch, conforme os dados retornados para cada região.
