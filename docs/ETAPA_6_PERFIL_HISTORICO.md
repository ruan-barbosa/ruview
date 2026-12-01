# Etapa 6 — Perfil e histórico de atividades

## Requisitos atendidos

**RF-03 — Gerenciamento de perfil**  
A área `/perfil` apresenta nome, e-mail e data de cadastro. O usuário pode atualizar nome e e-mail. Para confirmar a alteração, o sistema exige a senha atual, valida o formato e o limite dos campos e respeita a unicidade do e-mail no banco.

**RF-10 — Histórico de atividades**  
A área `/historico` consolida avaliações, resenhas e títulos adicionados às listas pessoais em ordem cronológica, com paginação e um resumo das quantidades.

## Segurança e privacidade

- As rotas `/perfil` e `/historico` exigem uma sessão autenticada.
- O ID do usuário é obtido exclusivamente da sessão; nenhum `id_usuario` enviado pelo navegador determina a consulta ou atualização.
- A alteração de perfil utiliza POST e token CSRF.
- A alteração de nome/e-mail exige a senha atual da conta.
- O hash de senha é utilizado apenas no Controller para verificação e nunca é enviado à View.
- O histórico consulta somente registros cujo `id_usuario` corresponde ao usuário autenticado ou cujas listas pertencem a ele.
- Os dados apresentados são escapados antes de serem incluídos no HTML.

## Rotas

| Método | Caminho | Descrição |
|---|---|---|
| GET | `/perfil` | Exibe dados da conta e formulário de atualização. |
| POST | `/perfil/atualizar` | Atualiza nome e e-mail com CSRF e confirmação da senha atual. |
| GET | `/historico` | Exibe avaliações, resenhas e itens de listas do usuário autenticado. |
| GET | `/historico?pagina=2` | Abre outra página do histórico. |

## Histórico e TMDB

O histórico utiliza as tabelas `avaliacao`, `resenha`, `lista_pessoal` e `item_lista`. A página busca os detalhes básicos dos títulos no TMDB para apresentar nome, pôster e ano. Os resultados são mantidos em cache durante a requisição para não repetir consultas do mesmo título na mesma página. Se o TMDB estiver indisponível ou um título não for encontrado, o registro de atividade continua visível e a página apresenta um aviso.

## Banco de dados

Nenhuma migração é necessária. A etapa utiliza as colunas existentes de `usuario` (`nome`, `email`, `senha_hash`, `data_cadastro`) e as tabelas de avaliações, resenhas e listas já criadas nas etapas anteriores.

## Testes sugeridos

1. Acessar `/perfil` sem login e confirmar o redirecionamento para `/login`.
2. Acessar `/historico` sem login e confirmar o redirecionamento para `/login`.
3. Entrar em uma conta e conferir nome, e-mail e data de cadastro.
4. Tentar atualizar com senha atual incorreta e confirmar que nada é alterado.
5. Atualizar nome com senha correta e confirmar que o cabeçalho reflete o novo nome.
6. Tentar usar um e-mail já cadastrado em outra conta e confirmar a mensagem de duplicidade.
7. Atualizar o e-mail com senha correta e confirmar que a sessão permanece válida.
8. Criar avaliação, resenha e adicionar títulos às listas; conferir as três atividades no histórico.
9. Entrar com outra conta e confirmar que ela não vê as atividades da primeira conta.
10. Desabilitar temporariamente o acesso ao TMDB e confirmar que a página ainda exibe os registros de atividade.

## Limites desta etapa

Esta etapa não implementa alteração de senha, exclusão de conta, foto de perfil ou preferências de gênero. Esses recursos não fazem parte dos campos de gerenciamento de perfil especificados na ficha atual. A disponibilidade de streaming e as recomendações por IA permanecem em etapas futuras.
