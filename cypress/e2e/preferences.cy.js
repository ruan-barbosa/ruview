describe('RuView — preferências pessoais', () => {
  it('redireciona visitantes sem login para a tela de entrada', () => {
    cy.visit('/preferencias');
    cy.location('pathname').should('eq', '/login');
    cy.contains('Entre na sua conta para configurar suas preferências.').should('be.visible');
  });

  it('não aceita GET no endpoint de salvamento', () => {
    cy.request({ url: '/preferencias/salvar', failOnStatusCode: false })
      .its('status')
      .should('eq', 405);
  });
});
