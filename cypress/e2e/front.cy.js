describe('RuView — catálogo como página inicial', () => {
  beforeEach(() => {
    cy.visit('/');
  });

  it('abre diretamente no catálogo com pesquisa e filtros', () => {
    cy.title().should('contain', 'Catálogo de filmes e séries');
    cy.contains('h1', 'Descubra sua').should('be.visible');
    cy.get('form.catalog-home-search[role="search"]').should('be.visible');
    cy.get('.catalog-home-heading .eyebrow').should('not.exist');
    cy.get('.catalog-home-search-icon svg').should('be.visible');
    cy.get('.catalog-home-search button').should('have.text', 'Pesquisar');
    cy.get('#home-catalog-query').should('be.visible');
    cy.get('.catalog-category-tabs').within(() => {
      cy.contains('Todos').should('be.visible');
      cy.contains('Filmes').should('be.visible');
      cy.contains('Séries').should('be.visible');
    });
    cy.get('#home-catalog-genre').should('be.visible').and('contain', 'Todos os gêneros');
  });

  it('permite alternar entre filmes e séries preservando a pesquisa', () => {
    cy.visit('/?tipo=movie&q=matrix');
    cy.get('.catalog-category-tab.is-active').should('contain', 'Filmes');
    cy.get('#home-catalog-query').should('have.value', 'matrix');
    cy.contains('.catalog-category-tab', 'Séries').click();
    cy.location('search').should('contain', 'tipo=tv');
    cy.location('search').should('contain', 'q=matrix');
  });


  it('mantém os botões sem setas decorativas', () => {
    cy.visit('/login');
    cy.get('.auth-card button[type="submit"]').should('have.text', 'Entrar');
    cy.get('body').should('not.contain', '→').and('not.contain', '←').and('not.contain', '↗').and('not.contain', '➤');
  });

  it('mantém disponíveis as páginas institucionais e de busca', () => {
    cy.request('/sobre').its('status').should('eq', 200);
    cy.request('/buscar').its('status').should('eq', 200);
  });

  it('permite navegar até a página Sobre', () => {
    cy.get('nav').contains('Sobre').click();
    cy.location('pathname').should('eq', '/sobre');
    cy.contains('h1', 'Conheça o RuView.').should('be.visible');
    cy.contains('Consultar logos e orientações oficiais do TMDB').should('not.exist');
    cy.contains('Conheça os recursos').should('not.exist');
  });

  it('exibe uma página 404 para endereços inexistentes', () => {
    cy.request({ url: '/rota-inexistente', failOnStatusCode: false })
      .its('status')
      .should('eq', 404);
  });
});
