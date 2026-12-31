# Fonts

Code: `settings.typography.fontFamilies` in `theme.json`, files in `assets/fonts/`, the pickers in Theme Options > Colours & fonts (`inc/font-manager.php`), the text size in `inc/enqueue-assets.php`.

- **Never name a font in a pattern's CSS** (`var(--wp--preset--font-family--inter)` or any other). Leave `font-family` out, or use `inherit` in form fields and buttons. Ten product page rules named Inter, so those texts would have ignored the font the owner chose (1 Jan 2027).
- **Plus Jakarta Sans is the default, and the owner of a site can choose any of the four in Theme Options or the Site Editor** (owner's decision, 1 Jan 2027). **Never** remove a font or rename its slug: a site that chose it keeps the slug in its Global Styles and would fall back to a system font.
- **The chosen fonts, the line height and the letter spacing live in Global Styles only**, where the Site Editor keeps them, so the two screens always agree. `egnitech_one_fonts` is only the name the form posts under and is always saved empty. **Never** read a font from it, and **never** keep a copy of the choice in an option.
- **Never save a picker that was not changed** (the hidden `_was` fields). Theme Options saves every setting each time, so a page left open would undo a font chosen in the Site Editor since.
- **Text size changes the size of `<html>`, not the Site Editor's text size** (1 Jan 2027). The product page sets its own sizes, so the Site Editor's one hardly touches it. **Never** write a front-end `font-size` in `px`: it would not follow. The Site Editor's preview does not show this setting.
- **Gaps between words are an option of the theme**, because the Site Editor has no such setting. **Automatic** widens them for Plus Jakarta Sans alone: its own are so tight that words in small text run together (owner's decision, 1 Jan 2027). Letter spacing is normal by default; the old, tighter value was made for Inter. **Never** bring it back as the default.
- **Never set the normal line height on running text in a pattern's CSS.** Three product page rules did, and would have ignored the owner's choice.
- **Every font file is trimmed: Latin letters, ₹ and weights 400 to 800 only.** **Never** put a full file from the font's maker in its place: the full Inter was 344 KB, the trimmed one is 32 KB. A new font is trimmed the same way (`fonttools`, with `kern` and `tnum` kept) and **must hold ₹**, which some fonts lack; prices would show it in another font.
- **Letters outside Latin, such as Hindi, show in the visitor's system font.** So do weights under 400: they show as 400.
- **Each font's folder keeps its `OFL.txt`.** The licence demands it.
- **Give a font file a new name when letters are added to it.** Its address carries no version, so a returning browser may keep using the old file.
