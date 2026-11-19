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

## Contrast rule

Module colour and finder-eye colour must each contrast with the background by at least **7:1** (WCAG AAA). The page shows the ratios. Saving a style below 7:1 is refused in the admin and in the API. Finder eyes stay square so scanners can still find them. Dots and rounded corners apply only to the data modules.

A centre logo is optional. The plugin strips scripts and external references from uploaded SVG. It does not fetch a logo from the network. When a logo is present, the code uses error correction H and clears a small centre area.

Samples from the test suite:

![Plain](../../docs/samples/plain.png)
![JUS](../../docs/samples/jus-logo.png)
![Helsingborg](../../docs/samples/helsingborg.png)

## Built-in styles

### Plain

Black `#000000` on white `#ffffff`. Contrast is 21:1. No logo.

### JUS

Navy `#0a2342` modules and eyes on white. Contrast is about 15.8:1. Gold `#c6a15b` is used only inside the mark, not for modules: gold on white is about 2.4:1 and would not scan reliably. The mark is an original placeholder: a candle stands in for the letter **l** in **lJUS**, with a few rays, and the word **JOAKIMUS** underneath. Replace that SVG from the admin if you have final artwork.

### Helsingborg

Navy `#1b365d` on white. Contrast is about 12.1:1. No coat of arms is included. See the sources below before you upload a logo.

## Helsingborg sources and restrictions

The colours and the decision not to bundle the coat of arms come from Helsingborgs stad’s public brand site, read on 19 November 2026:

- Visual identity: [https://vm.helsingborg.se/var-visuella-identitet/](https://vm.helsingborg.se/var-visuella-identitet/)
- Colour: [https://vm.helsingborg.se/var-visuella-identitet/farg-och-dekor/](https://vm.helsingborg.se/var-visuella-identitet/farg-och-dekor/) and the palette image published there (`https://media.helsingborg.se/static/vm/colour.png`). The dark navy used for modules is `#1b365d` from that image. The palette has 15 colours. Vitsippa, Bris, Sommar, Rhododendron, and Kuling may be tinted. The others are used at 100%. A layout should normally use at most three of them.
- Logo and coat of arms: [https://vm.helsingborg.se/var-visuella-identitet/logotyp/](https://vm.helsingborg.se/var-visuella-identitet/logotyp/). The city says the logo is protected. It is a square plate, the coat of arms (shield and mural crown), and the word Helsingborg. The coat of arms dates from the 15th century and is under the special protection of the Swedish National Herald (Riksheraldikerämbetet).
- Which file to use: [https://vm.helsingborg.se/var-visuella-identitet/logotyp/logotypvarianter/](https://vm.helsingborg.se/var-visuella-identitet/logotyp/logotypvarianter/). Logotyp A1 is the primary mark. Logotyp C is the black-and-red mark and is only for a white or light ground.
- Downloads, for people who are allowed to use them: [https://vm.helsingborg.se/mallar/logotyper/](https://vm.helsingborg.se/mallar/logotyper/)
- Contrast guidance from the city: [https://vm.helsingborg.se/var-visuella-identitet/tillganglighet/](https://vm.helsingborg.se/var-visuella-identitet/tillganglighet/)

This plugin does not grant any right to use Helsingborgs stad’s logo or coat of arms. Those files are not in the repository. Official red `#da291c` and blue `#0072ce` are in the palette, but both are about 4.9:1 on white, under the 7:1 rule, so they are not used for modules or eyes. If you are allowed to use the mark, upload the SVG in the admin. Keep the city’s clear space and do not redraw the coat of arms.

## With AI Connector

When both plugins are active, `create_qr_code` accepts `style` (`plain`, `jus`, `helsingborg`, or a custom id). If `style` is omitted, the link’s saved style is used, then the default style. The MCP server also has `list_qr_styles`, `get_qr_style`, `create_qr_style`, `update_qr_style`, `delete_qr_style`, `set_default_qr_style`, and `set_link_qr_style`. Creating or updating a style below 7:1 returns an error.

## Limits

- PNG needs GD. SVG does not. A centre logo is drawn in the SVG. GD cannot paint an SVG logo into the PNG, so the PNG keeps the quiet centre and still scans.
- Logos are uploads only. The plugin never requests a remote URL.
- Built-in colours cannot be edited. You can replace a built-in logo. Custom styles can be edited and deleted.
- The admin page is keyboard operable, labelled, and set for 7:1 text contrast. It does not depend on JavaScript except to move focus to the error summary.

## Svenska

QR Styles är ett fristående YOURLS-tillägg för QR-koder med namngivna utseenden. Det fungerar i admin utan AI Connector. Om AI Connector också är aktivt kan en assistent använda samma stilar.

**Enkel** är svart på vitt och är standard. Inget ändras förrän du väljer en stil eller byter standard.

**JUS** använder marinblått `#0a2342` på vitt. Guld finns bara i märket, inte i modulerna, eftersom guld på vitt har för låg kontrast. Märket är en platshållare: ett ljus bildar bokstaven l i lJUS, med strålar, och ordet JOAKIMUS under. Byt SVG:n i admin när den riktiga filen finns.

**Helsingborg** använder stadens marinblå `#1b365d` på vitt, mätt från paletten på [vm.helsingborg.se](https://vm.helsingborg.se/var-visuella-identitet/farg-och-dekor/). Stadsvapnet är skyddat hos Riksheraldikerämbetet och logotypen är skyddad. De filerna ingår inte. Ladda bara upp logotypen om du har rätt att använda den. Officiellt rött `#da291c` och blått `#0072ce` ligger under 7:1 mot vitt och används därför inte som moduler.

Modulfärg och ögonfärg måste ha minst 7:1 mot bakgrunden. Det gäller både i admin och i API:t. En logotyp använder felkorrigering H. Tillägget hämtar inget från nätet när koden ritas.
