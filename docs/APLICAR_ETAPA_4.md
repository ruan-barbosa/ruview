# Aplicar a Etapa 4 — avaliações e resenhas

## Antes de aplicar

1. Faça uma cópia de segurança da pasta atual do RuView.
2. Preserve `config/config.php`; ele contém as credenciais do seu ambiente e não está neste pacote.
3. Não envie `.git`, `node_modules`, `package.json`, `package-lock.json` ou arquivos com credenciais à hospedagem.

## Aplicação local

1. Extraia os arquivos do pacote na raiz do projeto RuView (a mesma pasta que contém `app`, `config`, `public` e `index.php`).
2. Aceite substituir os arquivos existentes quando solicitado.
3. Não substitua nem apague `config/config.php`.
4. Execute os testes Cypress com o servidor PHP local em execução:

```bash
npm test
```

## Aplicação na InfinityFree

Envie os arquivos de aplicação mantendo os caminhos relativos para a pasta `htdocs` vinculada ao domínio:

- `app/controllers/CommunityController.php`
- `app/controllers/CatalogController.php` (substituir)
- `app/models/Avaliacao.php`
- `app/models/Resenha.php`
- `app/views/catalog/detail.php` (substituir)
- `public/index.php` (substituir)
- `public/assets/css/app.css` (substituir)

Não envie `config/config.php`, `.git`, `node_modules`, `cypress`, `package.json` ou `package-lock.json` para a hospedagem. O arquivo `config/config.php` já configurado no servidor deve permanecer intacto.

## Banco de dados

Esta etapa não altera o esquema. Não importe o script SQL novamente. Ela usa as tabelas `avaliacao` e `resenha` já criadas.

## Após publicar

1. Entre no RuView com uma conta de teste.
2. Abra um filme ou série pela busca.
3. Envie e depois atualize uma nota.
4. Publique, edite e exclua uma resenha.
5. Teste o mesmo detalhe em uma janela anônima para conferir que a leitura é pública e a publicação exige login.
6. Não use dados pessoais ou senhas reais em contas de teste compartilhadas.

Consulte `docs/ETAPA_4_AVALIACOES_RESENHAS.md` para as regras, rotas e validações desta etapa.
