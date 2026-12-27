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
ISBN. The product identifiers are only the EAN and ISBN: DBK's example also has a "FondenDBK ID" for the product, which the
plugin does not know. DBK fetches covers from the shop, so cover images must be reachable without a bot check.

DBK receives ONIX only through its API. DBK's guide says to deliver to `/onix/document/export/v3.1`, but DBK's own Postman
collection fetches data from that address and delivers to `/onix/document/import/v3.1/file`. The plugin follows the
collection. **This has not been tried with a real login.** A send counts as received when DBK answers 2xx; the
documentation does not say whether DBK reports errors in single books later.

## Not built

- Publizon. Publishers can deliver ONIX 3.0 through PubHub's Ingestion API (https://docs.pubhub.dk/), and FTP is being phased
  out. PubHub itself is to be replaced by a new platform, so ask Publizon which API to build for. A few titles are easier to
  enter in Publizon's own form.
- Audiobooks.
