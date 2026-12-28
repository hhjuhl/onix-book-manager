# ONIX Book Manager

WooCommerce-plugin til mindre forlag. Det samler bogdata på varen og eksporterer dem som ONIX 3.1 til
[Bogportalen (DBK)](https://bogportalen.dk).

## Kom i gang

1. Aktivér pluginet, og udfyld **WooCommerce > Indstillinger > Produkter > Bøger og ONIX**.
2. Markér jeres bøger på varelisten, og vælg massehandlingen **Konvertér til bog**.
3. Udfyld resten under fanen **Bogdata**, især den primære Thema-kode.
4. Indtast API-login fra DBK i indstillingerne, og test forbindelsen.
5. Gå til **Produkter > ONIX-eksport**, vælg bøger, og tryk **Send til Bogportalen**.

Årsskrifter og andre serier får serietitel, nummer og ISSN under **Serie eller årsskrift**. Hvert nummer har sit eget ISBN.

DBK modtager kun ONIX via API. **Hent ONIX-fil** er til at se eller kontrollere indholdet.

Adgangskoden kan holdes ude af databasen med en linje i `wp-config.php`:

```php
define( 'OBM_BOGPORTALEN_PASSWORD', '...' );
```

`OBM_BOGPORTALEN_URL` kan på samme måde pege på et testmiljø hos DBK.

Nederst i **Bogdata** kan I skrive indholdsfortegnelse og pressecitater, som vises i faner på varesiden. I boksen **Udgiv**
åbner **Åbn presseark** en side med omslag, fakta, omtale og citater, som kan gemmes som PDF eller sendes som link.
Pressekontakten skrives i indstillingerne.

**Produkter > Udgivelsesplan** viser, hvad kommende bøger mangler, og hvilke ISBN-numre der er ledige. Skriv først jeres
ISBN-serie i indstillingerne. Numre, der er brugt på bøger uden for butikken, reserveres nederst på siden.

Varesiderne får automatisk strukturerede bogdata (schema.org) til søgemaskiner. Det virker sammen med Rank Math,
The SEO Framework eller WooCommerce alene og kræver ingen opsætning.

E-bøger eksporteres ikke til Publizon. Se [PROJECT_BRIEF.md](PROJECT_BRIEF.md).

## Udvikling

Testene kræver PHP, Composer og en tom MySQL-database, som bliver ryddet ved hver kørsel.

```bash
composer install
bin/install-tests.sh
WP_DB_NAME=obm_tests WP_DB_USER=root WP_DB_PASSWORD= composer test
composer lint
composer analyse
```

### Versioner

Pluginet følger [semantisk versionering](https://semver.org/lang/da/): MAJOR.MINOR.PATCH.

- **PATCH** retter fejl.
- **MINOR** tilføjer funktioner. Før 1.0.0 kan den også ændre gemte data.
- **MAJOR** ændrer noget, så brugeren selv skal handle.

`bin/set-version.sh 0.3.0` ændrer nummeret alle steder. Beskriv ændringerne i [CHANGELOG.md](CHANGELOG.md).
En test fejler, hvis numrene ikke stemmer overens.

## Licens

GPLv3 for pluginets egen kode. `assets/thema_da.json` er den danske udgave af Thema 1.6 fra
[EDItEUR](https://www.editeur.org/151/Thema/) og hører under EDItEURs egne vilkår.
