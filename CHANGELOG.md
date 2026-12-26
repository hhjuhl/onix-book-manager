# Changelog

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and versions follow
[Semantic Versioning](https://semver.org/). Until 1.0.0, a minor version may change stored data or hooks.

## [0.3.0] - 2026-12-26

### Added

- Send books directly to Bogportalen through DBK's API, which is the only delivery method DBK documents.
- Settings for the API username and password, with a button that tests the connection. The password can be set
  with the constant `OBM_BOGPORTALEN_PASSWORD` instead, and `OBM_BOGPORTALEN_URL` can point to a test site.
- The export screen shows when each book was last sent and whether it has changed since.

## [0.2.0] - 2026-12-26

### Added

- Export screen under Products that lists what each book is missing and downloads ONIX 3.1 following
  DBK's specification 1.5 for Bogportalen.
- Two product types: "Book" for one format and "Book (several formats)" with an ISBN and price per format.
- Bulk action "Convert to book" that reuses ISBN, author, format, pages and publication date from existing products.
- Contributors with roles, series title, number and ISSN, subtitle, a separate title for bookshops, language,
  several Thema codes, keywords, product status and discount code.
- Settings under WooCommerce > Settings > Products > Books and ONIX.
- Prices without VAT, calculated from the regular price.
- Automated tests, including validation against the official ONIX 3.1 schema.

### Changed

- The ISBN is stored in WooCommerce's own GTIN field and copied to an empty SKU.
- Formats are linked to ONIX codes on the attribute term, so they can have any name.

### Removed

- The old metadata fields (`_isbn_value`, `_book_*`). Version 0.1.1 was never used in production.

### Fixed

- Books with several formats had no format selector and were exported as one product without a price.
- The full export did not produce a file.
- Exported files were not valid ONIX.
- A download link worked without a security token.

## [0.1.1]

- Split the product class into separate classes and add the first tests.

## [0.1.0]

- Initial release.
