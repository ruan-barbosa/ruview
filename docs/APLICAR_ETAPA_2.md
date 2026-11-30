# Aplicar a Etapa 2 — Autenticação

## Antes de aplicar
1. Faça uma cópia de segurança da pasta atual do RuView.
2. Não apague nem substitua `config/config.php`; ele contém os dados de conexão do seu ambiente.
3. Não envie `node_modules`, `.git` ou arquivos com credenciais para a hospedagem.

## Aplicação local
1. Extraia o ZIP na raiz da pasta do projeto (a mesma pasta onde estão `index.php`, `app`, `config` e `public`).
2. Aceite substituir os arquivos existentes.
3. Preserve o seu `config/config.php`.

## Aplicação na InfinityFree
Envie os arquivos extraídos mantendo os caminhos relativos, para a raiz `htdocs` vinculada ao domínio.
- Envie as pastas `app`, `public`, `cypress`, `docs` e `database` e o `README.md`.
- Preserve o `config/config.php` já configurado.
- Não envie `.git`, `node_modules` ou arquivos com credenciais.

## Rotas desta etapa
- GET `/cadastro`
- POST `/cadastro`
- GET `/login`
- POST `/login`
- POST `/logout`

## Testes locais
Com o servidor PHP em execução na raiz do projeto:
```bash
npm test
```
Os testes Cypress verificam os formulários, os campos e a presença do token CSRF. Eles não criam usuários no banco.

## Teste funcional na hospedagem
1. Abra `/cadastro` e crie um usuário com e-mail ainda não cadastrado.
2. Confirme no phpMyAdmin que uma linha foi inserida em `usuario`.
3. Consulte `lista_pessoal` pelo `id_usuario` criado. Devem existir as categorias `FAVORITOS`, `QUERO_ASSISTIR` e `JA_ASSISTIDOS`.
4. Saia pelo botão “Sair”.
5. Entre novamente em `/login` com o mesmo e-mail e senha.
6. Confirme que a navegação mostra o nome do usuário e o botão “Sair”.

## Observações
- A senha é armazenada com `password_hash()`; nunca é armazenada em texto puro.
- O cadastro e a criação das três listas ocorrem na mesma transação. Se falhar a criação de qualquer lista, o usuário também não será cadastrado.
- As conversas do chatbot não são tratadas nesta etapa.
- Não há nesta entrega recuperação de senha, verificação de e-mail ou limitação de tentativas de login.
- O cadastro/login depende de `config/config.php` corretamente configurado e das seis tabelas já criadas no banco.
