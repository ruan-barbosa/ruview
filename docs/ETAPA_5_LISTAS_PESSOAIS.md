# Etapa 5 — Gerenciamento de listas pessoais

## Requisitos atendidos

**RF-09 — Gerenciamento de listas pessoais**
O sistema permite organizar filmes e séries em Favoritos, Quero Assistir e Já Assistidos. O usuário pode adicionar e remover títulos, mantendo os registros associados à própria conta.

**RN-05 — Privacidade das listas**
As consultas e alterações localizam a lista por `id_usuario` obtido da sessão. O navegador não envia `id_lista` nem `id_usuario` como autoridade para uma operação.

**RN-06 — Categorias de listas**
Somente as três categorias predefinidas são aceitas. A restrição `UNIQUE (id_lista, tmdb_id, tipo_midia)` de `item_lista` impede duplicidades na mesma lista. O par TMDB ID + tipo de mídia identifica cada título.

**RN-07 — Independência entre avaliações e listas**
Adicionar ou remover um título utiliza exclusivamente `lista_pessoal` e `item_lista`; não exige avaliação nem resenha.

## Fluxo de utilização

1. Um usuário autenticado abre a página de detalhes de um filme ou série.
2. O RuView consulta se o título já está em cada uma das três listas daquele usuário.
3. A interface mostra **Adicionar à lista** ou **Remover da lista**, conforme o estado atual.
4. A operação é enviada por POST, com token CSRF.
5. O model identifica a lista pelo usuário da sessão e pela categoria fixa; o título é armazenado com `tmdb_id` e `tipo_midia`.
6. A página `/minhas-listas` apresenta as categorias, suas quantidades e os títulos salvos.

## Rotas

| Método | Caminho | Descrição |
|---|---|---|
| GET | `/minhas-listas` | Abre as listas pessoais do usuário autenticado. |
| GET | `/minhas-listas?categoria=favoritos` | Abre Favoritos. |
| GET | `/minhas-listas?categoria=quero-assistir` | Abre Quero Assistir. |
| GET | `/minhas-listas?categoria=ja-assistidos` | Abre Já Assistidos. |
| POST | `/listas/adicionar` | Adiciona um filme ou série a uma categoria. |
| POST | `/listas/remover` | Remove um filme ou série de uma categoria. |

## Banco de dados

Nenhuma migração é necessária nesta etapa. O script existente já define:

- `lista_pessoal`: uma lista por usuário e categoria, com chave única em `(id_usuario, categoria)`.
- `item_lista`: títulos associados a uma lista, com chave única em `(id_lista, tmdb_id, tipo_midia)`.

O cadastro existente cria as três listas padrão dentro da transação do usuário.

## Resiliência do catálogo

Os dados de apresentação dos cartões são consultados no TMDB. Se a integração falhar ou um título não estiver mais disponível, o registro permanece salvo; a interface informa a indisponibilidade dos dados e mantém a ação de remoção.

## Limite desta etapa

O histórico consolidado de avaliações, resenhas e títulos organizados está previsto no RF-10 e será desenvolvido na etapa de histórico de atividades. Esta etapa entrega o gerenciamento e a visualização das três listas.
