# Changelog

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and versions follow
[Semantic Versioning](https://semver.org/). Until 1.0.0, a minor version may change stored data or hooks.

## [0.6.1] - 2026-12-28

### Added

- Structured data and the row with editors link to the person's page in the shop.
- Conversion reuses the subtitle from the plugin "Product Subtitle for WooCommerce".

### Fixed

- Conversion took "(red.)" after a name as the last name of an author. The person is now an editor.
- A book disappeared from the person's page when their role was changed from author to editor.

## [0.6.0] - 2026-12-28

### Added

- Release plan under Products. It shows what forthcoming and recent books miss, and whether they are sent to Bogportalen.
  Review copies and legal deposit are ticked off by hand.
- List of used, reserved and free ISBN numbers, and a setting for the publisher's ISBN series.

## [0.5.0] - 2026-12-27

### Added

- Table of contents with authors, shown in a tab on the product page and in the structured data.
- Press quotes with source and link, shown in a tab on the product page.
- Press sheet for each book, to print, save as PDF or send as a link. Drafts can only be opened by editors.
- Setting for the press contact shown on the press sheets.

## [0.4.0] - 2026-12-27

### Added

- Structured data for search engines: books are marked as both product and book, with contributors, publisher, ISBN,
  pages, format, publication date, language, subjects and series. Each of several formats has its own ISBN and price.
  Works with WooCommerce alone, The SEO Framework and Rank Math.

### Changed

- Tested with WordPress 7.2, WooCommerce 11.4 and PHP 8.5.

## [0.3.2] - 2026-12-26

### Security

- The saved password for DBK's API could be read through WooCommerce's REST API with any key that can read settings.

### Fixed

- Deliveries to a test site no longer count as sent to Bogportalen.
- Each keyword is sent on its own, as DBK's specification asks.
- The publisher's customer number is no longer written as the product ID of every book.
- A copied book gets a new SKU from its new ISBN.
- Disabled formats are marked on the export screen, and shoppers no longer see their ISBN.
- Existing data is also reused when "Save attributes" is pressed right after choosing a book type.

### Changed

- PHPStan checks the code together with the tests.
- The source of the Thema list is stated.

## [0.3.1] - 2026-12-26

### Fixed

- Unpublished books are marked on the export screen, and sending asks for confirmation.
- The SKU follows when an ISBN is changed or removed. A SKU of your own is kept.
- An author removed from the book data also disappears from the shop.
- New books with several formats use "Format" for variations without an extra tick.
- The export screen shows all details on phones.
- Choosing a book type in the editor reuses existing data, like "Convert to book" does.
- ISBNs are stored without hyphens, so the same ISBN cannot be used twice.
- A discount code must be a single letter.
- New formats with a known name are linked to an ONIX format at once.
- Problems that do not stop the export are marked with a word and not only a colour, and e-books are not shown as errors.
- The send button shows that sending is in progress and cannot be pressed twice.

### Added

- A message when books go to a test site, and a warning before the plugin is deactivated while books have several formats.
- `Update URI`, so an unrelated plugin on wordpress.org cannot replace this one.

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
