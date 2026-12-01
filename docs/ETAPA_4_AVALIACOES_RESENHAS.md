# RuView — Etapa 4: avaliações e resenhas

## Requisitos atendidos

- **RF-07 — Avaliação de títulos:** usuários autenticados podem avaliar filmes e séries com notas de 1 a 5 estrelas.
- **RF-08 — Publicação de resenhas:** usuários autenticados podem publicar, consultar, editar e excluir resenhas.

## Regras de funcionamento

- Cada usuário possui no máximo uma avaliação por título e tipo de mídia. Ao enviar outra nota, sua avaliação anterior é atualizada.
- Cada usuário possui no máximo uma resenha por título e tipo de mídia. Ao publicar novamente, o texto anterior é atualizado.
- O identificador do título e o tipo (`movie` ou `tv`) são armazenados juntos, evitando conflito entre filmes e séries com IDs iguais.
- A nota da comunidade RuView é calculada separadamente da nota fornecida pelo TMDB.
- Visitantes podem consultar a média e as resenhas publicadas. É necessário entrar na conta para contribuir.
- Alterações e exclusões são executadas no servidor usando o ID do usuário autenticado; não é aceito um ID de autor enviado pelo formulário.
- Formulários usam token CSRF e requisições POST.
- Resenhas aceitam até 5.000 caracteres. A tela exibe as 50 resenhas mais recentes de outros usuários; a resenha do usuário autenticado aparece no formulário de edição.

## Rotas

| Método | Caminho | Função |
|---|---|---|
| GET | `/titulo?id=ID&tipo=movie` | Detalhes do filme, média e resenhas |
| GET | `/titulo?id=ID&tipo=tv` | Detalhes da série, média e resenhas |
| POST | `/avaliacao/salvar` | Criar ou atualizar a avaliação do usuário |
| POST | `/avaliacao/excluir` | Excluir a própria avaliação |
| POST | `/resenha/salvar` | Criar ou atualizar a própria resenha |
| POST | `/resenha/excluir` | Excluir a própria resenha |

## Banco de dados

Não é necessária uma nova importação SQL se o banco já foi criado com `database/script_ruview.sql`. A etapa utiliza as tabelas existentes `avaliacao` e `resenha`, incluindo as restrições únicas por usuário, título e tipo de mídia.

## Aplicação local

1. Faça backup da pasta atual do projeto.
2. Extraia o pacote incremental na raiz do RuView, preservando a estrutura de pastas.
3. Preserve `config/config.php`; ele não faz parte desta atualização.
4. Abra um detalhe de filme ou série e teste avaliação e resenha com uma conta autenticada.
5. Teste também em uma sessão sem login para confirmar que as opiniões ficam visíveis, mas as ações de publicação exigem autenticação.

## Teste funcional recomendado

1. Entre com um usuário cadastrado e abra um título.
2. Envie uma nota de 1 a 5 e confirme a média e a quantidade de avaliações.
3. Envie uma segunda nota para o mesmo título e confirme que a avaliação anterior foi atualizada, sem criar outra linha.
4. Publique uma resenha, edite o texto e confirme que continua existindo apenas uma linha para aquele usuário e título.
5. Exclua a avaliação e a resenha.
6. Entre com outro usuário e confirme que ele não consegue alterar nem excluir as contribuições da primeira conta.
7. Abra o mesmo ID com tipo diferente (`movie`/`tv`) quando o TMDB possuir esse caso e confirme que os registros permanecem separados pelo tipo de mídia.

## Arquivos principais

- `app/models/Avaliacao.php`
- `app/models/Resenha.php`
- `app/controllers/CommunityController.php`
- `app/controllers/CatalogController.php`
- `app/views/catalog/detail.php`
- `public/index.php`
- `public/assets/css/app.css`
- `cypress/e2e/community.cy.js`

## Limitações desta etapa

- A tela mostra até 50 resenhas mais recentes; paginação e filtros poderão ser adicionados posteriormente.
- Não há denúncias, moderação de conteúdo ou respostas a resenhas nesta etapa.
- O teste automatizado cobre o bloqueio de ações sem autenticação e os métodos HTTP. O teste completo de persistência deve ser realizado com MariaDB/MySQL configurado.
