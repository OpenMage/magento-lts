const test = cy.openmage.test.frontend.customer.login.config;
const frontend = cy.openmage.frontend;
const validation = cy.openmage.validation;

describe('Checks customer login and logout', () => {
    const customer = frontend.customer.build();

    before('Create the customer', () => {
        frontend.customer.register(customer);
        cy.clearAllCookies();
    });

    beforeEach('Go to page', () => {
        cy.visit(test.url);
    });

    it('shows the login page', () => {
        cy.get(test._title).should('include.text', test.title);
        cy.get('#login-form input[name="form_key"]').should('exist');
    });

    it('validates required fields before submitting', () => {
        cy.get(test._buttonSubmit).click();
        cy.get('#advice-required-entry-email').should('include.text', validation.requiredEntry.error);
        cy.get('#advice-required-entry-pass').should('include.text', validation.requiredEntry.error);
        cy.url().should('include', test.url);
    });

    it('rejects a wrong password and an unknown email', () => {
        cy.get(test.__fields.email._).type(customer.email);
        cy.get(test.__fields.password._).type('wr0ng-passw0rd');
        cy.get(test._buttonSubmit).click();
        validation.hasErrorMessage('Invalid login or password.');

        cy.get(test.__fields.email._).clear().type(cy.openmage.utils.generateRandomEmail());
        cy.get(test.__fields.password._).clear().type(customer.password);
        cy.get(test._buttonSubmit).click();
        validation.hasErrorMessage('Invalid login or password.');
        cy.request({ url: '/customer/account/', followRedirect: false }).its('status').should('eq', 302);
    });

    it('logs in to the dashboard and logs out', () => {
        frontend.customer.login(customer);
        cy.get('.col-main .dashboard .hello').should('include.text', `${customer.firstname} ${customer.lastname}`);
        cy.get('.col-main .dashboard').should('include.text', customer.email);

        frontend.customer.logout();
        cy.get(test._title).should('include.text', test.logout.title);
        cy.request({ url: '/customer/account/', followRedirect: false }).its('status').should('eq', 302);
    });

    it('sends a guest to the login page and back to the requested page after login', () => {
        cy.visit('/sales/order/history/');
        cy.url().should('include', test.url);

        cy.get(test.__fields.email._).type(customer.email);
        cy.get(test.__fields.password._).type(customer.password);
        cy.get(test._buttonSubmit).click();
        cy.url().should('include', '/sales/order/history/');
        cy.get(test._title).should('include.text', 'My Orders');
    });
});

describe('Checks forgot password', () => {
    const forgot = test.forgotPassword;

    beforeEach('Go to page', () => {
        cy.visit(test.url);
        cy.get('#login-form a[href*="forgotpassword"]').click();
        cy.url().should('include', forgot.url);
        cy.get(test._title).should('include.text', forgot.title);
    });

    it('validates the email address before submitting', () => {
        cy.get(forgot._buttonSubmit).click();
        cy.get('#advice-required-entry-email_address').should('include.text', validation.requiredEntry.error);

        // Passes the browser's own email check, fails the storefront validation that requires a domain with a dot
        cy.get(forgot.__fields.email._).type('john@localhost');
        cy.get(forgot._buttonSubmit).click();
        cy.get('#advice-validate-email-email_address').should('include.text', 'Please enter a valid email address.');
    });

    it('confirms the request without telling whether the account exists', () => {
        const email = cy.openmage.utils.generateRandomEmail();
        cy.get(forgot.__fields.email._).type(email);
        cy.get(forgot._buttonSubmit).click();
        cy.url().should('include', test.url);
        validation.hasSuccessMessage(`If there is an account associated with ${email} you will receive an email with a link to reset your password.`);
    });
});
