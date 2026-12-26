# Project brief

## Purpose

A small publisher management system in WooCommerce. The first users publish a yearbook, printed books and a few
e-books. Others are welcome to use the plugin.

## Decisions

- **Two product types.** `book` extends `WC_Product_Simple` and `book_variable` extends `WC_Product_Variable`, because
  the two need different price handling. Both answer `is_type()` for the type they build on, as WooCommerce
  Subscriptions does, so themes and extensions treat them correctly.
- **ISBN lives in WooCommerce's GTIN field.** An empty SKU inherits it.
- **Formats are `pa_format` terms** linked to an ONIX form in the term meta `obm_form`.
- **Fields** are product meta with the prefix `_obm_`. A format inherits from its book when its own field is empty.
- **Nothing invalid is exported.** `OBM_Validator` stops the export instead of leaving gaps in the file.
- **No price without a known VAT rate**, because Bogportalen needs prices without VAT.
- **The ONIX schema is downloaded for tests**, not bundled.

## Bogportalen

Follows "DBK onix in 1.5" (25 June 2026): ONIX 3.1 with reference tags, price type 01 in DKK. `RecordReference` is the
ISBN. DBK fetches covers from the shop, so cover images must be reachable without a bot check.

## Not built

- Upload through Bogportalen's API. It requires a login from DBK.
- Publizon. It uses ONIX 3.0 over FTP with other price types. A few titles are easier to enter in Publizon's own form.
- Audiobooks.
