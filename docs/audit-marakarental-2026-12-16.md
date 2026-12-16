# Maraka Rental | Zadání oprav po auditu z 16. 12. 2026

Oprav následujících devět bodů v projektu Laravel, Blade, Tailwind a Vite. Zachovej současný vizuální styl, české texty a rozpracované změny uživatele. Rozsah je oprava konkrétních problémů bez redesignu. Níže popsané chování pochází z auditu [veřejného webu](https://www.marakarental.cz/). Před úpravou ověř aktuální stav. Ceny, počty a obsah katalogu se mohou měnit. Cesty k souborům jsou relativní ke kořeni repozitáře.

## Výchozí stav a sitemap

V uloženém průchodu [sitemap](https://www.marakarental.cz/sitemap.xml) všech 140 URL odpovědělo HTTP 200. Každá měla jeden H1, title, meta description a canonical odpovídající vlastní URL po sjednocení koncového lomítka. Title ani meta description se mezi těmito stránkami neopakovaly. To nedokládá skutečnou indexaci Googlem. Problém se stránkováním v bodě 6 se týká dalších odkazů nalezených při procházení katalogu.

## 1. Košík maže rozepsané údaje a mění cenu | nejvyšší priorita

**Reprodukce.** Přidej do [košíku](https://www.marakarental.cz/cart) produkt s více dostupnými kusy, např. Shure SM58. Vyplň jméno, typ akce a poznámku, zvol osobní odběr a zaškrtni obsluhu. Změň počet kusů. Zopakuj se změnou termínu. Při auditu se formulář resetoval včetně dopravy. Přechod z osobního odběru na výchozí dovoz přidal 600 Kč vedle změny půjčovného.

**Příčina.** V `resources/views/cart/index.blade.php` funkce `refreshCartRoot()` přepisuje obsah celého `#cart-root` včetně formuláře.

**Hotovo, když** se aktualizují položky, termín, dostupnost a ceny, ale všechny rozepsané údaje i volby zůstanou zachované. Preferuj ponechání formuláře v DOM. Ověř také odebrání jedné ze dvou položek, vyprázdnění košíku, rychlé opakované klikání a opakované otevření kalendáře. Cena musí odpovídat aktuálnímu výběru.

## 2. Předvolba Víkend vybírá čtvrtek až sobotu | vysoká priorita

V [katalogu](https://www.marakarental.cz/products) klikni na Víkend. V `resources/views/partials/term.blade.php` se posun do pátku spočítá od zítřka a přičte k dnešku.

**Hotovo, když** datum v kalendáři, URL i odeslaných hodnotách odpovídá pátku až neděli. Počítej od stejného výchozího dne. Pokud platí nejdřívější začátek zítra, ve čtvrtek vyber zítřek a v pátek až další pátek. Otestuj všech sedm dnů týdne a přelom měsíce i roku.

## 3. Změna termínu zahodí vyhledávání a historii nelze spolehlivě obnovit | vysoká priorita

Vyhledej **SM58**, změň řazení, počkej na výsledky a vyber termín. Formulář termínu používá staré hodnoty filtrů. Samostatně vyzkoušej dvě různá hledání a tlačítka Zpět a Vpřed. Obnoví se seznam, ale pole může stále ukazovat jiný dotaz.

**Kde hledat.** `resources/views/products/index.blade.php`, `resources/views/partials/term.blade.php`, `resources/js/app.js`. Zkontroluj i programatické odeslání přes `form.submit()`, které přeskočí událost submit.

**Hotovo, když** URL, dotaz, řazení, kategorie, aktivní filtry, termín a seznam souhlasí po ruční volbě data, předvolbě, stránkování, návratu historií i obnovení stránky. Při změně filtru začni na první stránce. Pomalá starší odpověď nesmí přepsat novější výsledky.

## 4. Počet položek neodpovídá výsledkům | vysoká priorita

Při hledání **SM58** zůstalo v záhlaví 109 položek, přestože se zobrazily dva výsledky. AJAX nahrazuje jen `#products-list`, počet je mimo něj.

**Kde hledat.** `resources/views/products/index.blade.php`, `resources/views/products/_list.blade.php`, `app/Http/Controllers/ProductController.php`.

**Hotovo, když** se počet aktualizuje spolu s výsledky i při pohybu historií. Použij celkový počet odpovídajících položek z paginátoru. Ověř 0, 1, 2–4 a více položek, české skloňování a výsledek přes více stránek. Změnu počtu zpřístupni čtečkám.

## 5. Poptávka ztrácí kontext konkrétní služby

Na [firemních akcích](https://www.marakarental.cz/ozvuceni-firemnich-akci-a-konferenci) se objevuje svatební příklad. Odkaz Poptávka v hlavičce vede na homepage i ze stránky s vlastním formulářem. Porovnej [plesy](https://www.marakarental.cz/ozvuceni-plesu) a sport, kde už je v konfiguraci konkrétní typ a příklad.

**Kde hledat.** `config/landing.php`, `resources/views/partials/enquiry-form.blade.php`, `resources/views/layouts/app.blade.php`.

**Hotovo, když** svatba, firemní akce a kapela předvyberou odpovídající existující typ a nabídnou relevantní příklad. Pronájem reproduktorů nech neutrální. Poptávka vede na místní formulář, pokud existuje, jinak na formulář na homepage. Při chybě validace zachovej vlastní volbu zákazníka.

## 6. Další stránky katalogu mají canonical první stránky

Otevři přímo [druhou stránku katalogu](https://www.marakarental.cz/products?page=2) a porovnej zdroj HTML s první. V auditu bylo v interních odkazech 17 různých adres s parametrem page. V `resources/views/products/index.blade.php` se canonical staví pouze z adresy katalogu a případné kategorie.

**Hotovo, když** běžné stránkování katalogu i kategorie odkazuje canonicalem na vlastní stránku včetně `page=N` pro N > 1. První stránka má čistou URL. Ověř výsledné HTML v `resources/views/layouts/app.blade.php`, včetně správného kódování znaků v URL. Zvlášť posuď hledání, řazení a termíny, aby nevznikaly zbytečné indexovatelné kombinace. Není nutné plošně přidávat parametry do sitemap.

## 7. Na mobilu se část kategorií snadno přehlédne | nález z UI

V šířce 320 a 390 px otevři katalog. Kategorie jsou v jediném vodorovně posuvném řádku s `overflow-x-auto` v `resources/views/products/index.blade.php`. Některé volby jsou mimo obrazovku. Riziko přehlédnutí je úsudek z kontroly rozhraní, jeho vliv na objednávky nebyl měřen.

**Hotovo, když** jsou všechny kategorie snadno dohledatelné i bez znalosti vodorovného gesta. Vyzkoušej zalamování nebo kompaktní mřížku. Zachovej čitelné názvy, počty, aktivní stav a ovládání klávesnicí. Ověř mobil i desktop.

## 8. Svatby zaměňují ceny a požadavky na elektřinu | vysoká priorita

Na [stránce svateb](https://www.marakarental.cz/ozvuceni-svatby-olomouc) spojuje FAQ obřad a proslovy pod cenu od 950 Kč a obecně požaduje zásuvku na zahradě. V době auditu stál [Set Proslovy a hudba](https://www.marakarental.cz/products/set-proslovy-a-hudba) 950 Kč/den a vyžadoval napájení. [Set Svatební obřad](https://www.marakarental.cz/products/set-svatebni-obrad) stál 1 300 Kč/den a fungoval na baterie. Zákazník plánující obřad bez elektřiny může vybrat nesprávný set.

**Kde hledat.** `config/landing.php`, `config/seo.php`, `app/Http/Controllers/LandingController.php`, `resources/views/home.blade.php`.

**Hotovo, když** úvod, FAQ, produktové karty a strukturovaná data shodně rozlišují oba sety, napájení a příplatky. Ověř i to, že volitelný subwoofer u DJ setu nepůsobí jako součást základní ceny. Částky čerpej z aktuálního katalogu a konfigurace dopravy, případně odkaž na cenu u konkrétní karty. Neměň ceny produktů podle tohoto reportu.

## 9. Chybějící fotografie a velké soubory v kartách

V uloženém HTML 42 ze 109 produktových detailů nemělo obrázek ze storage. Příkladem je [Nexo rack](https://www.marakarental.cz/products/nexo-rack). Jde o výsledek kontroly výstupu webu, nikoli inventuru souborů v administraci. U části vyfocených produktů karty načítaly originály kolem 2 MB.

**Kde hledat.** `app/Models/Product.php`, `app/Http/Controllers/HomeController.php`, `resources/views/partials/product-card.blade.php`, `resources/views/partials/product-placeholder.blade.php`, `resources/views/products/show.blade.php`.

**Hotovo, když** katalog a homepage používají přiměřeně velké náhledy i u dříve nahraných fotek. Zachovej originál pro zvětšení, bezpečný návrat k originálu při chybějící konverzi a obrázky převzaté ze součástí setu. Zkontroluj skutečné velikosti přenosů a dostupnost náhledů po nasazení. U položek bez fotky použij kompaktní zobrazení bez slibu „Fotka bude doplněna“. Nezaměňuj ilustraci za fotku konkrétní techniky. Chybějící originály uveď jako samostatný obsahový úkol.

## Ověření a předání

1. Zkontroluj stav Gitu a projektové pokyny. Zachovej cizí změny. Doplň regresní testy. PHP testy spusť nad izolovanou testovací databází, poté proveď produkční build frontendu.
2. V reálném prohlížeči ověř zejména body 1–5 a 7 na mobilu a desktopu. U bodů 6 a 8 porovnej serverové HTML a strukturovaná data. U bodu 9 změř přenos obrázků před a po.
3. Po úspěšných testech podle původního zadání proveď push a deploy dle projektových instrukcí. Na produkci zopakuj kontrolu sitemap a nákupního průchodu v oddělené relaci bez odeslání skutečné rezervace nebo poptávky.
4. Výsledek popiš po bodech. Odliš provedené změny, výsledky testů, stav nasazení a vše, co zůstává neověřené.
