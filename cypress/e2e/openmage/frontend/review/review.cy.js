const test = cy.openmage.test.frontend.review.config;
const frontend = cy.openmage.frontend;
const tools = cy.openmage.tools;
const validation = cy.openmage.validation;

const product = frontend.products.simple2;

describe('Checks product reviews', () => {
    beforeEach('Go to page', () => {
        cy.visit(test.url(product.id));
        cy.get(test._form).should('be.visible');
    });

    it('validates the review form', () => {
        cy.get(test._buttonSubmit).click();
        cy.get('#advice-required-entry-review_field').should('include.text', validation.requiredEntry.error);
        cy.get('#advice-required-entry-summary_field').should('include.text', validation.requiredEntry.error);
        cy.get('#advice-required-entry-nickname_field').should('include.text', validation.requiredEntry.error);
    });

    it('accepts a guest review for moderation and shows it once approved', () => {
        const summary = 'Cypress review ' + Date.now();

        // Every rating (Quality, Value, Price) gets 4 stars
        cy.get('#product-review-table tbody tr').each(($row) => {
            cy.wrap($row).find('input.radio').eq(3).check();
        });
        cy.get(test.__fields.review._).type('Fast and reliable, works as described.');
        cy.get(test.__fields.summary._).type(summary);
        cy.get(test.__fields.nickname._).type('Cypress');
        cy.get(test._buttonSubmit).click();
        validation.hasSuccessMessage('Your review has been accepted for moderation.');

        cy.request(test.url(product.id)).its('body').should('not.include', summary);

        cy.log('Approve the review in the admin');
        cy.openmage.admin.login();
        cy.openmage.admin.goToPage({ _: '#nav-admin-catalog-reviews_ratings-reviews-pending', url: 'catalog_product_review/pending' }, { title: 'Pending Reviews' });
        cy.get('#reviwGrid_filter_title').type(summary + '{enter}');
        cy.get('#reviwGrid_table tbody').contains('td', summary).click();
        cy.url().should('include', 'catalog_product_review/edit');
        cy.get('#status_id').select('Approved');
        tools.click('#save_button');
        validation.hasSuccessMessage('The review has been saved.');

        cy.visit(test.url(product.id));
        cy.get('#customer-reviews').should('include.text', summary).and('include.text', 'Cypress');
    });
});
