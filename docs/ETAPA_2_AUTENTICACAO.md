# RuView — Etapa 2: autenticação

## Funcionalidades implementadas

- Cadastro de usuário com nome, e-mail e senha.
- Login utilizando e-mail e senha.
- Logout por requisição POST.
- Hash de senha com `password_hash()` e validação com `password_verify()`.
- Regeneração do identificador da sessão após autenticação e logout.
- Cookie de sessão com `HttpOnly`, `SameSite=Lax` e `Secure` quando HTTPS estiver ativo.
- Proteção CSRF nos formulários de cadastro, login e logout.
- Mensagens de sucesso e validação sem expor erros internos do banco.
- E-mail normalizado para minúsculas e protegido por unicidade no banco.
- Criação das três listas padrão no cadastro, dentro da mesma transação do usuário.
- Navegação adaptada ao estado de autenticação.

## Rotas

| Método | Caminho | Ação |
|---|---|---|
| GET | `/cadastro` | Exibe formulário de cadastro |
| POST | `/cadastro` | Valida e cria usuário + listas padrão |
| GET | `/login` | Exibe formulário de login |
| POST | `/login` | Autentica usuário |
| POST | `/logout` | Encerra sessão |

## Regras usadas no cadastro

- Nome obrigatório, com até 120 caracteres.
- E-mail válido, com até 254 caracteres e normalizado para minúsculas.
- Senha com pelo menos 8 caracteres e até 72 bytes.
- Confirmação de senha obrigatória.
- A senha nunca é salva em texto puro.
- O banco impede e-mails duplicados.
- O cadastro cria `FAVORITOS`, `QUERO_ASSISTIR` e `JA_ASSISTIDOS` dentro da mesma transação. Se a criação das listas falhar, o cadastro inteiro sofre rollback.

## Arquivos adicionados/alterados

- `app/core/Session.php` (novo)
- `app/core/Router.php` (GET/POST e respostas 404/405)
- `app/core/Controller.php` (dados compartilhados com o layout)
- `app/models/Usuario.php` (novo)
- `app/models/ListaPessoal.php` (novo)
- `app/controllers/AuthController.php` (novo)
- `app/views/auth/register.php` (novo)
- `app/views/auth/login.php` (novo)
- `app/views/layouts/main.php` (links e botão de logout)
- `public/index.php` (registro das rotas)
- `public/assets/css/app.css` (estilos dos formulários)
- `cypress/e2e/auth.cy.js` (testes de interface)

## Testes

Os testes Cypress adicionados verificam a apresentação dos formulários, campos obrigatórios, tokens CSRF e navegação entre login e cadastro.

Os testes de cadastro/login com persistência precisam ser executados com um banco MariaDB/MySQL acessível e as credenciais corretas em `config/config.php`.

## Aplicação na InfinityFree

Envie os arquivos alterados para a mesma estrutura de pastas já utilizada na hospedagem. Preserve `config/config.php`, pois ele contém as credenciais próprias do ambiente e não faz parte desta atualização.

O plano gratuito não permite criar triggers. Por isso, o controller insere o usuário e as três listas com uma única transação PDO.

## Segurança e observações

- Não versionar nem compartilhar `config/config.php`.
- O formulário de logout usa POST e token CSRF.
- As operações de dados privados futuras também deverão validar no backend se o registro pertence ao usuário autenticado.
- Esta etapa não implementa recuperação de senha, verificação de e-mail, limitação de tentativas de login ou perfil editável; esses recursos não fazem parte desta entrega.
