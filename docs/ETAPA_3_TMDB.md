# Etapa 3 — Integração com a API do TMDB

## O que foi implementado

- Pesquisa de filmes, séries ou ambos pelo nome.
- Resultados com pôster, título, ano, tipo de mídia, sinopse e nota do TMDB quando disponíveis.
- Página de detalhes com sinopse, gêneros, data, duração ou temporadas, status, nota e elenco principal quando disponíveis.
- Comunicação feita pelo PHP com autenticação Bearer. O navegador não recebe o token.
- Tratamento de token ausente, falhas de comunicação, autenticação inválida, título não encontrado e limite de consultas.
- A interface utiliza o idioma `pt-BR`.

## 1. Criar o token de leitura

1. Acesse [themoviedb.org](https://www.themoviedb.org/) e entre na sua conta.
2. Abra as configurações da conta e entre na seção **API**.
3. Solicite o acesso para desenvolvedor, caso ainda não tenha feito isso.
4. Copie o **API Read Access Token**. A documentação oficial recomenda o uso desse token no cabeçalho `Authorization: Bearer`.

Documentação oficial: [Autenticação de aplicação](https://developer.themoviedb.org/docs/authentication-application).

## 2. Configurar o projeto

Abra `config/config.php`, mantenha a configuração `database` que já existe e adicione uma seção `tmdb` dentro do mesmo array retornado:

```php
    'tmdb' => [
        'read_access_token' => 'COLE_SEU_API_READ_ACCESS_TOKEN_AQUI',
    ],
```

Não substitua a senha nem os demais dados do banco. Não cole o token em arquivos JavaScript, HTML, views, nem em `config/config.example.php`. Não envie `config/config.php` ao GitHub ou em pacotes compartilhados.

O arquivo `config/config.example.php` serve somente como modelo sem credenciais.

## 3. Testar localmente

Com o servidor PHP iniciado na raiz do projeto, abra:

- `http://127.0.0.1:8000/buscar` — formulário de pesquisa.
- `http://127.0.0.1:8000/buscar?q=matrix&tipo=all` — pesquisa filmes e séries.
- `http://127.0.0.1:8000/buscar?q=matrix&tipo=movie` — somente filmes.
- `http://127.0.0.1:8000/buscar?q=dark&tipo=tv` — somente séries.

Clique em um resultado para abrir os detalhes. O parâmetro `tipo` deve ser `movie` para filmes ou `tv` para séries.

## 4. Publicar na InfinityFree

1. Faça backup da versão atual.
2. Aplique os arquivos desta etapa, sem substituir `config/config.php`.
3. No `config/config.php` que já está no servidor, acrescente o token do TMDB conforme a seção 2.
4. Teste primeiro `/buscar` e depois uma pesquisa real.
5. Se a hospedagem não permitir a comunicação HTTPS de saída ou retornar erro de autenticação, confira o token e a disponibilidade das extensões PHP/cURL no painel ou suporte da hospedagem.

## 5. Rotas

| Método | Caminho | Função |
|---|---|---|
| GET | `/buscar` | Formulário e resultados de busca |
| GET | `/titulo?id=ID&tipo=movie` | Detalhes de um filme |
| GET | `/titulo?id=ID&tipo=tv` | Detalhes de uma série |

A busca geral usa o método de busca múltipla do TMDB e remove resultados de pessoas, mantendo somente filmes e séries. As consultas usam `language=pt-BR`.

## 6. Créditos e atribuição

O projeto exibe na página **Sobre** o aviso exigido pelo TMDB: “Este produto utiliza a API do TMDB, mas não é endossado nem certificado pelo TMDB.” A página também aponta para as orientações oficiais de logos e atribuição. Confira se a arte oficial continua válida e segue as orientações atuais antes da publicação.

Referências oficiais:

- [Busca e consulta de detalhes](https://developer.themoviedb.org/docs/search-and-query-for-details)
- [Busca de séries](https://developer.themoviedb.org/reference/search-tv)
- [Construção de URLs de imagens](https://developer.themoviedb.org/docs/image-basics)
- [FAQ e regras de atribuição](https://developer.themoviedb.org/docs/faq)
