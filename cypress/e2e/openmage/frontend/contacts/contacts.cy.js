const test = cy.openmage.test.frontend.contacts.config;
const validation = cy.openmage.validation;

describe('Checks contact form', () => {
    beforeEach('Go to page', () => {
        cy.visit(test.url);
    });

    it('shows the form', () => {
        cy.get(test._title).should('include.text', test.title);
    });

    it('validates required fields and the email address', () => {
        cy.get(test._buttonSubmit).click();
        ['name', 'email', 'comment'].forEach((field) => {
            cy.get(`#advice-required-entry-${field}`).should('include.text', validation.requiredEntry.error);
        });

        // Passes the browser's own email check, fails the storefront validation that requires a domain with a dot
        cy.get(test.__fields.email._).type('john@localhost');
        cy.get(test._buttonSubmit).click();
        cy.get('#advice-validate-email-email').should('include.text', 'Please enter a valid email address.');
    });

    it('submits the inquiry', () => {
        cy.get(test.__fields.name._).type('John Doe');
        cy.get(test.__fields.email._).type(cy.openmage.utils.generateRandomEmail());
        cy.get(test.__fields.comment._).type('Do you ship to Canada?');
        cy.get(test._buttonSubmit).click();
        validation.hasSuccessMessage('Your inquiry was submitted and will be responded to as soon as possible. Thank you for contacting us.');
    });
});
