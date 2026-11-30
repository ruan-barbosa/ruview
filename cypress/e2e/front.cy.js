describe('RuView — página inicial', () => {
  beforeEach(() => {
    cy.visit('/');
  });

  it('exibe a identidade e a apresentação do RuView', () => {
    cy.title().should('contain', 'RuView');
    cy.contains('h1', 'Histórias que ficam.').should('be.visible');
  });

  it('apresenta os principais recursos da plataforma', () => {
    cy.get('#recursos').within(() => {
      cy.contains('Explore novos títulos').should('be.visible');
      cy.contains('Compartilhe sua opinião').should('be.visible');
      cy.contains('Monte suas listas').should('be.visible');
      cy.contains('Encontre sugestões com IA').should('be.visible');
    });
  });

  it('permite navegar até a página Sobre', () => {
    cy.get('nav').contains('Sobre').click();
    cy.location('pathname').should('eq', '/sobre');
    cy.contains('h1', 'Conheça o RuView.').should('be.visible');
  });

  it('exibe uma página 404 para endereços inexistentes', () => {
    cy.request({ url: '/rota-inexistente', failOnStatusCode: false })
      .its('status')
      .should('eq', 404);
  });
});
