# RuView

Plataforma web de descoberta, avaliação e recomendação de filmes e séries.

## Tecnologias

- PHP com PDO
- MariaDB / MySQL
- HTML5, CSS3 e JavaScript
- Bootstrap 5.3.9 via CDN
- Cypress para testes de interface

## Estrutura

```text
ruview/
├── app/
│   ├── controllers/
│   ├── core/
│   ├── models/
│   └── views/
│       ├── errors/
│       ├── home/
│       └── layouts/
├── config/
│   ├── config.example.php
│   └── config.php          # criar localmente; não versionar
├── cypress/
│   └── e2e/
├── database/
├── docs/
├── public/
│   └── assets/css/
├── index.php
├── router.php
└── .htaccess
```

## Executar localmente

1. Tenha PHP 8.0 ou superior com as extensões PDO e pdo_mysql habilitadas.
2. Tenha um servidor MariaDB/MySQL disponível e o banco RuView criado.
3. Copie `config/config.example.php` para `config/config.php`.
4. Preencha host, nome do banco, usuário e senha em `config/config.php`.
5. No terminal, entre na pasta raiz do projeto e execute:

```bash
php -S 127.0.0.1:8000 router.php
```

6. Acesse `http://127.0.0.1:8000`.

O servidor embutido do PHP é destinado ao desenvolvimento local, não à publicação em produção.

## Publicar na InfinityFree

1. Envie o conteúdo da raiz do projeto para a pasta `htdocs` vinculada ao domínio.
2. Mantenha `app`, `config`, `database` e `docs` fora da pasta `public`, conforme a estrutura acima.
3. Envie o `.htaccess` da raiz do projeto. Ele direciona rotas amigáveis para `index.php` e bloqueia acesso HTTP direto às pastas internas.
4. Configure `config/config.php` com os dados MySQL exibidos no painel InfinityFree. O hostname não é `localhost`.
5. Não publique `config/config.php` em repositórios ou pacotes compartilhados.

## Rotas disponíveis nesta primeira etapa

| Método | Caminho | Descrição |
|---|---|---|
| GET | `/` | Página inicial |
| GET | `/inicio` | Página inicial |
| GET | `/sobre` | Apresentação do projeto |

As rotas de cadastro, login e logout foram implementadas na Etapa 2. Catálogo, avaliações, resenhas, listas, preferências e chatbot serão desenvolvidos nas próximas etapas.

## Testes Cypress

Com o servidor PHP local em execução, abra outro terminal na raiz do projeto:

```bash
npm install
npm test
```

Para abrir a interface interativa do Cypress:

```bash
npm run open
```

Os testes atuais verificam a apresentação inicial, a navegação para a página Sobre, a resposta 404 e a apresentação dos formulários de cadastro/login com token CSRF. Os testes que gravam usuários dependem de um banco de testes configurado.

## Autenticação (Etapa 2)

- Cadastro e login usam e-mail.
- Senhas são armazenadas com `password_hash()` e verificadas com `password_verify()`.
- Cadastro e criação das três listas padrão (`FAVORITOS`, `QUERO_ASSISTIR`, `JA_ASSISTIDOS`) ocorrem na mesma transação PDO.
- As listas são criadas pelo PHP, sem trigger, para compatibilidade com a hospedagem gratuita.
- Cadastro, login e logout possuem proteção CSRF.
- Logout é realizado por POST.

Consulte `docs/ETAPA_2_AUTENTICACAO.md` para detalhes.

## Observações

- A página inicial desta etapa é uma apresentação institucional; ela ainda não consulta o TMDB.
- A classe `Database` abre a conexão PDO apenas quando for chamada. A página inicial não depende do banco.
- O cadastro futuro deverá criar o usuário e suas três listas padrão (`FAVORITOS`, `QUERO_ASSISTIR`, `JA_ASSISTIDOS`) dentro de uma única transação, pois a hospedagem gratuita não permite triggers.
- As chaves do TMDB e do provedor de IA deverão permanecer no servidor, fora do JavaScript público.
