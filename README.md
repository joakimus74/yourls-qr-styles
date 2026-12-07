# QR Styles for YOURLS

A standalone plugin that draws QR codes in named visual styles. It works in the YOURLS admin by itself. If [AI Connector](../ai-connector) is also active, the same styles are available to an assistant through the connector’s `style` argument and through MCP tools.

Styling is opt-in. The built-in **Plain** style is black on white, and it is the default, so existing codes do not change until you choose a style or change the default.

License: MIT.

## Install

Copy `plugin/qr-styles` to `user/plugins/qr-styles` and activate **QR Styles**. `vendor/` is included, so the server does not need Composer. Open **QR styles** in the admin menu.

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

![Plain](../../docs/samples/plain.png)
![Navy](../../docs/samples/navy.png)
![Wine](../../docs/samples/wine.png)
![Light blue](../../docs/samples/light-blue.png)
![Rose](../../docs/samples/rose.png)

## Built-in styles

| Id | Label | Modules | Background | Contrast |
| --- | --- | --- | --- | --- |
| `plain` | Plain | `#000000` | `#ffffff` | 21:1 |
| `navy` | Navy | `#0a2342` | `#ffffff` | 15.77:1 |
| `wine` | Wine | `#76232f` | `#ffffff` | 10.24:1 |
| `light-blue` | Light blue | `#1b365d` | `#e1ebf7` | 10.06:1 |
| `rose` | Rose | `#76232f` | `#fddde5` | 8.12:1 |

None of these include a logo. Upload one if you want a centre mark, and it has to pass the same 7:1 check.

## With AI Connector

When both plugins are active, `create_qr_code` accepts `style` (`plain`, `navy`, `wine`, `light-blue`, `rose`, or a custom id). If `style` is omitted, the link’s saved style is used, then the default style. The MCP server also has `list_qr_styles`, `get_qr_style`, `create_qr_style`, `update_qr_style`, `delete_qr_style`, `set_default_qr_style`, and `set_link_qr_style`. Creating or updating a style below 7:1, including a logo colour below 7:1, returns an error.

## Limits

- PNG needs GD. SVG does not. An uploaded SVG logo is drawn in the SVG. The PNG then keeps a clear centre and still scans, unless the style also provides a PNG mask.
- Logos are uploads, or marks supplied by a separate style pack. The plugin never requests a remote URL.
- Built-in colours cannot be edited. You can replace a built-in logo. Custom styles can be edited and deleted.
- The admin page is keyboard operable, labelled, and set for 7:1 text contrast. It does not depend on JavaScript except to move focus to the error summary.

Requires YOURLS 1.10.5 or newer and PHP 8.1 or newer. To upgrade, replace this folder. Settings stay in the database. Deactivating does not delete them. See [Upgrade and uninstall](../../README.md#upgrade-and-uninstall).

## Svenska

QR Styles är ett fristående YOURLS-tillägg för QR-koder med namngivna utseenden. Det fungerar i admin utan AI Connector. Om AI Connector också är aktivt kan en assistent använda samma stilar.

**Enkel** (`plain`) är svart på vitt och är standard. Inget ändras förrän du väljer en stil eller byter standard.

Övriga inbyggda stilar är bara färg, utan logotyp:

- Marin (`navy`): `#0a2342` på `#ffffff` (15.77:1)
- Vinröd (`wine`): `#76232f` på `#ffffff` (10.24:1)
- Ljusblå (`light-blue`): `#1b365d` på `#e1ebf7` (10.06:1)
- Rosé (`rose`): `#76232f` på `#fddde5` (8.12:1)

Modulfärg, ögonfärg och varje färg i en logotyp måste ha minst 7:1 mot bakgrunden. Det gäller både i admin och i API:t. En logotyp använder felkorrigering H. Tillägget hämtar inget från nätet när koden ritas. Ett annat tillägg kan lägga till stilar via filtret `qrs_extra_styles`.
