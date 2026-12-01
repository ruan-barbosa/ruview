# Como aplicar a Etapa 6

1. Faça uma cópia de segurança da pasta atual do RuView.
2. Extraia o pacote da Etapa 6 na raiz do projeto, permitindo substituir os arquivos indicados.
3. Preserve seu `config/config.php`; ele não faz parte deste pacote e contém as configurações privadas do ambiente.
4. Não importe novamente `database/script_ruview.sql` e não execute migração: nenhuma alteração no banco é necessária.
5. Inicie o servidor local conforme o README.
6. Teste `/perfil` e `/historico` com uma conta cadastrada.
7. Confira a edição de nome/e-mail, a senha atual obrigatória e a mensagem para e-mail duplicado.
8. Confira o histórico com avaliações, resenhas e itens nas três listas.
9. Teste o comportamento quando o TMDB não responder. Os registros do banco devem continuar aparecendo.
10. Somente depois dos testes, prepare o commit e publique a etapa.

## Arquivos desta atualização

- `app/models/Usuario.php`
- `app/models/HistoricoAtividades.php`
- `app/controllers/PerfilController.php`
- `app/controllers/HistoricoController.php`
- `app/views/account/profile.php`
- `app/views/account/history.php`
- `app/views/layouts/main.php`
- `public/index.php`
- `public/assets/css/app.css`
- `cypress/e2e/account.cy.js`
- `README.md`

O pacote não inclui `.git/`, `node_modules/` nem `config/config.php`.
