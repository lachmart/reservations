# Firemní akce a konference: landing page a dva sety

Datum: 2026-12-16
Stav: schváleno

## Proč

Homepage zmiňuje firemní akce i konference (štítky „Firemní akce“ a „Konference“), ale
nikam nevedou a pro firmy na webu nic není. Půjčovna se chce firmám nabízet. Nabídka
stojí jen na technice, která je skladem: zvuk, mikrofony a světla. Projektor, plátno ani
obrazovku nepůjčujeme a stránka je nezmiňuje.

## Rozhodnutí

- Jedna společná stránka pro konference i firemní večírky. Technika je stejná a jedna
  silnější stránka má při malé návštěvnosti větší šanci ve vyhledávání než dvě slabé.
- Stejný mechanismus jako stávající landing pages: položka v `config/landing.php`,
  `LandingController` a šablona `landing.blade.php` beze změny.
- Sety jako datové migrace, stejně jako předchozí sety: admin MCP sety skládat neumí a na
  hostingu bez SSH se migrace spouští přes Údržbu.
- Neplátce DPH: faktura na IČO, ceny na webu jsou konečné.
- Instalace a obsluha se platí zvlášť jako u ostatních setů; u kompletu ji stránka doporučí.

## Set Konference základ

Migrace `2026_12_16_100000_create_conference_basic_set.php`, slug `set-konference-zaklad`,
název „Set Konference základ (2 bedny, 3 bezdrátové mikrofony)“, kategorie Sety,
**1 590 Kč/den** (díly 1 890 Kč, ušetříte 300 Kč).

| Díl | Ks |
|---|---|
| dB Technologies Opera 12 | 2 |
| Konig&Meyer 21450 black | 2 |
| Allen&Heath ZEDi-8 | 1 |
| Sennheiser XSW 2-835 B | 1 |
| AKG WMS40 Mini Dual | 1 |
| XLR - XLR (Sommer cable + Neutrik) - 10m | 2 |
| Titanex 3G1,5 H07RN-F, vidlice Legrand, PES ABB 4.zás, délka 10m | 2 |

Popis zdůrazní, že jde o základ (zvuk a mikrofony), ke kterému jde přidat světlo nebo
vzít rovnou komplet. Notebook se připojí do mixpultu kabelem, který přibalíme ze skladu.

## Set Konference komplet

Migrace `2026_12_16_100001_create_conference_complete_set.php`, slug
`set-konference-komplet`, název „Set Konference komplet (zvuk + světla ve firemních
barvách)“, kategorie Sety, **3 590 Kč/den** (díly 4 220 Kč, ušetříte 630 Kč).

Všechny díly základu a navíc:

| Díl | Ks |
|---|---|
| Cameo Flat Pro 12 RGBWA | 8 |
| Varytec LED Studio 150 2900K | 2 |
| Gravity LS TBTV 28 | 2 |
| Titanex … délka 10m (celkem 5 se základem) | +3 |

PARy nasvítí stěny nebo pódium ve firemních barvách (statická barva nastavená na světle,
bez pultu), LED Studio na stativech svítí bíle na řečníka.

Cameo Flat Pro 12 RGBWA vzniká přejmenováním Fractal Lights 9x10W v migraci
`2026_12_16_000000_cameo_flat_pro_12_replaces_fractal.php` (jiné okno). Migrace kompletu
má pozdější časovou značku, takže v jedné dávce poběží až po ní. Na produkci se nesmí
nasadit dřív než ta úprava: bez světla by proběhla naprázdno a set by se nezaložil.

Obě migrace: bez kompletního katalogu nedělají nic, opakované spuštění nic nezdvojí,
zásoba setu = nejmenší počet celých sad z dílů (minimálně 1), `down()` set smaže.

## Stránka `/ozvuceni-firemnich-akci-a-konferenci`

Nová položka v `config/landing.php`:

- title: „Ozvučení konference a firemní akce Olomouc: mikrofony, zvuk, světla | Maraka rental“
- kicker „Firemní akce a konference“, nav_label „Firemní akce a konference“
- H1: „Ozvučení konferencí a firemních akcí v Olomouci“
- sety: `set-konference-zaklad`, `set-konference-komplet`, `set-proslovy-a-hudba`,
  `set-dj-party`, `set-ziva-kapela`
- oddíly: Konference a školení; Nasvícení ve firemních barvách; Panelová diskuse; Firemní
  a vánoční večírek; Teambuilding venku; Jak to probíhá
- technika: Sennheiser XSW 2-835 B, AKG WMS40 Mini Dual, DJI Mic 2, dB Technologies
  Opera 12, XR18, Cameo Flat Pro 12 RGBWA, Varytec LED Studio 150 2900K, Varytec Theatre
  Spot 650/1000 Fresnel, Klark Teknik DW 20BR, Lenovo ThinkPad T480 (Windows 11),
  MacBook Pro (macOS), JBL Eon Compact One
- FAQ: cena konference, faktura na firmu, kolik mikrofonů, technik na celou akci,
  notebook na prezentaci

Patička, sitemap a odkazy „Mohlo by vás zajímat“ se doplní samy z konfigurace. Na
homepage štítky „Firemní akce“ a „Konference“ povedou na novou stránku.

## Katalog

Cameo Thunderwash 600 RGBW: skladem 2 ks, v katalogu je 6. Opravit přes admin MCP.

## Testy

Nový soubor `tests/Feature/ConferenceSetsTest.php` (sdílený `SetsDeliveryLandingTest`
upravuje jiné okno):

- migrace základu: složení, cena, kategorie, idempotence, bez katalogu nic, „ušetříte 300“
- migrace kompletu: složení včetně 8× Cameo, cena, „ušetříte 630“, bez Cameo nic
- stránka: 200, H1, oba sety, FAQPage, formulář poptávky, v sitemap; homepage odkazuje
  na stránku ze štítků

## Nasazení

`./deploy-ftp.sh` a migrace přes Údržbu, až po souhlasu a po nasazení úpravy Cameo.
