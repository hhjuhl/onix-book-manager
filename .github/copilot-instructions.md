# ONIX Book Manager - instructions for coding agents

Read [PROJECT_BRIEF.md](../PROJECT_BRIEF.md) first. It explains the decisions behind the code.

## Structure

- `onix-book-manager.php`: constants and loading. Admin classes load only in the admin.
- `includes/class-wc-product-book*.php`: the two product types. `OBM_Product_Types` registers them.
- `OBM_Book`: read access to one edition, including inheritance and price without VAT.
- `OBM_Validator`: what stops an export and what only gives a warning.
- `OBM_Onix_Bogportalen`: writes the XML. `OBM_Export`: screen, delivery and download.
- `OBM_Bogportalen_Api`: DBK's API. Tests simulate it with `pre_http_request`; never call the real one from tests.
- `OBM_Product_Editor`: fields and saving. `OBM_Converter`: conversion of existing products.
- `OBM_Setup`: attributes and format terms. `OBM_Settings`: settings. `OBM_Frontend`: rows in the shop. `OBM_Schema`: structured data. `OBM_Content_Editor`: contents and press
  quotes in the editor. `OBM_Press_Sheet`: the press sheet. `OBM_Plan`:
  release plan. `OBM_Isbn_List`: used, reserved and free ISBN numbers.
- `OBM_Codes` and `OBM_Thema`: code lists. `OBM_Identifier`: ISBN and ISSN.

## Adding a field

1. Add it to `OBM_Product_Editor::fields()`, and to `FORMAT_FIELDS` if formats can differ.
2. Read it with `OBM_Book::get()` and write it in `OBM_Onix_Bogportalen`, in the order the schema requires.
3. Add a rule to `OBM_Validator` if the specification requires it, and extend the tests.

## Rules

- Rely on WooCommerce first and WordPress second. Prefix classes with `OBM_`, no namespaces.
- Check nonce and capability in every handler. Escape on output.
- Text domain `onix-book-manager`. Update the Danish translation in `languages/`.
- `composer lint`, `composer analyse` and `composer test` must pass.
- Semantic versioning: use `bin/set-version.sh` and describe changes in `CHANGELOG.md`.
