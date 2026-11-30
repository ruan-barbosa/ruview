describe('RuView — telas de autenticação', () => {
  it('exibe o formulário de criação de conta com token CSRF', () => {
    cy.visit('/cadastro');
    cy.title().should('contain', 'Criar conta');
    cy.contains('h1', 'Crie sua conta.').should('be.visible');
    cy.get('form[action="/cadastro"][method="post"]').should('exist');
    cy.get('input[name="nome"]').should('be.visible').and('have.attr', 'required');
    cy.get('input[name="email"]').should('be.visible').and('have.attr', 'type', 'email');
    cy.get('input[name="senha"]').should('have.attr', 'minlength', '8');
    cy.get('input[name="_csrf"]').invoke('val').should('have.length.greaterThan', 20);
  });

  it('exibe o formulário de login com token CSRF', () => {
    cy.visit('/login');
    cy.title().should('contain', 'Entrar');
    cy.contains('h1', 'Entre na sua conta.').should('be.visible');
    cy.get('form[action="/login"][method="post"]').should('exist');
    cy.get('input[name="email"]').should('be.visible').and('have.attr', 'autocomplete', 'username');
    cy.get('input[name="senha"]').should('be.visible').and('have.attr', 'type', 'password');
    cy.get('input[name="_csrf"]').invoke('val').should('have.length.greaterThan', 20);
  });

  it('permite alternar entre login e cadastro', () => {
    cy.visit('/login');
    cy.contains('a', 'Cadastre-se').click();
    cy.location('pathname').should('eq', '/cadastro');
    cy.contains('a', 'Entre por aqui').click();
    cy.location('pathname').should('eq', '/login');
  });
});


describe('RuView — métodos das rotas de autenticação', () => {
  it('não permite logout por GET', () => {
    cy.request({ url: '/logout', failOnStatusCode: false })
      .its('status')
      .should('eq', 405);
  });
});
