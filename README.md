# QR Styles for YOURLS

A standalone plugin that draws QR codes in named visual styles. It works in the YOURLS admin by itself. If [AI Connector](../ai-connector) is also active, the same styles are available to an assistant through the connector’s `style` argument and through MCP tools.

Styling is opt-in. The built-in **Plain** style is black on white, and it is the default, so existing codes do not change until you choose a style or change the default.

License: MIT for the plugin code. The coat of arms in `optional/helsingborg-marks/` is not MIT. See that folder’s `NOTICE`.

## Install

Copy `plugin/qr-styles` to `user/plugins/qr-styles` and activate **QR Styles**. `vendor/` is included, so the server does not need Composer. Open **QR styles** in the admin menu.

The page is in English by default. Use the language control to switch to Swedish. The choice is saved for the admin.

You can:

- list the built-in styles and their contrast
- create, preview, and delete custom styles
- set the default style
- assign a style to one short keyword and download SVG, or PNG when PHP GD is installed
- replace the centre logo of a built-in style with an SVG you upload

## Contrast rule

Module colour, finder-eye colour, and every colour in a centre logo must each contrast with the background by at least **7:1** (WCAG AAA). The page shows the ratios, including the logo when the style names one. Saving a style below 7:1 is refused in the admin and in the API. Finder eyes stay square so scanners can still find them. Dots and rounded corners apply only to the data modules.

A centre logo is optional. The plugin strips scripts and external references from uploaded SVG, then checks each logo colour against the background. It does not fetch a logo from the network. When a logo is present, the code uses error correction H and clears the centre.

Samples from the test suite:

![Plain](../../docs/samples/plain.png)
![JUS](../../docs/samples/jus-logo.png)
![Helsingborg Marinblå](../../docs/samples/helsingborg.png)
![Helsingborg Vinröd](../../docs/samples/helsingborg-vinrod.png)
![Helsingborg Ljusblå](../../docs/samples/helsingborg-ljusbla.png)
![Helsingborg Rosa](../../docs/samples/helsingborg-rosa.png)

## Built-in styles

### Plain

Black `#000000` on white `#ffffff`. Contrast is 21:1. No logo.

### JUS

Navy `#0a2342` modules and eyes on white. Contrast is about 15.8:1. Gold `#c6a15b` is used only inside the mark, not for modules: gold on white is about 2.4:1 and would not scan reliably. The mark is an original placeholder: a candle stands in for the letter **l** in **lJUS**, with a few rays, and the word **JOAKIMUS** underneath. Replace that SVG from the admin if you have final artwork.

### Helsingborg

Four styles, all dark modules on a light ground. The centre mark is the city shield (no wordmark), tinted to the module colour, and only when `optional/helsingborg-marks/` is present.

| Id | Label | Modules and shield | Background | Contrast |
| --- | --- | --- | --- | --- |
| `helsingborg` | Helsingborg Marinblå | `#1b365d` | `#ffffff` | 12.12:1 |
| `helsingborg-vinrod` | Helsingborg Vinröd | `#76232f` | `#ffffff` | 10.24:1 |
| `helsingborg-ljusbla` | Helsingborg Ljusblå | `#1b365d` | `#e1ebf7` | 10.06:1 |
| `helsingborg-rosa` | Helsingborg Rosa | `#76232f` | `#fddde5` | 8.12:1 |

## Helsingborg coat of arms

The coat of arms is protected. It is under the special protection of the Swedish National Herald (Riksheraldikerämbetet), and Helsingborgs stad sets its own rules for the logo. The files in `optional/helsingborg-marks/` were supplied by the owner of this installation, who has the right to use them here. This plugin does not grant that right to anyone else.

The pack is separate on purpose. Delete `optional/helsingborg-marks/` if you do not have your own right to use the mark. The four styles remain, without a shield. The plugin code stays MIT. The artwork is not. Details are in that folder’s `NOTICE`.

The shield SVG is a trace of the supplied official artwork, recoloured per style. The eight source PNGs that pass 7:1 are kept beside it. These city colours were measured below 7:1 and are not used for modules, eyes, or the shield: red `#da291c`, blue `#0072ce`, green `#00843d`, orange `#e35205`, yellow `#f0b323`, turquoise `#00bfb3`, and their light pairs.

