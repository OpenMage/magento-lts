const test = cy.openmage.test.frontend.customer.address.config;
const frontend = cy.openmage.frontend;
const validation = cy.openmage.validation;

describe('Checks customer address book', () => {
    const customer = frontend.customer.build();
    const address = frontend.address;
    const second = {
        ...address,
        firstname: 'Second',
        street1: '22 Side Street',
        city: 'Albany',
        region: 'New York',
        postcode: '12207',
    };

    beforeEach('Log in the customer', () => {
        frontend.customer.session(customer);
    });

    it('opens the address form while the address book is empty and validates it', () => {
        cy.visit(test.url);
        cy.url().should('include', test.new.url);
        cy.get(test._title).should('include.text', test.new.title);

        // Name fields come prefilled from the account
        cy.get(test.new.__fields.firstname._).clear();
        cy.get(test.new.__fields.lastname._).clear();
        cy.get(test._buttonSubmit).click();
        test.new.required.forEach((field) => {
            const id = test.new.__fields[field]._.replace(/^#/, '');
            cy.get(`#advice-required-entry-${id}`).should('include.text', validation.requiredEntry.error);
        });
        cy.get('#advice-validate-select-region_id').should('exist');
    });

    it('adds, edits and deletes addresses', () => {
        cy.log('First address becomes the default billing and shipping address');
        frontend.customer.addDefaultAddress(address);
        cy.url().should('include', test.url);
        cy.get(test._defaultBilling).should('include.text', address.street1).and('include.text', address.city);
        cy.get(test._defaultShipping).should('include.text', address.street1);

        cy.log('Second address goes to the additional addresses');
        cy.get(test._buttonAdd).click();
        cy.url().should('include', test.new.url);
        frontend.fillAddress(test.new.__fields, second);
        cy.get(test.new.__fields.default_billing._).should('not.be.checked');
        cy.get(test._buttonSubmit).click();
        validation.hasSuccessMessage('The address has been saved.');
        cy.get(test._additional).should('have.length', 1).and('include.text', second.street1).and('include.text', second.region);

        cy.log('Edit the second address');
        cy.get(test._additional).first().contains('a', 'Edit Address').click();
        cy.url().should('include', test.edit.url);
        cy.get(test._title).should('include.text', test.edit.title);
        cy.get(test.new.__fields.city._).should('have.value', second.city).clear().type('Buffalo');
        cy.get(test._buttonSubmit).click();
        validation.hasSuccessMessage('The address has been saved.');
        cy.get(test._additional).first().should('include.text', 'Buffalo');

        cy.log('Delete the second address after confirming');
        cy.on('window:confirm', (text) => {
            expect(text).to.eq('Are you sure you want to delete this address?');
            return true;
        });
        cy.get(test._linkDelete).first().click();
        validation.hasSuccessMessage('The address has been deleted.');
        cy.get(test._additional).should('include.text', 'You have no additional address entries in your address book.');
        cy.get(test._defaultBilling).should('include.text', address.street1);
    });
});
