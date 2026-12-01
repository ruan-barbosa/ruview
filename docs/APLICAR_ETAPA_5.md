# Aplicar a Etapa 5 — Listas pessoais

Este pacote acrescenta o gerenciamento das três listas pessoais do RuView: Favoritos, Quero Assistir e Já Assistidos.

## 1. Aplicar os arquivos

1. Faça uma cópia de segurança da pasta atual do projeto.
2. Extraia o pacote na raiz do projeto RuView, mantendo a estrutura de pastas e aceitando a substituição dos arquivos indicados.
3. Preserve o arquivo local `config/config.php`. Ele não faz parte deste pacote.
4. Não substitua nem apague `.git/`, `node_modules/` ou outros arquivos locais que não estejam no pacote.

## 2. Banco de dados

Não é necessário importar outro script SQL. A Etapa 5 reutiliza as tabelas `lista_pessoal` e `item_lista`, que já fazem parte de `database/script_ruview.sql`.

O cadastro já cria as três listas padrão na mesma transação da criação da conta. Esta etapa passa a inserir e remover os títulos em `item_lista`.

## 3. Funcionalidades incluídas

- Link **Minhas listas** no menu para usuários autenticados.
- Página `/minhas-listas` com as três categorias e a quantidade de títulos em cada uma.
- Cartões com dados básicos dos títulos consultados no TMDB.
- Paginação de 12 títulos por página.
- Ações para adicionar um título a uma lista na página de detalhes.
- Ações para remover títulos na página de detalhes e na própria lista.
- Proteção por sessão e token CSRF nas operações de escrita.
- Restrição das consultas e alterações ao usuário autenticado.
- Bloqueio de duplicidade dentro da mesma categoria, garantido pela chave única do banco.
- Funcionamento independente das avaliações e resenhas.

Um mesmo título pode estar em categorias diferentes. A regra de duplicidade impede repeti-lo dentro da mesma categoria do mesmo usuário.

## 4. Teste local

1. Confirme que `config/config.php` possui as credenciais do banco e o token de leitura do TMDB.
2. Inicie o servidor local conforme o README.
3. Entre com uma conta existente.
4. Abra `/buscar`, pesquise um filme ou série e acesse seus detalhes.
5. Adicione o título a Favoritos e a Quero Assistir.
6. Acesse **Minhas listas** pelo menu e verifique as quantidades e os cartões.
7. Remova o título de uma das categorias e confirme que ele permanece na outra.
8. Tente adicionar novamente o mesmo título à mesma categoria. O sistema deve informar que ele já está salvo, sem criar duplicidade.
9. Saia da conta e tente abrir `/minhas-listas`. O sistema deve redirecionar para `/login`.
10. Repita os testes com uma série (`tipo=tv`).

## 5. Arquivos principais alterados ou adicionados

- `app/models/ListaPessoal.php`
- `app/controllers/ListaController.php`
- `app/controllers/CatalogController.php`
- `app/services/TmdbService.php`
- `app/views/lists/index.php`
- `app/views/catalog/detail.php`
- `app/views/layouts/main.php`
- `public/index.php`
- `public/assets/css/app.css`
- `cypress/e2e/lists.cy.js`

O pacote não contém `config/config.php`, credenciais, `.git/` ou `node_modules/`.
