const test = cy.openmage.test.frontend.customer.address;

/**
 * Selectors for the address book and the address form
 * @type {{}}
 */
test.config = {
    url: '/customer/address/',
    title: 'Address Book',
    _title: '.page-title h1',
    _form: '#form-validate',
    _buttonSubmit: '#form-validate button[type="submit"]',
    _buttonAdd: '.page-title button[title="Add New Address"]',
    _defaultBilling: '.addresses-primary li.item:contains("Default Billing Address") address',
    _defaultShipping: '.addresses-primary li.item:contains("Default Shipping Address") address',
    _additional: '.addresses-additional li.item',
    _linkDelete: '.addresses-additional a.link-remove',
    new: {
        url: '/customer/address/new/',
        title: 'Add New Address',
        __fields: {
            firstname: { _: '#firstname' },
            lastname: { _: '#lastname' },
            company: { _: '#company' },
            telephone: { _: '#telephone' },
            street1: { _: '#street_1' },
            city: { _: '#city' },
            region: { _: '#region_id' },
            postcode: { _: '#zip' },
            country: { _: '#country' },
            default_billing: { _: '#primary_billing' },
            default_shipping: { _: '#primary_shipping' },
        },
    },
    edit: {
        url: '/customer/address/edit/',
        title: 'Edit Address',
    },
}

/**
 * Fields the address form requires
 * @type {string[]}
 */
test.config.new.required = ['firstname', 'lastname', 'telephone', 'street1', 'city', 'postcode'];
