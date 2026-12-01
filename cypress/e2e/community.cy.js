describe('RuView — avaliações e resenhas', () => {
  const protectedActions = [
    '/avaliacao/salvar',
    '/avaliacao/excluir',
    '/resenha/salvar',
    '/resenha/excluir',
  ];

  it('não permite abrir ações de avaliação por GET', () => {
    protectedActions.forEach((url) => {
      cy.request({ url, failOnStatusCode: false }).its('status').should('eq', 405);
    });
  });

  it('exige autenticação para salvar ou alterar contribuições', () => {
    protectedActions.forEach((url) => {
      cy.request({
        method: 'POST',
        url,
        body: { tmdb_id: 123, tipo_midia: 'movie' },
        followRedirect: false,
        failOnStatusCode: false,
      }).then((response) => {
        expect(response.status).to.eq(303);
        expect(response.headers.location).to.eq('/login');
      });
    });
  });
});
