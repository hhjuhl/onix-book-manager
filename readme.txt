=== ONIX Book Manager for WooCommerce ===
Contributors: hhjuhl
Tags: woocommerce, books, onix, isbn, publishing
Requires at least: 6.8
Tested up to: 7.2
Stable tag: 0.6.1
Requires PHP: 8.0
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Manage books and yearbooks in WooCommerce and export them as ONIX 3.1 for Bogportalen (DBK).

== Description ==

For small publishers that sell their own books in WooCommerce and report them to the Danish book trade.

*   **Two product types.** "Book" has one format. "Book (several formats)" has an ISBN and a price for each format.
*   **Book data.** Contributors with roles, series and ISSN, Thema codes, keywords, language, edition and status.
*   **Reuses your products.** Select existing products and choose "Convert to book". ISBN, author, format, pages and publication date are copied when they can be recognised.
*   **Checks before export.** The export screen shows what each book is missing.
*   **ONIX for Bogportalen.** The file follows DBK's ONIX specification 1.5, with prices without VAT in DKK.

*   **Release plan.** A checklist for forthcoming books, and a list of used and free ISBN numbers.
*   **Contents and press.** Tables of contents, press quotes and a press sheet for each book.
*   **Structured data.** Search engines get author, ISBN, format, series and more. Works with WooCommerce alone, The SEO Framework and Rank Math.
*   **Direct delivery.** Books are sent through DBK's API, and the export screen shows what has changed since.

The plugin does not export e-books to Publizon.

== External services ==

When you press "Send to Bogportalen" or "Test the connection", the plugin contacts bogportalen.dk, run by DBK. It sends your API login, and for delivery the data of the selected books and the publisher's contact details from the settings. Nothing is sent at other times.

== Credits ==

`assets/thema_da.json` is the Danish edition of the Thema subject categories, version 1.6, published by EDItEUR (https://www.editeur.org/151/Thema/). It is EDItEUR's work and not covered by the GPL license of the plugin.

== Installation ==

1.  Upload the `onix-book-manager` folder to `/wp-content/plugins/` and activate the plugin.
2.  Fill in **WooCommerce > Settings > Products > Books and ONIX**.
3.  Convert products in the product list, or add a product of the type **Book**.
4.  Enter the API login from DBK in the settings and test the connection.
5.  Go to **Products > ONIX export**, select books and press **Send to Bogportalen**.

== Frequently Asked Questions ==

= Where do I enter the ISBN? =

On the **Inventory** tab, in the field WooCommerce calls GTIN. The plugin calls it ISBN-13 on books. An empty SKU gets the same number.

= I use my own names for formats. =

Go to **Products > Attributes > Format > Configure terms**, open the format and choose its ONIX format.

= What happens to my data when I delete the plugin? =

The settings are removed. Book data stays on the products.

= What happens while the plugin is deactivated? =

Books with several formats are sold without a choice of format, possibly at the lowest price. Set them to draft first if the plugin will be off for a while. The formats return when the plugin is activated.

== Changelog ==

= 0.6.1 =
*   Names with "(red.)" become editors when products are converted, and editors keep their page in the shop.
*   Structured data links to the author's page.
*   Conversion reuses subtitles from the plugin "Product Subtitle for WooCommerce".

= 0.6.0 =
*   Release plan with a checklist for each book.
*   List of used, reserved and free ISBN numbers.

= 0.5.0 =
*   Table of contents and press quotes on the product page.
*   Press sheet for each book, to print, save as PDF or send as a link.

= 0.4.0 =
*   Structured data for books on product pages, with or without The SEO Framework or Rank Math.
*   Tested with WordPress 7.2, WooCommerce 11.4 and PHP 8.5.

= 0.3.2 =
*   Security: the password for DBK's API can no longer be read through WooCommerce's REST API.
*   Fixes for keywords, product identifiers, copied books, disabled formats and test deliveries.

= 0.3.1 =
*   Fixes for unpublished books on the export screen, changed ISBNs, removed authors, new formats and phones.

= 0.3.0 =
*   Send books directly to Bogportalen and see what has changed since.

= 0.2.0 =
*   ONIX 3.1 export for Bogportalen, a product type for books with one format, conversion of existing products and checks before export.

See CHANGELOG.md for the full history.

== Upgrade Notice ==

= 0.3.2 =
Security fix. Change your API password at DBK if others have had API keys to your shop.

= 0.3.1 =
Fixes several problems in the editor and on the export screen. No action is needed.

= 0.2.0 =
Book data entered with 0.1.x is not carried over.
