# QR Styles for YOURLS

[![Listed in Awesome YOURLS!](https://img.shields.io/badge/Awesome-YOURLS-C5A3BE)](https://github.com/YOURLS/awesome-yourls/)

🇸🇪 [Svensk version längre ner](#svenska)

A standalone plugin that draws QR codes in named visual styles. It works in the YOURLS admin by itself. If [AI Connector](https://github.com/joakimus74/yourls-ai-connector) is also active, the same styles are available to an assistant through the connector’s `style` argument and through MCP tools.

Styling is opt-in. The built-in **Plain** style is black on white, and it is the default, so existing codes do not change until you choose a style or change the default.

License: MIT.

## Install

Clone this repository into `user/plugins/yourls-qr-styles` and activate **QR Styles**. `vendor/` is included, so the server does not need Composer. Open **QR styles** in the admin menu.

The page is in English by default. Use the language control to switch to Swedish. The choice is saved for the admin.

You can:

- list the built-in styles and their contrast
- create, preview, and delete custom styles
- set the default style
- assign a style to one short keyword and download SVG, or PNG when PHP GD is installed
- replace the centre logo of a built-in style with an SVG you upload

Another plugin can add styles with the `qrs_extra_styles` filter. Those styles are locked like built-ins. A style whose modules, eyes, or declared logo colour are below 7:1 is ignored. This public plugin does not ship any site-specific marks.

## Contrast rule

Module colour, finder-eye colour, and every colour in a centre logo must each contrast with the background by at least **7:1** (WCAG AAA). The page shows the ratios, including the logo when the style names one. Saving a style below 7:1 is refused in the admin and in the API. Finder eyes stay square so scanners can still find them. Dots and rounded corners apply only to the data modules.

A centre logo is optional. The plugin strips scripts and external references from uploaded SVG, then checks each logo colour against the background. It does not fetch a logo from the network. When a logo is present, the code uses error correction H and clears the centre.

Samples from the test suite:

![Plain](docs/samples/plain.png)
![Navy](docs/samples/navy.png)
![Wine](docs/samples/wine.png)
![Light blue](docs/samples/light-blue.png)
![Rose](docs/samples/rose.png)

## Built-in styles

| Id | Label | Modules | Background | Contrast |
| --- | --- | --- | --- | --- |
| `plain` | Plain | `#000000` | `#ffffff` | 21:1 |
| `navy` | Navy | `#0a2342` | `#ffffff` | 15.77:1 |
| `wine` | Wine | `#76232f` | `#ffffff` | 10.24:1 |
| `light-blue` | Light blue | `#1b365d` | `#e1ebf7` | 10.06:1 |
| `rose` | Rose | `#76232f` | `#fddde5` | 8.12:1 |

The other built-in styles are colour only, without a logo. None of these include a logo. Upload one if you want a centre mark, and it has to pass the same 7:1 check.

## With AI Connector

When both plugins are active, `create_qr_code` accepts `style` (`plain`, `navy`, `wine`, `light-blue`, `rose`, or a custom id). If `style` is omitted, the link’s saved style is used, then the default style. The MCP server also has `list_qr_styles`, `get_qr_style`, `create_qr_style`, `update_qr_style`, `delete_qr_style`, `set_default_qr_style`, and `set_link_qr_style`. Creating or updating a style below 7:1, including a logo colour below 7:1, returns an error.

## Limits

- PNG needs GD. SVG does not. An uploaded SVG logo is drawn in the SVG. The PNG then keeps a clear centre and still scans, unless the style also provides a PNG mask.
- Logos are uploads, or marks supplied by a separate style pack. The plugin never requests a remote URL.
- Built-in colours cannot be edited. You can replace a built-in logo. Custom styles can be edited and deleted.
- The admin page is keyboard operable, labelled, and set for 7:1 text contrast. It does not depend on JavaScript except to move focus to the error summary.

Requires YOURLS 1.10.5 or newer and PHP 8.1 or newer. To upgrade, replace this folder. Settings stay in the database. Deactivating does not delete them.

## Upgrade and uninstall

Replace this directory, or pull the latest commit, to upgrade. When this plugin needs a library, `vendor/` is already included. Settings stay in the YOURLS database. Deactivating or deleting the plugin does not delete those settings. If password sign-in was turned off, put `define('YOURLS_PASSKEY_PASSWORD_LOGIN', true);` in `user/config.php` before removing [Passkeys](https://github.com/joakimus74/yourls-passkeys), or deactivate that plugin and the password form returns.

## Security

Uploaded SVG logos are reduced to drawing elements. Scripts, event handlers, and remote references are removed. A style is refused when any module, eye, or logo colour is below 7:1 against its background. The plugin does not request a logo from the network.

Report a vulnerability privately to the maintainer of the install. Do not open a public issue that includes a working exploit, a live token, or a recovery code. See [SECURITY.md](SECURITY.md).

## Accessibility

Pages this plugin renders aim at WCAG 2.2 AAA for contrast, target size, and keyboard use, and at least AA elsewhere. Text, buttons, and links it colours are at least 7:1. Focus is a 3px outline. Action controls are at least 44px on the short side. Errors are exposed as alerts. This is not a certificate for unmodified YOURLS admin screens.

## Other plugins

- [AI Connector](https://github.com/joakimus74/yourls-ai-connector)
- [Affiliate Switch](https://github.com/joakimus74/yourls-affiliate-switch)
- [Front Page & Themes](https://github.com/joakimus74/yourls-front-themes)
- [Passkeys](https://github.com/joakimus74/yourls-passkeys)
- [External sign-in](https://github.com/joakimus74/yourls-oidc-login)
- [Link check](https://github.com/joakimus74/yourls-link-checker)
- [Hide Version](https://github.com/joakimus74/yourls-hide-version)

## How AI was used

This plugin was built with heavy AI assistance, using Cursor cloud agents between November and December 2026. The exact model version for each change was not recorded. I (Joakim Uppsäll-Sjögren) decided what it should do, wrote the requirements, including the accessibility goals, and tested it on my own live YOURLS install. Most of the code, tests and documentation were written by the AI agents, which is why the commits are by `Cursor Agent`. Every change was checked against the automated tests before it was published.

If you find a bug or a security issue, please open an issue.

---
<a id="svenska"></a>
## Svenska

QR Styles är ett fristående tillägg. Det ritar QR-koder i namngivna stilar. Det fungerar i YOURLS-admin för sig själv. Om [AI Connector](https://github.com/joakimus74/yourls-ai-connector) också är aktivt kan en assistent använda samma stilar. Det går via argumentet `style` och via MCP-verktyg.

Stilar är valfria. Den inbyggda stilen **Enkel** är svart på vitt, och den är standard. Befintliga koder ändras inte förrän du väljer en stil eller byter standard.

Licens: MIT.

### Installation

Klona det här förrådet till `user/plugins/yourls-qr-styles` och aktivera **QR Styles**. `vendor/` ingår, så servern behöver inte Composer. Öppna **QR styles** i adminmenyn.

Sidan är på engelska som standard. Använd språkvalet för att byta till svenska. Valet sparas för administratören.

Du kan:

- lista de inbyggda stilarna och deras kontrast
- skapa, förhandsvisa och ta bort egna stilar
- sätta standardstil
- ge en stil till ett kort nyckelord och hämta SVG, eller PNG när PHP GD är installerat
- byta mittlogotypen i en inbyggd stil mot en SVG som du laddar upp

Ett annat tillägg kan lägga till stilar med filtret `qrs_extra_styles`. De stilarna är låsta, precis som de inbyggda. En stil ignoreras om modulerna, ögonen eller den angivna logotypfärgen ligger under 7:1. Det här offentliga tillägget innehåller inga märken för en viss sajt.

### Kontrastregel

Modulfärg, ögonfärg och varje färg i en mittlogotyp måste var för sig ha minst **7:1** mot bakgrunden (WCAG AAA). Sidan visar förhållandena. Det gäller också logotypen när stilen namnger en. Att spara en stil under 7:1 nekas i admin och i API:t. Sökarögonen förblir fyrkantiga så att skannrar fortfarande kan hitta dem. Prickar och rundade hörn gäller bara datamodulerna.

En mittlogotyp är valfri. Tillägget tar bort skript och externa referenser från uppladdad SVG. Sedan kontrollerar det varje logotypfärg mot bakgrunden. Det hämtar ingen logotyp från nätet. Tillägget hämtar inget från nätet när koden ritas. När en logotyp finns använder koden felkorrigering H och rensar mitten.

Prover från testsviten:

![Enkel](docs/samples/plain.png)
![Marin](docs/samples/navy.png)
![Vinröd](docs/samples/wine.png)
![Ljusblå](docs/samples/light-blue.png)
![Rosé](docs/samples/rose.png)

### Inbyggda stilar

De andra inbyggda stilarna är bara färg, utan logotyp.

| Id | Etikett | Moduler | Bakgrund | Kontrast |
| --- | --- | --- | --- | --- |
| `plain` | Enkel | `#000000` | `#ffffff` | 21:1 |
| `navy` | Marin | `#0a2342` | `#ffffff` | 15.77:1 |
| `wine` | Vinröd | `#76232f` | `#ffffff` | 10.24:1 |
| `light-blue` | Ljusblå | `#1b365d` | `#e1ebf7` | 10.06:1 |
| `rose` | Rosé | `#76232f` | `#fddde5` | 8.12:1 |

Ingen av de här har en logotyp. Ladda upp en om du vill ha ett märke i mitten. Den måste klara samma kontroll på 7:1.

### Med AI Connector

När båda tilläggen är aktiva tar `create_qr_code` emot `style` (`plain`, `navy`, `wine`, `light-blue`, `rose` eller ett eget id). Om `style` saknas används länkens sparade stil, och sedan standardstilen. MCP-servern har också `list_qr_styles`, `get_qr_style`, `create_qr_style`, `update_qr_style`, `delete_qr_style`, `set_default_qr_style` och `set_link_qr_style`. Att skapa eller uppdatera en stil under 7:1 ger ett fel. Det gäller också en logotypfärg under 7:1.

### Gränser

- PNG behöver GD. SVG gör det inte. En uppladdad SVG-logotyp ritas i SVG-filen. PNG-filen behåller då en tom mitt. Den går fortfarande att skanna, om inte stilen också har en PNG-mask.
- Logotyper är uppladdningar, eller märken från ett separat stilpaket. Tillägget anropar aldrig en fjärr-URL.
- Inbyggda färger kan inte redigeras. Du kan byta en inbyggd logotyp. Egna stilar kan redigeras och tas bort.
- Adminsidan går att använda med tangentbord. Den har etiketter. Textkontrasten är satt till 7:1. Den behöver inte JavaScript, utom för att flytta fokus till felsammanfattningen.

Kräver YOURLS 1.10.5 eller nyare och PHP 8.1 eller nyare. För att uppgradera, ersätt den här mappen. Inställningarna ligger kvar i databasen. Inaktivering tar inte bort dem.

### Uppgradering och avinstallation

Ersätt den här katalogen, eller hämta senaste commit, för att uppgradera. När tillägget behöver ett bibliotek ingår `vendor/` redan. Inställningarna ligger kvar i YOURLS-databasen. Att inaktivera eller ta bort tillägget tar inte bort de inställningarna. Om lösenordsinloggning har stängts av, lägg `define('YOURLS_PASSKEY_PASSWORD_LOGIN', true);` i `user/config.php` innan du tar bort [Passkeys](https://github.com/joakimus74/yourls-passkeys). Du kan i stället inaktivera det tillägget. Då kommer lösenordsformuläret tillbaka.

### Säkerhet

Uppladdade SVG-logotyper skalas ner till rit-element. Skript, händelsehanterare och fjärrreferenser tas bort. En stil nekas om någon modul-, ögon- eller logotypfärg ligger under 7:1 mot sin bakgrund. Tillägget hämtar ingen logotyp från nätet.

Rapportera en sårbarhet privat till den som sköter installationen. Öppna inte en offentlig issue som innehåller ett fungerande angrepp, en token som fortfarande gäller, eller en återställningskod. Se [SECURITY.md](SECURITY.md).

### Tillgänglighet

Sidor som det här tillägget ritar siktar på WCAG 2.2 AAA för kontrast, målstorlek och tangentbord, och minst AA i övrigt. Text, knappar och länkar som det färgar har minst 7:1. Fokus är en kontur på 3px. Knappar för åtgärder är minst 44px på den korta sidan. Fel visas som alerts. Det här är inte ett intyg för YOURLS-adminsidor som tillägget inte har ändrat.

### Andra tillägg

- [AI Connector](https://github.com/joakimus74/yourls-ai-connector)
- [Affiliate Switch](https://github.com/joakimus74/yourls-affiliate-switch)
- [Front Page & Themes](https://github.com/joakimus74/yourls-front-themes)
- [Passkeys](https://github.com/joakimus74/yourls-passkeys)
- [External sign-in](https://github.com/joakimus74/yourls-oidc-login)
- [Link check](https://github.com/joakimus74/yourls-link-checker)
- [Hide Version](https://github.com/joakimus74/yourls-hide-version)

### Så användes AI

Det här tillägget byggdes med mycket hjälp av AI, med Cursors molnagenter mellan november och december 2026. Exakt vilken modellversion som användes för varje ändring sparades inte. Jag (Joakim Uppsäll-Sjögren) bestämde vad det skulle göra, skrev kraven, bland annat målen för tillgänglighet, och testade det på min egen YOURLS-installation som är i drift. Det mesta av koden, testerna och dokumentationen skrevs av AI-agenterna. Därför står commitarna på `Cursor Agent`. Varje ändring kontrollerades mot de automatiska testerna innan den publicerades.

Om du hittar ett fel eller ett säkerhetsproblem, öppna gärna en issue.
