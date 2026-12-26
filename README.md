# ONIX Book Manager

WooCommerce-plugin til mindre forlag. Det samler bogdata på varen og eksporterer dem som ONIX 3.1 til
[Bogportalen (DBK)](https://bogportalen.dk).

## Kom i gang

1. Aktivér pluginet, og udfyld **WooCommerce > Indstillinger > Produkter > Bøger og ONIX**.
2. Markér jeres bøger på varelisten, og vælg massehandlingen **Konvertér til bog**.
3. Udfyld resten under fanen **Bogdata**, især den primære Thema-kode.
4. Gå til **Produkter > ONIX-eksport**, vælg bøger, og hent filen.

Årsskrifter og andre serier får serietitel, nummer og ISSN under **Serie eller årsskrift**. Hvert nummer har sit eget ISBN.

Pluginet uploader ikke selv til Bogportalen og eksporterer ikke e-bøger til Publizon. Se [PROJECT_BRIEF.md](PROJECT_BRIEF.md).

## Udvikling

Testene kræver PHP, Composer og en tom MySQL-database, som bliver ryddet ved hver kørsel.

```bash
composer install
bin/install-tests.sh
WP_DB_NAME=obm_tests WP_DB_USER=root WP_DB_PASSWORD= composer test
composer lint
```

### Versioner

Pluginet følger [semantisk versionering](https://semver.org/lang/da/): MAJOR.MINOR.PATCH.

- **PATCH** retter fejl.
- **MINOR** tilføjer funktioner. Før 1.0.0 kan den også ændre gemte data.
- **MAJOR** ændrer noget, så brugeren selv skal handle.

`bin/set-version.sh 0.3.0` ændrer nummeret alle steder. Beskriv ændringerne i [CHANGELOG.md](CHANGELOG.md).
En test fejler, hvis numrene ikke stemmer overens.

## Licens

GPLv3
