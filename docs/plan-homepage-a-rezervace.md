# Maraka rental — plán úprav homepage a rezervací

Stav k 17. 12. 2026. Zadání k implementaci, výchozí revize 6b318cb. Prioritou je zvýšit objem samostatných pronájmů. Kompletní zajištění akcí zůstává druhou cestou. Zachovat lokální, profesionální tón, současnou identitu a fotky. Nepřidávat lištu výhod ani další dlaždice do rozcestníku.

## 1. Sjednotit termín, cenu a dostupnost

### Potvrzená pravidla

- Zákazník zadává pouze dxatum akce, u vícedenní akce první a poslední den včetně. Předání a vrácení domlouvá Maraka individuálně. Neúčtovat je a automaticky neblokovat sousední dny.
- Jedna sobotní oslava je jeden den i při předání v pátek a vrácení v neděli. Třídenní konference pátek až neděle je za tři dny. U jedné večerní akce přes půlnoc zadat den konání, nepřidávat den kvůli nočnímu ukončení.
- Ceny jsou konečné. Maraka není plátcem DPH. Dopravu podle výběru uvést samostatně, instalaci a obsluhu nacenit individuálně. Neprezentovat součet půjčovného jako cenu včetně neobjednaných služeb.
- Sousední akce jsou možné. Předání techniky mezi nimi potvrdí tým při domluvě. Dostupnost v katalogu není příslib konkrétního času výdeje.

### Návrh implementace

1. V katalogu, detailu i košíku používat „Termín akce“. Jeden den musí jít vybrat přímo bez zadávání následujícího dne. Nabídnout volby „Zítra“, „V sobotu“, „Pá–Ne · 3 dny“ a „7 dní“. Pro dnešek viditelně nabídnout telefonickou domluvu. Zobrazit počet placených dní u volby i v souhrnu.
2. Sjednotit výpočet v app/Services/ReservationBooking.php, webovém a API CartControlleru. Počítat kalendářní dny v Europe/Prague. Nepoužívat zaokrouhlení rozdílu minut na 24hodinové bloky.
3. Pro nové rezervace z kalendáře převést vstup jednou na interval od půlnoci prvního dne do půlnoci po posledním dni, přičemž koncový okamžik do intervalu nepatří. To odpovídá současným podmínkám překryvu v app/Models/Product.php. Při zobrazení převést zpět na poslední den akce. Rozlišit tyto termíny od existujících časových rezervací a klientů API/MCP, kteří posílají konkrétní časy. Zachovat historické ceny a termíny. U starých košíků vyžádat nové potvrzení termínu bez ztráty položek.
4. Při kontrole skladu zohlednit maximální souběžně rezervované množství. Současná metoda reservedAmountBetween sčítá všechny překryvy i v různých dnech. Například při skladu 2 ks a samostatných rezervacích 1 ks na sobotu a 1 ks na neděli je na oba dny stále volný 1 ks. Ověřit i komponenty setů a kontrolu při finálním uložení.
5. Ověřit katalog, detail, košík, potvrzovací e-mail, PDF, administraci, API a nástroje MCP včetně dokumentace. Zákazník ani obsluha nesmí vidět neděli jako den akce při výběru samotné soboty.

### Akceptační scénáře

Při sazbě 950 Kč/den za jeden set a osobním odběru:

| Výběr | Účtování | Dostupnost stejného kusu |
| --- | ---: | --- |
| Sobota | 950 Kč | Pátek a neděle nejsou automaticky blokované |
| Sobota až neděle | 1 900 Kč | Obsazeny oba dny |
| Pátek až neděle | 2 850 Kč | Obsazeny tři dny |
| Jedna neděle se změnou času | 950 Kč | Obsazena pouze neděle |

Ověřit také dva kusy, změnu termínu, konec roku, zpětný interval, souběh setu a samostatného produktu, navazující rezervace a rozdíl mezi sazbou za den a cenou za termín. Zveřejnit texty o účtování současně s funkčním výpočtem.

## 2. Zpřehlednit homepage a výběr techniky