Sources, read from the city’s public brand site:

- Visual identity: [https://vm.helsingborg.se/var-visuella-identitet/](https://vm.helsingborg.se/var-visuella-identitet/)
- Colour: [https://vm.helsingborg.se/var-visuella-identitet/farg-och-dekor/](https://vm.helsingborg.se/var-visuella-identitet/farg-och-dekor/)
- Logo and coat of arms: [https://vm.helsingborg.se/var-visuella-identitet/logotyp/](https://vm.helsingborg.se/var-visuella-identitet/logotyp/)
- Downloads, for people who are allowed to use them: [https://vm.helsingborg.se/mallar/logotyper/](https://vm.helsingborg.se/mallar/logotyper/)
- Contrast guidance: [https://vm.helsingborg.se/var-visuella-identitet/tillganglighet/](https://vm.helsingborg.se/var-visuella-identitet/tillganglighet/)

## With AI Connector

When both plugins are active, `create_qr_code` accepts `style` (`plain`, `jus`, `helsingborg`, `helsingborg-vinrod`, `helsingborg-ljusbla`, `helsingborg-rosa`, or a custom id). If `style` is omitted, the link’s saved style is used, then the default style. The MCP server also has `list_qr_styles`, `get_qr_style`, `create_qr_style`, `update_qr_style`, `delete_qr_style`, `set_default_qr_style`, and `set_link_qr_style`. Creating or updating a style below 7:1, including a logo colour below 7:1, returns an error.

## Limits

- PNG needs GD. SVG does not. The Helsingborg shield is drawn in both, from `shield.svg` and from `shield-mask.png`. Another uploaded SVG logo is drawn in the SVG. The PNG then keeps a clear centre and still scans.
- Logos are uploads only. The plugin never requests a remote URL.
- Built-in colours cannot be edited. You can replace a built-in logo. Custom styles can be edited and deleted.
- The admin page is keyboard operable, labelled, and set for 7:1 text contrast. It does not depend on JavaScript except to move focus to the error summary.

## Svenska

QR Styles är ett fristående YOURLS-tillägg för QR-koder med namngivna utseenden. Det fungerar i admin utan AI Connector. Om AI Connector också är aktivt kan en assistent använda samma stilar.

**Enkel** är svart på vitt och är standard. Inget ändras förrän du väljer en stil eller byter standard.

**JUS** använder marinblått `#0a2342` på vitt. Guld finns bara i märket, inte i modulerna, eftersom guld på vitt har för låg kontrast. Märket är en platshållare: ett ljus bildar bokstaven l i lJUS, med strålar, och ordet JOAKIMUS under. Byt SVG:n i admin när den riktiga filen finns.

**Helsingborg** har fyra stilar. Modulerna är mörka på ljus botten, och skölden färgas i samma färg:

- Marinblå `helsingborg`: `#1b365d` på `#ffffff` (12.12:1)
- Vinröd `helsingborg-vinrod`: `#76232f` på `#ffffff` (10.24:1)
- Ljusblå `helsingborg-ljusbla`: `#1b365d` på `#e1ebf7` (10.06:1)
- Rosa `helsingborg-rosa`: `#76232f` på `#fddde5` (8.12:1)

Stadsvapnet är skyddat hos Riksheraldikerämbetet och lyder också under stadens regler. Filerna i `optional/helsingborg-marks/` lämnades av den som driver den här installationen och som har rätt att använda vapnet här. Tillägget ger inte den rätten vidare. Ta bort mappen om du saknar egen rätt. Stilarna finns kvar, utan sköld. Koden är MIT. Vapnet är det inte.

Stadets röda `#da291c`, blå `#0072ce`, gröna `#00843d`, orange `#e35205`, gula `#f0b323`, turkos `#00bfb3` och deras ljusa par ligger under 7:1 och används inte.

Modulfärg, ögonfärg och varje färg i en logotyp måste ha minst 7:1 mot bakgrunden. Det gäller både i admin och i API:t. En logotyp använder felkorrigering H. Tillägget hämtar inget från nätet när koden ritas.
