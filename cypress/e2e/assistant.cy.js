describe('RuView AI — acesso e segurança básica', () => {
  it('redireciona visitantes sem login para a tela de entrada', () => {
    cy.visit('/assistente');
    cy.location('pathname').should('eq', '/login');
    cy.contains('Entre na sua conta para utilizar o assistente de recomendações.').should('be.visible');
  });

  it('não aceita GET no endpoint que envia mensagens', () => {
    cy.request({ url: '/assistente/enviar', failOnStatusCode: false })
      .its('status')
      .should('eq', 405);
  });

  it('recusa POST sem autenticação', () => {
    cy.request({
      method: 'POST',
      url: '/assistente/enviar',
      headers: { 'Content-Type': 'application/json' },
      body: { message: 'Quero um filme de mistério.' },
      failOnStatusCode: false,
    }).then((response) => {
      expect(response.status).to.eq(401);
      expect(response.body.ok).to.eq(false);
    });
  });
});
