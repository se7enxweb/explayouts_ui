# Changelog

## 1.3.41 (2026-12-28)

- Added: History in the menu of a layout (layout list and shared layouts) opens the versions a publish replaced, with an explayouts that keeps them (`explayouts/layout_history`). `layout_preview/<layout id>/2/(version)/<n>` previews such a version in the site's design.
- Updated: The block form leaves out the stored copy of the display settings (visibility, page cache, languages), which are edited in the layout editor.

## 1.3.40 (2026-12-21)

- Updated: The layout mappings list (`explayouts_ui/rule_list`) shows in adminui. adminui's style.css hides `#rules` until the layouts UI script shows it, and the admin4 template that adminui uses has no such script, so only the title showed; `explayouts_ui_admin4.css` shows it again (pull request #20 by vmeyke). `Admin4StylingTest` checks the rule.
- Updated: The action buttons of the remaining admin4 templates carry their icons (pull request #21 by ekke).
- Updated: PHP 8.6 is tested in CI and stated in the README.

## 1.3.39 (2026-12-15)

- Languages: `block_edit` edits the main-language texts and needs the layout's main language under a `Language` limitation; the optional `Language` limitation on the `edit` policy limits a role to the named content languages (`transfer_import` and `transfer_export` have none).
- The layouts transfer is version 2 (`main_language`, block `translations`); older files are still accepted, and an overwrite or copy from a version 1 file replaces the translations of the target layout with none.
- Dashboard and setup show a notice while the database upgrade of explayouts 1.5.0 is pending.
- Composer refuses this release next to an explayouts older than 1.5.0, whose language check and schema upgrade it calls.

## 1.3.37 (2026-12-02)

- Updated: The admin4 templates, the template editor and the stylesheet use the admin4 palette tokens instead of fixed
  colours, and the action buttons carry their Bootstrap icons (pull request #18 by ekke).
- Updated: Deactivate mapping (`pause-fill`), Enable mapping (`play-fill`), Clear layout cache (`arrow-clockwise`) and
  Submit on the components page (`check-lg`) carry their icons; `explayouts-ui.css` of the legacy admin design takes
  its last fixed colours from the admin tokens.

## 1.3.35 (2026-11-25)

- Updated: The layout preview renders in the site the layout belongs to, when explayouts 1.4.52 or later tells it (resolveForLayout()); an older explayouts keeps the preview in the administration's preview siteaccess (pull request #17).
- Added: A CI workflow (php -l on PHP 7.4 and 8.0 to 8.5, extension.xml, version parity).

## 1.3.34 (2026-11-14)

- Added: The block edit view offers the item view types of a block (explayouts' list: the handler's and `ItemViewTypes[]`), with "Default of the view type" for none, and keeps a stored one the list does not offer.
- Fixed: The block edit view checks what it stores before writing anything: a view type of the definition, an item view type of it, none or the stored one, and text for the name and the parameters.
- Fixed: The tests run under PHPUnit 9, the last PHPUnit for PHP 8.0, as under PHPUnit 10 and later, and the preview escapes the same on PHP 8.0 as on 8.1+ (from Marco-JAC's pull request #16).
- Updated: The documentation describes the item view type of the block edit form and how to run the tests; README and INSTALL name PHP 8.0 as the lowest PHP.

## 1.3.33 (2026-11-03)

- Updated: The template editor takes view parameters only: `explayouts_ui/template_editor/<path>/(siteaccess)/<name>/(design)/<base>`; the old `?file=` address opens the list.
- Updated: The template editor lists the layout templates of the whole design chain of a chosen public siteaccess and shows which file is drawn and which ones it overrides.
- Added: Templates outside `AllowedTemplateRoots` are read-only in the template editor, with "Create override" into an allowed design that comes before them.

## 1.3.32 (2026-10-29)

- Updated: One copyright notice, Exponential Foundation and 7x.

## 1.3.31 (2026-10-29)

- Updated: The admin stylesheets use the shared admin tokens for weights, durations, radii, table headers and muted text, with the old values as fallbacks where a design has no tokens.

## 1.3.30 (2026-10-28)

- Added: Translations into 59 more languages: aka-GH, arc-IQ, asm-IN, aze-AZ, bel-BY, bho-IN, bod-CN, ceb-PH, che-RU,
  ckb-IQ, cym-GB, eng-AU, eus-ES, fil-PH, ful-SN, gla-GB, glg-ES, haw-US, huy-IL, hye-AM, ind-ID, jav-ID, kat-GE,
  kaz-KZ, khm-KH, kik-KE, kin-RW, kir-KG, lao-LA, lin-CD, ltz-LU, lug-UG, mai-IN, mkd-MK, mlg-MG, mon-MN, mri-NZ,
  msa-MY, mya-MM, nep-NP, orm-ET, pcm-NG, pnb-PK, run-BI, sin-LK, sna-ZW, snd-PK, sun-ID, syr-IQ, tat-RU, tgk-TJ,
  tha-TH, tir-ET, tuk-TM, uig-CN, uzb-UZ, vie-VN, wol-SN and yid-US.
- Updated: The ara-SA, bos-BA, dsb-DE, ell-GR, est-EE, fas-IR, fin-FI, fre-FR, gle-IE, hin-IN, hun-HU, isl-IS, jpn-JP,
  kal-GL, kor-KR, kur-TR, lav-LV, mlt-MT, pus-AF, ron-RO, slk-SK, slv-SI, sqi-AL, swa-KE and ukr-UA translations are
  complete.

## 1.3.29

- Added: Chinese translations in Simplified (chi-CN) and Traditional (chi-TW) script; chi-HK falls back to chi-TW,
  from ekked's pull request #15.
- Added: Translations into seventeen languages from South Asia and Africa: Bengali, Urdu, Marathi, Telugu, Tamil,
  Gujarati, Kannada, Malayalam, Punjabi, Odia, Hausa, Amharic, Yoruba, Igbo, isiZulu, Somali and isiXhosa, from
  ekked's pull request #14.
- Added: Russian, Catalan, Serbian (Cyrillic and Latin), Bulgarian, Lithuanian, Portuguese (Portugal) and Afrikaans
  translations, from ekked's pull request #13.
- Added: Translations into eighteen more administration languages: Hindi, Korean, Bosnian, Lower Sorbian, Estonian,
  Irish, Icelandic, Greenlandic, Latvian, Hungarian, Maltese, Romanian, Albanian, Slovak, Slovenian, Japanese, Greek
  and Finnish, from ekked's pull request #12.
- Added: Swahili (Kenya) translation, from ekked's pull request #10.
- Added: A test that the admin4 Layouts pages load no jQuery, from ekked's pull request #9.
- Updated: A new class or siteaccess condition opens its list at once.
- Fixed: Translations that contradicted their language guide: wrong meanings, glossary breaches, forms of address,
  typos and English left in the text, from ekked's pull request #11.

## 1.3.27

- The layout preview renders in the administration's public siteaccess (`expLayoutsPreviewSiteAccess` of
  explayouts: `explayouts.ini [PreviewSettings] SiteAccess`, FrontSiteAccess, related siteaccesses, DefaultAccess),
  never in one with another database; without one it says so. With an explayouts that lacks the class the preview
  stays in DefaultAccess as before.
- The rule forms store every target and condition type the resolver knows (module targets of admin layouts,
  `ibexa_content_type`).
- The Layouts tab of the admin menu has an icon (admin4), the one of the dashboard's Layouts action.
- Arabic, Persian, Pashto and Kurdish (Kurmanji) translations; Spanish addresses the user with "tú" throughout;
  the ten translations of 1.3.26 carry the new preview message.
