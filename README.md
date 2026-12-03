# Viva Events

Importerar evenemang från CBIS (Citybreak) till posttypen `viva_event` och visar dem med
Municipios Blade-komponenter. Strukturen följer Helsingborg/Municipio-pluginen (t.ex. `job-listings`).

## Kom igång
1. Aktivera pluginet (kräver Municipio och ACF Pro).
2. **Evenemang → Inställningar**: ange API-nyckel (och ev. API-url), välj kategorier, spara.
3. Klicka **Testa anslutning** och sedan **Importera nu**.
4. Importen körs därefter automatiskt varje natt kl. 03:00 (`Config::CRON_TIME`).

API-url och nyckel kan sättas i `wp-config.php` – fälten i admin låses då:
```php
define('VIVA_EVENTS_API_KEY', '...');
define('VIVA_EVENTS_API_URL', 'https://cbis-rest-api.citybreak.com/v1/api/product/');
```

## Struktur
```
viva-events.php            Header, konstanter, autoload, bootstrap
source/php/
  Config.php               ALLA slugs, meta-nycklar, fältnycklar, cron-tid – ändra här
  App.php                  Posttyp, taxonomi, view path, startar övriga klasser
  Controller.php           Data till singelmallen ($vivaEvent, $vivaEventLang), arkivsortering
  Entity/                  Generiska wrappers för posttyp och taxonomi
  Admin/Settings.php       Inställningssidan (ACF options page) + knappar och importlogg
  Api/Client.php           HTTP mot CBIS (request-body kan filtreras)
  Api/Mapper.php           CBIS-produkt → normaliserad array. Attribut-id:n som konstanter
  Cron/Import.php          Importflödet: hämta, spara, avpublicera, logga
  Helper/EventData.php     Läser ett evenemang för vy och JSON-LD (datumformat m.m.)
  Helper/Image.php         Laddar ner CBIS-bilder till mediabiblioteket
  Helper/JsonLd.php        schema.org Event i <head>
  Helper/Options.php       Läser inställningar (konstant > admin)
  AcfFields/{php,json}/    ACF-fältgrupper (event + settings)
views/
  single-viva_event.blade.php   Singelsida (utgår från Municipios single-schema-event)
  partials/viva-event/          Ett kort/en del per fil
languages/                 viva-events-sv_SE.po/.mo (strängar i koden är på engelska)
```

## Vanliga justeringar
**Lägga till ett nytt CBIS-fält** (t.ex. vägbeskrivning, attribut 103):
1. `Api/Mapper.php`: lägg till `ATTR_DIRECTIONS = 103` och en rad i `map()` (t.ex. `'directions' => ...`).
2. Lägg till ACF-fältet i `AcfFields/php/event.php` (eller i ACF-gränssnittet – JSON/PHP exporteras automatiskt
   via AcfExportManager) och nyckeln i `Config::EVENT_FIELDS` med samma namn som i `map()`.
   `Cron/Import.php` sparar då fältet automatiskt.
3. `Helper/EventData.php`: läs fältet, och visa det i en partial i `views/partials/viva-event/`.

Tillgänglighetsattribut (Boolean, visas när värdet är `True`) läggs till i `Mapper::ATTR_ACCESSIBILITY`.
Attribut-id:n skiljer sig mellan CBIS-konton – kontrollera API-svaret när kontot byts.

Alternativt utan att röra pluginets klasser: filtret `VivaEvents/Api/Mapper/event` och actionen
`VivaEvents/Cron/Import/saved`.

**Ändra singelsidans layout**: `views/single-viva_event.blade.php` och partials. Data finns i `$vivaEvent`
(se `Helper/EventData::get()`), etiketter i `$vivaEventLang` (`Controller.php`).

**Ändra arkivkortet**: `views/partials/viva-event/archive-card.blade.php` (kortet i evenemangsarkivet, med
badgen "Finns fler tillfällen" när evenemanget har fler än ett kommande tillfälle). Det ersätter Municipios
PostsList-kort via `views/post/card.blade.php`, som bara aktiveras på evenemangsarkivet/kategorisidor och vid
asynkron laddning av arkivet (REST `municipio/v1/posts-list/render`). Andra posttyper får
`partials/viva-event/default-card.blade.php` – en kopia av Municipios kort som behöver hållas i synk vid
uppdatering av temat. Obs: Municipio prependar vyvägarna en i taget, så den *sista* vägen i
`Municipio/viewPaths` vinner – därför läggs pluginets väg till efter PostsList (se `App.php`).

**Ändra översättningar**: redigera `languages/viva-events-sv_SE.po` och kör
`msgfmt -o languages/viva-events-sv_SE.mo languages/viva-events-sv_SE.po`.
Nya strängar: `wp i18n make-pot . languages/viva-events.pot --domain=viva-events --exclude=views`.

## Importlogik
- Matchning sker på CBIS-id (meta `_viva_cbis_id`). CBIS är master – manuella ändringar skrivs över.
- Oförändrade evenemang (samma hash) hoppas över.
- Bara kommande tillfällen sparas (passerade rensas vid varje import), så att `occasions_0_start` alltid är
  nästa tillfälle – arkivet sorterar, filtrerar och visar datumbricka utifrån det fältet.
- Evenemang utan kommande tillfällen importeras inte. CBIS tar bort passerade tillfällen men behåller
  produkten till `ExpiresAt`; redan importerade sätts till utkast.
- Plats och koordinater tas från produktens `Position`, annars från första tillfällets `Arena`.
- Evenemang som inte längre finns i CBIS, eller vars sista tillfälle / `ExpiresAt` passerat, sätts till utkast.
  Avpublicering görs bara om hela hämtningen lyckades.
- Underkategorier till de valda CBIS-kategorierna blir termer i `viva_event_category` (hierarki bevaras).
- Logg från senaste körningen visas på inställningssidan och fel skrivs till `error_log`.

## Filter och actions
| Hook | Användning |
|---|---|
| `VivaEvents/Api/searchProducts/body` | Ändra request-body mot CBIS |
| `VivaEvents/Api/categoryUrl` | Annan url till kategoriträdet |
| `VivaEvents/Api/Mapper/event` | Lägg till/ändra mappad data |
| `VivaEvents/Cron/Import/saved` | Spara extra data efter att ett evenemang sparats |
| `VivaEvents/Helper/EventData` | Ändra data till vy och JSON-LD |
| `VivaEvents/Helper/JsonLd` | Ändra strukturerad data |

## WP-CLI
```
wp cron event run viva_events_import    # kör importen
wp cron event list --hook=viva_events_import
```
