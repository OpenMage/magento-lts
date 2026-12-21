const test = cy.openmage.test.frontend.review;

/**
 * Selectors for the review list and form of a product
 * @type {{}}
 */
test.config = {
    url: (productId) => `/review/product/list/id/${productId}/`,
    _form: '#review-form',
    _buttonSubmit: '#review-form button[type="submit"]',
    __fields: {
        nickname: { _: '#nickname_field' },
        summary: { _: '#summary_field' },
        review: { _: '#review_field' },
    },
}
