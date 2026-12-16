# TODO (z testu webu 20. 11. 2026)

Hotovo v kódu (C1: hláška už nepřekrývá ikonu košíku; C2 výběr měsíce v kalendáři; ceny dopravy 600/1 000/1 600 Kč potvrzené, instalace a obsluha za příplatek):
 A1–A3, B1–B3, C1 (aria-label), C3 (sety), C4 (FAQ s cenami), C5, D2 (3 vstupní stránky), část D1 a D3, pásma dopravy.
Níže je, co zbývá. Většinou jde o obsah nebo rozhodnutí, ne o kód.

## C. UX a obsah
- [ ] **Racky** (Radim, 26. 11.): nafotit a dát na web jako komplet.
- [ ] **Notebooky** (kategorie Počítače, 300 Kč/den): fotky; ověřit seznam softwaru v popisech
      („dragnet" = Rane Drag Net? CQ a SQ opravdu i na T470 s Ubuntu?).
- [x] **Nexo rack**: v katalogu (1 000 Kč/den) a s ním set Velký zvuk Nexo (2× PS15R2, 4× MT18,
      6 490 Kč). Set Živá kapela dál jede s PS10R2. Rack a FP rack zatím nemají fotku.
- [ ] **Chybějící fotky** (audit 16. 12. 2026: 42 ze 109 produktů na webu bez fotky). Stačí jedna
      fotka na typ, u kabelů pro všechny délky. Bez fotky web ukáže jen ilustrační ikonu.
      - Racky: Amprack FP, Nexo rack (viz Racky výše)
      - Notebooky: Acer Aspire S5, Lenovo T470, Lenovo T480, MacBook Pro (viz Notebooky výše)
      - Rozvaděč + DMX splitter + 1ch dimmer
      - DMX kabel Klotz (1, 2, 3, 5, 7, 10 m) a DMX buben (30, 50 m)
      - SpeakON Titanex 2×2,5 mm (1,5–20 m, 5 délek) a 2×4 mm (5–20 m, 4 délky)
      - Titanex 3G1,5 s rozbočovačem PES ABB (1,5–15 m, 7 délek) a se zásuvkou Legrand (5–15 m, 4 délky)
      - Titanex na bubnu (3G1,5 30 a 50 m, 3G2,5 30 m)
      - Titanex 5G2,5 powerbox 6×230 V a redukce 5G4 SEZ 16A/32A (3 kusy, 1 m)
      Nová fotka dostane zmenšený náhled sama, starší dorovná úloha „images“ (Admin → Údržba).

## D. SEO
- [ ] **D1** doplnit `openingHours` do LocalBusiness (`layouts/app.blade.php`), chybí údaje.
- [ ] **D2 další vstupní stránky**: stránky pro Prostějov, Přerov, Šternberk, až budou mít
      vlastní obsah (reference, fotky z akcí). Stávající: `config/landing.php`.
- [ ] **D3 `/.well-known/`** (zatím odloženo, hosting neřešíme): Laravel routy existují, ale hosting vrací 403 dřív, než
      request dojde do PHP. Požádat Váš Hosting o povolení `/.well-known/mcp*`
      (nebo celého `/.well-known/`). Do té doby funguje `/mcp/server-card.json`.

## Ostatní
- [ ] Ceny setů a dopravy jsou v textech na více místech: `config/seo.php`, `config/landing.php`,
      `public/llms.txt`, `resources/views/ai.blade.php`. Při změně ceny v adminu upravit i tam.
- [ ] Testy pod DDEV běží proti lokální MariaDB (DDEV přebíjí `DB_CONNECTION` z
      phpunit.xml), takže `RefreshDatabase` maže lokální dev data.
