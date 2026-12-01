# Atualização 9.1 — Catálogo como página inicial

## Objetivo

Transformar a rota inicial do RuView em uma experiência de descoberta de filmes e séries, abrindo diretamente no catálogo em vez de uma apresentação institucional.

## O que foi alterado

- `/` e `/inicio` agora carregam títulos em alta do TMDB.
- A página inicial apresenta pesquisa por título.
- Filtros de categoria: Todos, Filmes e Séries.
- Filtro de gênero com dados oficiais do TMDB.
- Ao selecionar um gênero em Todos, o servidor consulta filmes e séries usando os respectivos IDs de gênero e combina os resultados por popularidade.
- Os cartões mantêm o link para a página de detalhes existente.
- O menu principal passa a apresentar Catálogo como entrada principal e mantém Sobre e as áreas autenticadas.
- `/buscar` continua funcionando para compatibilidade.

## Arquivos alterados

- `app/controllers/HomeController.php`
- `app/services/TmdbService.php`
- `app/views/home/index.php`
- `app/views/layouts/main.php`
- `public/assets/css/app.css`
- `cypress/e2e/front.cy.js`
- `README.md`

## Banco e configuração

Nenhuma alteração de banco de dados ou de configuração é necessária. O catálogo utiliza o token TMDB já configurado no servidor. Não altere `config/config.php`.

## Como aplicar

1. Faça backup da pasta atual do RuView.
2. Extraia o pacote na raiz do projeto, substituindo apenas os arquivos listados.
3. Preserve `config/config.php` e a pasta `.git`.
4. Inicie o servidor PHP e acesse `/`.
5. Teste pesquisa, categorias e filtros de gênero.

## Testes

Teste isolado do cliente TMDB:

```powershell
php tests/tmdb_catalog_test.php
```

Testes Cypress, com o servidor local em execução:

```powershell
npm test -- --spec cypress/e2e/front.cy.js
```

A consulta real ao TMDB depende do token configurado e de a API estar disponível. Se a integração estiver indisponível, a interface apresenta uma mensagem sem impedir o acesso às outras páginas.
