const test = cy.openmage.test.frontend.customer.login;

/**
 * Selectors for the customer login, forgot password and logout pages
 * @type {{}}
 */
test.config = {
    url: '/customer/account/login/',
    title: 'Login or Create an Account',
    _title: '.page-title h1',
    _buttonSubmit: '#login-form #send2',
    __fields: {
        email: { _: '#login-form #email' },
        password: { _: '#login-form #pass' },
    },
    forgotPassword: {
        url: '/customer/account/forgotpassword/',
        title: 'Forgot Your Password?',
        _buttonSubmit: '#form-validate button[type="submit"]',
        __fields: {
            email: { _: '#email_address' },
        },
    },
    logout: {
        url: '/customer/account/logoutSuccess/',
        title: 'You are now logged out',
    },
}
