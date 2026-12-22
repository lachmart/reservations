# Rezervační karta přímo v konverzaci s Claudem

Datum: 2026-12-22
Stav: schváleno

## Proč

Veřejný MCP server (`/mcp/reservations`) dnes vrací jen text. Zákazník v Claudovi nevidí
fotky, množství se domlouvá větami a kontakt píše do konverzace. Karta v konverzaci
(MCP Apps) umožní vybrat techniku, vidět cenu a volné kusy a odeslat rezervaci na jednom místě.

## Rozhodnutí

- Jen veřejný server. Administrace je případný další krok s vlastní specifikací.
- Jedna karta, která se mění na místě, ne samostatné karty pro katalog, dostupnost a rezervaci.
  Výběr se tak mezi kroky neztratí.
- Bez nového serveru i balíčku: `laravel/mcp` 1.2.1 umí `AppResource` a `#[RendersApp]`.
- Rezervaci dál zakládá stávající `create-reservation` přes `ReservationBooking`. Cena, kontrola
  skladu i e-maily jsou proto stejné jako u košíku na webu.
- `ListProducts` a `CheckProductAvailability` používá i admin server, proto se nemění.
  Kartu otevírá nový nástroj. Klienti bez podpory karet používají dosavadní nástroje.

## Části

| Část | Úloha |
|---|---|
| `app/Mcp/Resources/BookingApp.php` | `AppResource`: HTML karty, CSP a popisky |
| `resources/views/mcp/booking-app.blade.php` | HTML, CSS a JS karty, vše v jednom dokumentu |
| `app/Mcp/Tools/ShowBooking.php` | Nástroj `show-booking`, otevře kartu |
| `app/Mcp/Tools/QuoteBooking.php` | Nástroj `quote-booking`, volá ho jen karta |
| `app/Services/BookingQuote.php` | Výpočet nabídky, společný pro oba nástroje |

`PublicServer` dostane oba nástroje, zdroj a v pokynech větu: až zákazník ví termín a co
potřebuje, zavolej `show-booking`; rezervaci pak odesílá zákazník v kartě a Claude už
`create-reservation` nevolá.

### `show-booking` (volá Claude, jen čte)

- Vstup: `items` (1–8 položek `{product_id, quantity}`), nepovinně termín (`first_day`,
  `last_day`), `delivery_zone`, `event_place`, `event_type`. Jméno, telefon a e-mail nepřijímá.
- Přesné časy (`start_date`, `end_date`) karta nepodporuje; pro ně zůstává `create-reservation`.
- Bez termínu se karta otevře s cenou za den a vyzve k výběru dní.
- Neznámé `product_id` vrátí chybu, aby Claude mohl výběr opravit.

### `quote-booking` (volá jen karta, `Visibility::App`, jen čte)

- Stejný vstup, termín je povinný. Nic neukládá.
- Viditelnost `App` nástroj Claudovi jen nenabízí, není to ochrana. Nástroj proto vrací pouze
  údaje, které jsou veřejné i na webu.
- `McpDiscoveryController` vypisuje do server card všechny nástroje; ty jen pro kartu vynechá.

### Společná odpověď

Oba nástroje vrací `structuredContent` pro kartu a krátký text pro Clauda:

- `term`: první a poslední den, počet dní, popisek; `null` bez termínu,
- `items`: id, název, adresa produktu, fotka (`cardImageUrl()`), cena za den, množství, sklad,
  volné kusy, `is_bundle`, díly setu a `short`,
- `rental_price`, `delivery_price`, `total`, `currency`,
- `zones`: klíč, popisek a cena z `config/contact.php`,
- `event_types`: `ReservationBooking::EVENT_TYPES`,
- `can_book`: termín je zadaný a nic nechybí.

Dostupnost se počítá ze součtu fyzických kusů po rozbalení setů, stejně jako v `book()`.
Když set a samostatná položka sdílejí díl, chybějící kusy se ukážou u obou. U setu jsou volné
kusy počet celých setů, které lze z volných dílů složit.
Cena vychází z `ReservationBooking::price()` a `delivery()`. Doprava bez ceny (`dal`) se do
součtu nezapočítá a karta napíše „dopravu potvrdíme“.

## Karta

1. **Výběr:** termín a položky s fotkou, cenou za den, volnými kusy a volbou množství.
   Množství 0 položku vyřadí, řádek ale zůstane, aby šla vrátit.
2. **Souhrn:** položky, počet dní, doprava, celkem. Chybějící kusy jsou napsané u položky a
   tlačítko **Pokračovat** je do opravy neaktivní.