- Zachovat úvodní fotku, H1 s Olomoucí a primární odkaz na katalog. Vedle něj ponechat „Poptat zajištění akce“. Do úvodu navrhuji text „Techniku vám při předání ukážeme a vysvětlíme zapojení. Pokud chcete nechat zvuk a světla na nás, přivezeme vybavení a postaráme se o obsluhu po celou akci.“
- V sekci O nás uvést začátky v roce 2016, Martina, Radima a Kamila. Mluvit za tým v první osobě. Zachovat současné reference a samostatně popsanou spolupráci s GroundSoundem. Neslibovat pokrytí celé Moravy ani větší kapacitu konkrétní sestavy Nexo.
- „Co chystáte?“ ponechat jako šest odkazů. Výchozí dvojice pro desktop jsou „Svatby / Plesy a společenské akce“, „Sportovní akce / Oslavy a večírky“, „Firemní akce a konference / Kapely“. Změřit skutečné délky po načtení fontů a upravit pořadí podle šířky. Na telefonu jeden odkaz na řádek, bez lomítek. Zkontrolovat i tablet, zvětšené písmo a dlouhé názvy.
- Přidat stránku Oslavy a večírky s výběrem sestavy pro mluvené slovo, hudbu z mobilu a tanec, možnostmi venku a konkrétním příkladem účtování sobotní oslavy. Ověřit vlastnosti podle produktů. Předvyplnit typ „Oslava / narozeniny“. Doplnit sitemap a interní odkazy. Stránku pronájmu reproduktorů zachovat včetně URL, odkázat z kategorie Zvuk a patičky.
- Použít názvy „Pódiová technika“ a „Elektro a rozvody“ bez změny URL. Opravit skloňování počtů a zjednodušit obrázek kategorie Sety.
- Na homepage zobrazit u setů krátký název, skutečný obsah, cenu za den a přidání do košíku. Odstranit opakovaná označení Set/SETY. Zachovat názvy v katalogu a zarovnání cen i u tisícových částek.
- V „Jak to probíhá“ vysvětlit výběr, domluvu předání a pomoc během akce. Odkázat na návody u vybavení, kde skutečně jsou.

## 3. Praktické informace a poptávka

- FAQ pokryje účtování na příkladu víkendu, výdej ze dvou skladů v Olomouci po domluvě, možnost dovozu, vysvětlení zapojení, návody a telefonickou pomoc během akce. Výdej ještě dnes je možný podle dostupnosti po telefonické domluvě. Nezveřejňovat adresy skladů a nezaměňovat sídlo s místem výdeje.
- Uvést „Ceny jsou konečné. Nejsme plátci DPH.“ u cen a souhrnu. Platba hotově nebo převodem na fakturu s QR kódem. Bez záloh; vratná kauce jen výjimečně (např. Silvestr, citlivá technika) a vždy oznámená předem.
- Na stránce plesů uvést orientační cenu za zajištění menšího plesu 10 000–20 000 Kč podle délky produkce a počtu lidí potřebných k zajištění akce. Odlišit ji od ceny samotné techniky.
- Poptávkový formulář zkrátit na mobilu. Doplnit nepovinný počet hostů včetně uložení, administrace a e-mailu. U kontaktu vysvětlit, že stačí telefon nebo e-mail. Kontrolovat v prohlížeči i na serveru. Zachovat rozepsané hodnoty.
- Pokud uložení i odeslání e-mailu selžou, nepotvrzovat přijetí. Zachovat údaje pro opakování a nabídnout telefon. Otestovat všechny čtyři kombinace výsledků. Omezit logování osobních údajů i u chyb.
- Zlepšit pořadí fokusu po otevření nabídky Technika a aktualizovat přístupný popisek košíku po změně počtu položek.

## 4. Ověření před vydáním

- U revize 6b318cb už jsou v repozitáři změny pro ceny ve FAQ, úzký kalendář a test homepage. Ověřit regresními testy.
- Spustit testy nad izolovanou databází a produkční build. Projít mobil 320 a 390 px, tablet 768 px a desktop 1024 a 1440 px, světlý a tmavý režim i klávesnici.
- Vyzkoušet cestu z homepage až po testovací rezervaci mimo produkci. Porovnat cenu, obsazenost a termín ve všech výstupech. Zkontrolovat sitemap, canonical a dostupnost původní stránky reproduktorů.
- Po nasazení ověřit živý web bez odeslání skutečné rezervace nebo poptávky. Zvlášť uvést výsledky testů a neověřené scénáře.
