# Etapa 7 — Consulta de disponibilidade em streaming

## Requisito atendido

**RF-06 — Consulta de disponibilidade:** na página de detalhes de filmes e séries, o RuView consulta serviços de streaming, aluguel e compra para uma região escolhida pelo visitante. Brasil (`BR`) é a região inicial.

## Integração com o TMDB

A aplicação usa três endpoints da API v3 do TMDB:

- `GET /watch/providers/regions?language=pt-BR` — lista regiões para as quais há dados de provedores.
- `GET /movie/{movie_id}/watch/providers` — disponibilidade para um filme.
- `GET /tv/{series_id}/watch/providers` — disponibilidade para uma série.

A resposta de disponibilidade contém `results` indexado pelo código de país ISO 3166-1 alpha-2. O servidor seleciona a região solicitada; a chave Bearer permanece no PHP e nunca é enviada ao navegador.

## Categorias apresentadas

| Campo da API | Exibição no RuView |
|---|---|
| `flatrate` | Assinatura |
| `rent` | Aluguel |
| `buy` | Compra |
| `free` | Grátis |
| `ads` | Grátis com anúncios |

As duas últimas categorias são exibidas apenas quando a API fornece esses dados. Os provedores são ordenados pelo `display_priority`. As imagens dos logos usam os caminhos de imagem do TMDB.

## Links e atribuição

A API do TMDB informa que os dados são fornecidos em parceria com a JustWatch e exige que a fonte seja atribuída. A interface apresenta a atribuição à JustWatch e ao TMDB. O endpoint não garante links profundos individuais para cada provedor; por isso o RuView não inventa links. Quando a resposta contém um link HTTPS válido para a página do título no domínio oficial do TMDB, a interface oferece **Ver opções no TMDB**.

O RuView não garante que um título continue disponível, nem oferece reprodução, aluguel, compra ou processamento de pagamentos. A consulta é informativa e reflete os dados retornados pela API para a região selecionada. Uma resposta sem ofertas é descrita como ausência de informação encontrada naquela região, e não como prova de indisponibilidade definitiva.

## Regiões

A lista de regiões é obtida dinamicamente do TMDB. Se esse endpoint estiver temporariamente indisponível, o formulário utiliza uma lista reduzida de regiões comuns e mostra um aviso. O Brasil permanece como seleção inicial quando disponível; caso contrário, usa-se a primeira região retornada. Códigos de região inválidos são rejeitados pelo Controller e substituídos pela região padrão.

## Banco de dados

Nenhuma migração SQL é necessária. A consulta é feita diretamente no TMDB a partir do ID e do tipo de mídia (`movie` ou `tv`) já usados nas páginas de detalhes.

## Testes realizados no pacote

`php tests/tmdb_watch_providers_test.php` executa um teste isolado com transporte simulado para validar: lista de regiões, normalização de provedores, categorias de ofertas, link TMDB seguro, cabeçalho Bearer e rejeição de parâmetros inválidos. O teste não utiliza credenciais reais, MySQL nem conexão externa.

Ainda é necessário validar no ambiente local/hospedado a consulta real com o token configurado e verificar os resultados para filmes e séries com disponibilidade conhecida.
