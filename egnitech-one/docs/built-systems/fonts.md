# Fonts

Code: `settings.typography.fontFamilies` in `theme.json`, files in `assets/fonts/`, the read-only list in `inc/font-manager.php`.

- **Never name a font in a pattern's CSS** (`var(--wp--preset--font-family--inter)` or any other). Leave `font-family` out, or use `inherit` in form fields and buttons. Ten product page rules named Inter, so those texts would have ignored the font the owner chose (1 Jan 2027).
- **Figtree is the default, and the owner of a site can choose any of the four in the Site Editor** (owner's decision, 1 Jan 2027). **Never** remove a font or rename its slug: a site that chose it keeps the slug in its Global Styles and would fall back to a system font.
- **Every font file is trimmed: Latin letters, ₹ and weights 400 to 800 only.** **Never** put a full file from the font's maker in its place: the full Inter was 344 KB, the trimmed one is 32 KB. A new font is trimmed the same way (`fonttools`, with `kern` and `tnum` kept) and **must hold ₹**, which some fonts lack; prices would show it in another font.
- **Letters outside Latin, such as Hindi, show in the visitor's system font.** So do weights under 400: they show as 400.
- **Each font's folder keeps its `OFL.txt`.** The licence demands it.
- **Give a font file a new name when letters are added to it.** Its address carries no version, so a returning browser may keep using the old file.