3. **Kontakt:** jméno, telefon nebo e-mail, místo, typ akce, poznámka, instalace nebo obsluha.
   Tlačítko **Odeslat rezervaci**.
4. **Hotovo:** číslo rezervace, termín, cena, „čeká na potvrzení“ a kontakt na půjčovnu.

- Další produkty se přidávají přes konverzaci: Claude otevře novou kartu s upraveným výběrem.
- Texty jsou česky, bez slov „bedny“ a „topy“.
- Šířka od 320 px, bez vnitřního posouvání, dotykové plochy aspoň 44 px, kontrast WCAG AA,
  ovládání klávesnicí a viditelný fokus.
- Neutrální barvy a písmo se berou z Clauda (světlý i tmavý režim), zelený akcent z webu.
- Při načítání se ukáže kostra karty. Změna množství nebo termínu přepočítá nabídku po 300 ms;
  starší odpověď nesmí přepsat novější.

## Soukromí a bezpečnost

- Kontakt jde z karty rovnou do `create-reservation`. Karta předá Claudovi přes
  `updateModelContext` jen číslo rezervace, termín, položky a cenu.
- Claude se při volání nástroje z karty zákazníka na souhlas neptá. Rezervaci proto odešle
  výhradně klik na **Odeslat rezervaci**, nikdy načtení karty ani zpráva od Clauda.
- Po kliknutí je tlačítko zablokované, aby nevznikly dvě rezervace.
- Data ze serveru se vkládají přes `textContent`, ne `innerHTML`.
- CSP povolí jediný vnější původ, a to pro fotky: původ adresy, ze které je server vydává.
  Skripty a styly jsou v dokumentu.

## Limity

Volání z Clauda přicházejí ze sdílených IP adres Anthropicu, takže dnešní limity na IP
společně čerpají všichni zákazníci v Claudovi.

| Limit | Dnes | Nově |
|---|---|---|
| Požadavky na `/mcp/reservations` z jedné IP | 60 za minutu | 300 za minutu |
| Rezervace z jedné IP | 5 za 10 minut | 30 za 10 minut |
| Rezervace na jeden telefon nebo e-mail | není | 3 za 10 minut |

Limit na kontakt počítá jen vytvořené rezervace. Telefon se porovnává bez mezer a předvolby
+420, e-mail malými písmeny. Klíč obsahuje jen otisk kontaktu. Admin server se nemění.

## Chyby

- **Technika mezitím došla:** `create-reservation` nic neuloží, karta se vrátí na výběr,
  přepočítá dostupnost a vyplněný kontakt zachová.
- **Neplatný kontakt:** hláška u formuláře, údaje zůstanou.
- **Limit:** hláška s telefonem půjčovny.
- **Výpadek při přepočtu:** poslední cena se označí jako neaktuální a nabídne se „Zkusit znovu“.
- **Výpadek při odeslání:** není jisté, zda rezervace vznikla. Karta ji znovu neodešle a požádá
  zákazníka, ať si to ověří v e-mailu nebo po telefonu.

## Testy

- `show-booking` a `quote-booking`: cena shodná s `create-reservation`, sety, sdílené díly,
  nedostatek kusů, termín přes víc dní, doprava bez ceny, neznámý produkt, bez termínu.
- `quote-booking` nic neuloží a nepošle e-mail.
- `tools/list`: `show-booking` odkazuje na kartu, `quote-booking` má viditelnost jen `app`,
  admin server nové nástroje nemá.
- `resources/read`: typ `text/html;profile=mcp-app`, CSP s původem fotek.
- Limity na IP i na kontakt, včetně různých zápisů téhož telefonu.
  Stávající test limitu (5 rezervací z jedné IP) se upraví na nové hodnoty.
- Server card obsahuje `show-booking`, ale ne `quote-booking`.
- Ručně lokálně: celý průchod v testovacím hostiteli na 320 px a na šířku počítače, světlý
  i tmavý režim, klávesnice, všechny chybové stavy.

Testy mažou lokální databázi, takže se spouštějí s `APP_ENV=testing` v DDEV a vývojová data
se předtím zazálohují.

## Nasazení

Po schválení přes `./deploy-ftp.sh`, bez migrace. Potom se v Claudovi přidá vlastní konektor
`https://www.marakarental.cz/mcp/reservations` bez přihlášení a projde se výběr i přepočet.
Zkušební rezervace na produkci jen po domluvě, protože posílá e-maily a blokuje sklad.
Zároveň se doplní `MCP.md` a `public/llms.txt`.

## Mimo rozsah

Karty pro administraci, platba, změna nebo zrušení rezervace, vyhledávání v celém katalogu
uvnitř karty a zařazení do veřejného adresáře konektorů.
