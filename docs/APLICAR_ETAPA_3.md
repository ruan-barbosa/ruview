# Como aplicar a Etapa 3 no projeto RuView

Esta é uma atualização incremental. Ela não substitui o projeto inteiro e não altera o banco de dados.

## No computador

1. Faça uma cópia de segurança da pasta atual do RuView.
2. Extraia o conteúdo de `RuView_Etapa_3_Integracao_TMDB.zip` diretamente sobre a pasta raiz do projeto, mantendo a estrutura de pastas.
3. Quando o Windows perguntar se deve substituir arquivos, permita a substituição dos arquivos da etapa.
4. **Não substitua nem apague `config/config.php`.** Esse arquivo não faz parte do pacote porque contém as credenciais do banco.
5. Abra o `config/config.php` existente e acrescente a configuração TMDB indicada em `ETAPA_3_TMDB.md`.
6. Execute o servidor local e teste `/buscar` e uma pesquisa real.

## Na InfinityFree

Na pasta `ruview.infinityfreeapp.com/htdocs`, envie/substitua somente os arquivos de aplicação desta etapa:

- `app/controllers/CatalogController.php`
- `app/services/TmdbService.php`
- `app/views/catalog/search.php`
- `app/views/catalog/detail.php`
- `app/views/layouts/main.php`
- `app/views/home/index.php`
- `app/views/home/about.php`
- `public/index.php`
- `public/assets/css/app.css`

Crie as pastas `app/services` e `app/views/catalog` caso ainda não existam. Preserve o `config/config.php` atual no servidor e acrescente nele o token de leitura do TMDB. Não envie `.git`, `node_modules`, `cypress`, `package.json`, `package-lock.json` ou o arquivo local `config/config.php`.

Os arquivos de documentação, README, testes Cypress e `config/config.example.php` são úteis no projeto local/Git, mas não são necessários para a execução do site hospedado.

## Git

Depois de testar localmente, confira `git status` e revise a lista de arquivos antes do commit. O `config/config.php` e qualquer token devem permanecer fora do commit. O `.gitignore` já ignora `config/config.php`, mas isso não remove uma versão que já tenha sido enviada em commits antigos.
