const test = cy.openmage.test.frontend.catalogsearch.result.config;

describe('Checks quick search', () => {
    beforeEach('Go to page', () => {
        cy.visit('/');
    });

    it('requires a search term', () => {
        cy.get(test._buttonSubmit).click({ force: true });
        cy.url().should('not.include', test.url);

        cy.log('An empty query sent anyway redirects back');
        cy.request({ url: test.url + '?q=', followRedirect: false }).its('status').should('eq', 302);
    });

    it('finds products by name', () => {
        cy.get(test._input).type('shirt{enter}', { force: true });
        cy.url().should('include', test.url).and('include', 'q=shirt');
        cy.get(test._title).should('include.text', "Search results for 'shirt'");
        cy.get(test._products).should('have.length.greaterThan', 0);
        cy.get(test._products).find(test._productName).should('contain.text', 'Plaid Cotton Shirt');
    });

    it('shows a message without results', () => {
        cy.get(test._input).type('xyzzyplughnothing{enter}', { force: true });
        cy.get(test._noResults).should('include.text', 'Your search returns no results.');
    });

    it('sorts the results by price', () => {
        cy.visit(test.url + '?q=shirt&order=price&dir=asc');
        cy.get(test._sortBy).find('option:selected').should('include.text', 'Price');

        const prices = [];
        cy.get(test._products).find('.price-box .price:last').each(($price) => {
            prices.push(parseFloat($price.text().replace(/[^0-9.]/g, '')));
        }).then(() => {
            expect(prices.length).to.be.greaterThan(1);
            expect(prices).to.deep.equal([...prices].sort((a, b) => a - b));
        });
    });
});

describe('Checks category layered navigation', () => {
    it('filters by color and clears the filter', () => {
        cy.visit('/men/shirts.html');
        cy.get(test._products).its('length').then((all) => {
            cy.get(test._layered).contains('dt', 'Color').next('dd').find('a.swatch-link:has(img[title="Red"])').click();
            cy.url().should('include', 'color=');
            cy.get('.block-layered-nav .currently').should('include.text', 'Color').find('img[title="Red"]').should('exist');
            cy.get(test._products).its('length').should('be.lessThan', all);

            cy.get('.block-layered-nav .actions a').contains('Clear All').click();
            cy.get('.block-layered-nav .currently').should('not.exist');
            cy.get(test._products).should('have.length', all);
        });
    });
});
