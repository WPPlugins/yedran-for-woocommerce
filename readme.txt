=== Yedran for WooCommerce ===
Contributors: yedran
Tags: chat, ai, sales, customer service, live chat
Requires at least: 6.3
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Connects your WooCommerce store to Yedran: a sales chat on every storefront page that answers from your catalogue and orders.

== Description ==

Yedran answers your shoppers in a chat on your store, from your own catalogue, stock and orders, and takes them from their first question to a paid order in your store's own checkout. When it is missing a fact it does not invent one.

This plugin connects your WooCommerce store to your Yedran account:

* **One button to connect.** On the plugin's page, Connect to Yedran opens Yedran with your store's address. You sign in (or create an account) and approve, in WooCommerce's own screen, the API keys Yedran uses to read your store.
* **The chat on every storefront page.** Once connected, Yedran's chat appears on your storefront. A switch on the plugin's page turns it off and on.
* **Logged-in customers are recognised.** When a customer is logged in to your store, your store tells Yedran who they are, signed with a secret only your store and Yedran know, so the chat can answer about their own orders without asking them to prove who they are.
* **Disconnect from either side.** Disconnecting on the plugin's page revokes Yedran's API key, removes the chat and tells Yedran to switch the store off. Switching the store off in Yedran does the same on your store.

A Yedran account is required. The plugin itself has no paid features.

== Installation ==

1. In your WordPress admin, go to Plugins > Add New Plugin > Upload Plugin and upload the plugin's zip file, or copy the `yedran-for-woocommerce` folder to `wp-content/plugins/`.
2. Activate Yedran for WooCommerce. WooCommerce must be installed and active.
3. Go to WooCommerce > Yedran and click Connect to Yedran.
4. Sign in to Yedran, then approve the API keys in WooCommerce's screen. You come back to the plugin's page, now connected.

== Frequently Asked Questions ==

= Does the plugin contact Yedran before I click Connect? =

No. Nothing is sent to Yedran until an administrator clicks Connect to Yedran on the plugin's page.

= Can I hide the chat without disconnecting? =

Yes. Untick "Show the Yedran chat on every storefront page" on the plugin's page and save.

= What happens when I disconnect? =

The chat leaves your storefront, the API key Yedran was given is revoked, the plugin forgets the connection and Yedran is told to switch the store off. Deleting the plugin does the same.

= Can I point the plugin at another Yedran address? =

Yes. Define `YEDRAN_APP_URL` in `wp-config.php` (for example `define( 'YEDRAN_APP_URL', 'https://app.example.com' );`). The plugin then connects to that address and accepts pairing only from it.

== External services ==

This plugin connects your store to Yedran (https://yedran.com), the service that runs the sales chat. It is needed for everything the plugin does. Yedran's Terms of Service: https://yedran.com/terms. Yedran's Privacy Policy: https://yedran.com/privacy.

What is sent to Yedran, and when:

* **When an administrator clicks Connect to Yedran:** the browser opens Yedran (https://app.yedran.com, or the address set in `YEDRAN_APP_URL`) with your store's address. WooCommerce's own key-issuing screen then sends Yedran the REST API keys the administrator approves.
* **While connected:** Yedran reads your products, orders and customers through the WooCommerce REST API with those keys. Yedran sends your store, once, the settings the plugin keeps: your store's id at Yedran, a shared secret, the chat channel and Yedran's addresses.
* **On storefront pages, while connected and the chat is switched on:** the chat's script is loaded in the shopper's browser from Yedran's servers (https://cdn.yedran.com). It is Yedran's own interface, loaded by its address only; the plugin never downloads, stores or runs it from your server. What shoppers type in the chat, and the chat's own session data, go to Yedran.
* **When the chat asks who is logged in:** your store's server sends Yedran the logged-in customer's WooCommerce user id (empty when nobody is logged in), the chat's visitor id and a timestamp, signed with your store's secret. Yedran answers with a short-lived proof for the chat.
* **When you disconnect or delete the plugin:** your store's server sends Yedran your store's id and a timestamp, signed with your store's secret, so Yedran switches the store off.

== Changelog ==

= 1.0.0 =
* Connect to Yedran from the plugin's page, the chat on every storefront page with an on and off switch, logged-in customers recognised, disconnect from either side.
