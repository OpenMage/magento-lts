const test = cy.openmage.test.frontend.catalogsearch.result;

/**
 * Selectors for the quick search form and the search results page
 * @type {{}}
 */
test.config = {
    url: '/catalogsearch/result/',
    _title: '.page-title h1',
    _input: '#search_mini_form #search',
    _buttonSubmit: '#search_mini_form button[type="submit"]',
    _products: '.category-products .products-grid > li.item, .category-products .products-list > li.item',
    _productName: '.product-name a',
    _noResults: '.col-main .note-msg',
    _sortBy: '.toolbar .sort-by select',
    _layered: '#narrow-by-list',
}
