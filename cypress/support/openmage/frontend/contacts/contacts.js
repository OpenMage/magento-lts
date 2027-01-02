const test = cy.openmage.test.frontend.contacts;

/**
 * Selectors for the contact form
 * @type {{}}
 */
test.config = {
    url: '/contacts/',
    title: 'Contact Us',
    _title: '.page-title h1',
    _buttonSubmit: '#contactForm button[type="submit"]',
    __fields: {
        name: { _: '#contactForm #name' },
        email: { _: '#contactForm #email' },
        comment: { _: '#contactForm #comment' },
    },
}
