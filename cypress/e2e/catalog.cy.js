describe('RuView — catálogo TMDB', () => {
  it('exibe a página de busca e os filtros de mídia', () => {
    cy.visit('/buscar');
    cy.title().should('contain', 'Explorar filmes e séries');
    cy.get('form[action="/buscar"][method="get"]').should('exist');
    cy.get('input[name="q"]').should('be.visible').and('have.attr', 'required');
    cy.get('select[name="tipo"]').should('contain', 'Todos').and('contain', 'Filmes').and('contain', 'Séries');
  });

  it('permite navegar do menu para o catálogo', () => {
    cy.visit('/');
    cy.get('nav').contains('Explorar').click();
    cy.location('pathname').should('eq', '/buscar');
  });

  it('recusa detalhes com identificador inválido', () => {
    cy.request({ url: '/titulo?id=0&tipo=movie', failOnStatusCode: false })
      .its('status')
      .should('eq', 404);
  });

  it('recusa tipo de mídia inválido', () => {
    cy.request({ url: '/titulo?id=123&tipo=person', failOnStatusCode: false })
      .its('status')
      .should('eq', 404);
  });
});
