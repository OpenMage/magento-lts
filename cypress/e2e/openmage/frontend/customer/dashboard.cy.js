const account = cy.openmage.test.frontend.customer.account.config;
const login = cy.openmage.test.frontend.customer.login.config;
const frontend = cy.openmage.frontend;
const tools = cy.openmage.tools;
const validation = cy.openmage.validation;

describe('Checks customer account dashboard', () => {
    const customer = frontend.customer.build({ firstname: 'Dash', lastname: 'Board' });

    beforeEach('Log in the customer', () => {
        frontend.customer.session(customer);
    });

    it('shows the contact information and account navigation', () => {
        cy.visit('/customer/account/');
        cy.get('.page-title h1').should('include.text', 'My Dashboard');
        cy.get('.col-main .box-account').should('include.text', `${customer.firstname} ${customer.lastname}`);
        cy.get('.col-main .box-account').should('include.text', customer.email);

        const links = ['Account Information', 'Address Book', 'My Orders', 'My Wishlist', 'Newsletter Subscriptions'];
        links.forEach((link) => {
            cy.get('.block-account .block-content').should('include.text', link);
        });
    });

    it('subscribes to and unsubscribes from the newsletter', () => {
        cy.visit('/newsletter/manage/');
        cy.get('#subscription').should('not.be.checked').check();
        tools.click('#form-validate button[type="submit"]');
        validation.hasSuccessMessage('The subscription has been saved.');
        cy.get('.col-main .box-account').should('include.text', 'You are currently subscribed to');

        cy.visit('/newsletter/manage/');
        cy.get('#subscription').should('be.checked').uncheck();
        tools.click('#form-validate button[type="submit"]');
        validation.hasSuccessMessage('The subscription has been removed.');
        cy.get('.col-main .box-account').should('include.text', 'You are currently not subscribed to any newsletter.');
    });

    it('changes the name with the current password', () => {
        cy.visit(account.edit.url);
        cy.get('#firstname').should('have.value', customer.firstname).clear().type('Dashing');
        cy.get(account.edit.__fields.current_password._).type(customer.password);
        tools.click(account._buttonSubmit);
        validation.hasSuccessMessage('The account information has been saved.');
        cy.get('.col-main .box-account').should('include.text', `Dashing ${customer.lastname}`);
    });

    it('rejects a wrong current password', () => {
        cy.visit(account.edit.url);
        cy.get(account.edit.__fields.current_password._).type('wr0ng-passw0rd');
        tools.click(account._buttonSubmit);
        validation.hasErrorMessage('Invalid current password');
    });
});

describe('Checks customer password change', () => {
    it('logs in with the new password only', () => {
        const customer = frontend.customer.build();
        const newPassword = 'n3w-veryl0ngpassw0rd';
        frontend.customer.register(customer);

        cy.visit('/customer/account/edit/changepass/1/');
        cy.get('[name="change_password"]').should('be.checked');
        cy.get(account.edit.__fields.current_password._).type(customer.password);
        cy.get(account.edit.__fields.password._).type(newPassword);
        cy.get(account.edit.__fields.confirmation._).type(newPassword);
        tools.click(account._buttonSubmit);
        validation.hasSuccessMessage('The account information has been saved.');

        frontend.customer.logout();

        cy.visit(login.url);
        cy.get(login.__fields.email._).type(customer.email);
        cy.get(login.__fields.password._).type(customer.password);
        cy.get(login._buttonSubmit).click();
        validation.hasErrorMessage('Invalid login or password.');

        frontend.customer.login({ ...customer, password: newPassword });
    });
});
