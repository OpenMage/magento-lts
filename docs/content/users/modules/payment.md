---
title: Payment
tags:
- Modules
---

# Payment modules

## `empiricompany/openmage-paypal-pay-later-banner-info`
Render PayPal Pay Later Messages in product page and cart page for Magento 1 / OpenMage

- GitHub [repository](https://github.com/empiricompany/openmage-paypal-pay-later-banner-info)

```bash
composer require empiricompany/openmage-paypal-pay-later-banner-info
```

## `justinbeaty/module-gene-braintree`

OpenMage compatible fork of Gene_Braintree module.

This module has been updated to use the 6.x.x version of the Braintree PHP library [^3].

!!! warning ""

    No composer install via packagist.org available. [^2]

!!! tip ""

    Add this repository to your composer.json.

## `hipay/hipay-fullservice-sdk-magento1`

The HiPay Enterprise extension for Magento v1 is a library that allows you to accept payments in your Magento online shop by leveraging the HiPay Enterprise payment platform.  [^4]

## `mollie/Magento`

`iDEAL`, `Creditcard`, `Bancontact`/`Mister Cash`, `SOFORT`, `Bank transfer`, `Bitcoin`, `PayPal` & `paysafecard` for Magento [https://www.mollie.com/](https://www.mollie.com/).

#### Install [^5]
```bash
composer require mollie/magento
```

## `rvelhote/opennode-magento`

Magento 1.9 Plugin for OpenNode Bitcoin Payment Gateway

The module was only tested with the default theme and one-page checkout.

!!! warning ""

    No composer install via packagist.org available. [^6]

## `77pay/openmage-payment`

Accept one-time cryptocurrency payments through 77 Pay hosted checkout. Supported assets include BTC, ETH and USDT, with networks including Bitcoin, Ethereum and TRON. Processing fees range from 0.3% to 1%. Automatic conversion to stablecoins is available. Tested with the standard checkout on OpenMage 20.19.6. Requires a 77 Pay merchant account and PHP 8.1 or later.

- [Installation and configuration](https://github.com/77pay/openmage-payment#installation)
- [Packagist](https://packagist.org/packages/77pay/openmage-payment)

```bash
composer require 77pay/openmage-payment
```

[^2]: [https://github.com/justinbeaty/module-gene-braintree](https://github.com/justinbeaty/module-gene-braintree)
[^3]: [https://github.com/braintree/braintree_php](https://github.com/braintree/braintree_php)
[^4]: [https://github.com/hipay/hipay-fullservice-sdk-magento1](https://github.com/hipay/hipay-fullservice-sdk-magento1)
[^5]: [https://github.com/mollie/Magento](https://github.com/mollie/Magento)
[^6]: [https://github.com/rvelhote/opennode-magento](https://github.com/rvelhote/opennode-magento)
