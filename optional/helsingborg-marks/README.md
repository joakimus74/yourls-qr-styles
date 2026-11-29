# Helsingborg marks (optional)

This folder is a separate pack. It is not part of the MIT license. Read `NOTICE` before you keep it.

Delete this folder if you do not have the right to use Helsingborg’s coat of arms. The plugin looks for `shield.svg` here. If the file is missing, the Helsingborg styles stay available as colour styles and draw no centre logo.

| File | Role |
| --- | --- |
| `shield.svg` | Shield and mural crown only, one black shape. The plugin replaces `#000000` with the style colour. |
| `shield-mask.png` | The same shape as a transparent mask, tinted when a PNG is drawn. |
| `png/` | The eight official 960×960 files that pass 7:1. Kept as the source. The wordmark is in these files and is not used in the QR centre, because the shield alone stays readable at that size. |

Passing pairs, logo colour on its background:

| File | Colours | Ratio |
| --- | --- | --- |
| `vinrod-pa-vitt.png` | `#76232f` on `#ffffff` | 10.24:1 |
| `vitt-pa-vinrod.png` | `#ffffff` on `#76232f` | 10.24:1 |
| `vitt-pa-marinbla.png` | `#ffffff` on `#1b365d` | 12.12:1 |
| `marinbla-pa-ljusbla.png` | `#1b365d` on `#e1ebf7` | 10.06:1 |
| `ljusbla-pa-marinbla.png` | `#e1ebf7` on `#1b365d` | 10.06:1 |
| `vinrod-pa-rosa.png` | `#76232f` on `#fddde5` | 8.12:1 |
| `rosa-pa-vinrod.png` | `#fddde5` on `#76232f` | 8.12:1 |
| `vitt-pa-svart.png` | `#ffffff` on `#000000` | 21:1 |

The built-in QR styles use the dark-on-light half of that list, so the modules stay scannable. City red `#da291c`, blue `#0072ce`, green `#00843d`, orange `#e35205`, yellow `#f0b323`, turquoise `#00bfb3`, and their light pairs are below 7:1 and are not included.
