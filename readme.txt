=== KueskiPay Gateway ===
Contributors: Kueski 
Tags: woocommerce, kueski, ecommerce, e-commerce, payment, payment gateway
Requires at least: 6.0
Tested up to: 6.5
Requires PHP: 7.4
Stable tag: 2.2.1
License: GPLv2
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add Kueski gateway to buy now and pay later on your store.

== Description ==

Choose how many fortnights to pay with Kueski Pay

== Requirements ==

* WordPress 6.0 or newer.
* WooCommerce 7.6 or newer.
* PHP 7.4 or newer is recommended.

== External Services ==

1. **Payment Gateway API**:
    - **Service Name**: Kueski Pay API
    - ** Description**: This API is used to create and manage payment orders.
    - **Usage**: The plugin sends order details to the Kueski Pay API to create an order an redirects the user to a payment page.
    - **Service URL (Production)**: https://woocommerce-middleware-go.production-pay.kueski.com
    - **Service URL (Staging)**: https://woocommerce-middleware-go.staging-pay.kueski.codes

2. **Promotional Widget**:
    - **Service Name**: CDN for Promotional Widget
    - **Description**: This CDN hosts a JavaScript file that displays a promotional widget.
    - **Usage**: The plugin loads a JavaScript file from this CDN to display a promotional widget in product and cart pages.
    - **CDN URL (Production)**: https://cdn.kueskipay.com
    - **CDN URL (Staging)**: https://sandbox-cdn.kueskipay.com