# Como aplicar a Etapa 7 — Disponibilidade em streaming

1. Faça uma cópia de segurança da versão atual do RuView.
2. Extraia os arquivos deste pacote na raiz do projeto, permitindo substituir os arquivos indicados.
3. Preserve `config/config.php`; ele não faz parte do pacote e não precisa ser alterado nesta etapa.
4. Não importe novamente o banco de dados e não execute migração SQL: nenhuma tabela nova é necessária.
5. Inicie o servidor local e abra um detalhe de filme e um detalhe de série.
6. Na seção **Disponibilidade em streaming**, confirme que a região inicial é Brasil e escolha outro país disponível.
7. Verifique as categorias de assinatura, aluguel e compra. Quando existirem, também serão exibidas ofertas gratuitas e com anúncios.
8. Confirme que o link de consulta leva à página do título no TMDB e que a atribuição à JustWatch aparece junto aos dados.
9. Execute `php tests/tmdb_watch_providers_test.php` para validar o cliente TMDB com respostas simuladas.
10. Somente depois dos testes reais com seu token TMDB e a conexão local, prepare o commit e publique a etapa.

## Arquivos desta atualização

- `app/services/TmdbService.php`
- `app/controllers/CatalogController.php`
- `app/views/catalog/detail.php`
- `app/views/layouts/main.php`
- `public/assets/css/streaming.css`
- `README.md`
- `docs/APLICAR_ETAPA_7.md`
- `docs/ETAPA_7_DISPONIBILIDADE_STREAMING.md`
- `tests/tmdb_watch_providers_test.php`

O pacote não inclui `.git/`, `node_modules/` nem `config/config.php`.

## Publicação na InfinityFree

Na pasta `ruview.infinityfreeapp.com/htdocs`, atualize os cinco arquivos de aplicação listados acima (`app/services`, `app/controllers`, `app/views/catalog/detail.php`, `app/views/layouts/main.php` e `public/assets/css/streaming.css`). Preserve o `config/config.php` existente no servidor. Documentação, README e o teste de console não são necessários para o funcionamento hospedado.
