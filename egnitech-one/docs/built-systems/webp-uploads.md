# WebP uploads

Code: `inc/webp-uploads.php`, the settings card in `inc/webp-uploads-admin.php`. WordPress does the converting; the theme only tells it when.

## Decisions

- **On by default, on every site** (owner's decision, 25 Dec 2026). Where the server cannot write WebP, uploads work as in plain WordPress. **Never** disable the switch's field on such a server: a disabled field is not sent, and the next save would store it as off (`theme-options.md`).
- **The quality can be chosen in Theme Options** (owner's request, 25 Dec 2026). The default and both limits are the owner's. A new number counts from the next upload on, and the page says so: **never** make the library's pictures again when it changes.
- **The compression tool can be chosen, Automatic by default** (owner's request, 25 Dec 2026). The choice only puts that tool first in WordPress's list. **Never** take the other one out: GD cannot read HEIC, so iPhone photos would fail.
- **The uploaded file is always kept** (owner's decision, 25 Dec 2026). **Never** delete it to save space: WordPress makes new sizes from it.
- **A picture already in the library is never converted**, whoever makes its sizes again. WooCommerce does so by itself when a product picture does not fit the shop's shape, and converting there would change the picture's address. `wp media regenerate` also deletes the old sizes, so pages that use them would show broken pictures.
- **The favicon stays a PNG** (`theme-options.md` has the reason). That is why a 512 × 512 PNG is left alone and a favicon crop is saved as PNG even from a WebP.
- **Animated pictures are left alone.** Converting keeps only the first frame.
- **iPhone photos (HEIC) become WebP too** (owner's request, 25 Dec 2026), but only where ImageMagick itself writes WebP. **Never** drop that check: GD cannot read HEIC, so the picture would stay HEIC, which most browsers cannot show. Without it WordPress makes a JPEG.

## Traps

- **Edit Image records the file name it asked for, not the one that was saved.** Any change of format there gives a broken picture: an older JPEG turned into WebP, or a converted picture saved as JPEG once the switch or the theme is off.
- **A converted HEIC must stay recorded as `image/heic`**, unlike a JPEG or PNG. Recorded as WebP, it loses all its sizes when they are made again from the uploaded file (tested 25 Dec 2026).
- **Block editor uploads of JPEG and PNG are resized on the server on purpose.** From WordPress 7.1 the browser does it. With conversion on, WordPress 7.2 then forgot the uploaded file of a large picture and left it on the disk after the picture was deleted (tested 25 Dec 2026). Before removing `egnitech_one_webp_resize_on_server()`, upload a picture over 2560px and one taken sideways, and compare the files on disk with the attachment's metadata.
- **The server's long-cache rule must list `webp`.** It is in the site's nginx config, outside this repo. Without it, browsers keep the new pictures for less time than JPEG and PNG.
