describe('RuView — perfil e histórico', () => {
  it('redireciona visitantes sem login ao tentar abrir o perfil', () => {
    cy.visit('/perfil');
    cy.location('pathname').should('eq', '/login');
    cy.contains('Entre na sua conta para acessar seu perfil.').should('be.visible');
  });

  it('redireciona visitantes sem login ao tentar abrir o histórico', () => {
    cy.visit('/historico');
    cy.location('pathname').should('eq', '/login');
    cy.contains('Entre na sua conta para consultar seu histórico.').should('be.visible');
  });

  it('não permite atualizar o perfil por GET', () => {
    cy.request({ url: '/perfil/atualizar', failOnStatusCode: false })
      .its('status')
      .should('eq', 405);
  });

  it('não permite consultar rotas de ação por método incorreto', () => {
    cy.request({ method: 'POST', url: '/perfil', failOnStatusCode: false })
      .its('status')
      .should('eq', 405);
  });
});
