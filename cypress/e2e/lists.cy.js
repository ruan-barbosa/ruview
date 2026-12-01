describe('RuView — listas pessoais', () => {
  const protectedActions = ['/listas/adicionar', '/listas/remover'];
  const validTitle = {
    tmdb_id: 550,
    tipo_midia: 'movie',
    categoria: 'favoritos',
    retorno: 'titulo',
  };

  it('redireciona visitantes sem login para a tela de entrada', () => {
    cy.visit('/minhas-listas');
    cy.location('pathname').should('eq', '/login');
    cy.contains('Entre na sua conta.').should('be.visible');
  });

  it('não permite abrir ações de listas por GET', () => {
    protectedActions.forEach((url) => {
      cy.request({ url, failOnStatusCode: false })
        .its('status')
        .should('eq', 405);
    });
  });

  it('exige autenticação para adicionar ou remover títulos', () => {
    protectedActions.forEach((url) => {
      cy.request({
        method: 'POST',
        url,
        body: validTitle,
        followRedirect: false,
        failOnStatusCode: false,
      }).then((response) => {
        expect(response.status).to.eq(303);
        expect(response.headers.location).to.eq('/login');
      });
    });
  });
});
