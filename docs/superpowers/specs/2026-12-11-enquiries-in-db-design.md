# Poptávky z webu v databázi

Datum: 2026-12-11
Stav: návrh ke schválení

## Proč

Formulář „Nezávazná poptávka“ (`POST /poptavka`, `EnquiryController`) dnes poptávku jen
zapíše do logu a pošle e-mailem na `contact.enquiry_notify`. V aplikaci po ní nic nezůstane:
není přehled, co je vyřízené, a rezervace se z poptávky zakládá ručním přepisováním
z Gmailu. Poptávky se proto budou ukládat do DB, v adminu půjde měnit jejich stav a
jedním tlačítkem z nich založit rezervaci. Totéž bude umět admin MCP.

E-mail zůstává jako upozornění.

## Rozhodnutí

Vlastní tabulka `enquiries`, ne „neaktivní rezervace“. Poptávka nemá termín pronájmu,
položky ani cenu (rezervace je v ostré DB vyžaduje: živá DB má u rezervací NOT NULL
sloupce, které migrace vedou jako nullable) a nesmí ovlivnit dostupnost skladu.

## Data

Tabulka `enquiries`, model `App\Models\Enquiry`:

| Sloupec | Typ | Poznámka |
|---|---|---|
| `id` | id | |
| `name` | string(255) | povinné |
| `phone` | string(50), nullable | telefon nebo e-mail je povinný (validace jako dnes) |
| `email` | string(255), nullable | |
| `event_date` | date, nullable | |
| `event_type` | string(100), nullable | |
| `event_place` | string(255), nullable | |
| `message` | text | povinné, max 3000 znaků (jako dnes) |
| `page` | string(2048), nullable | stránka, ze které přišla (referer) |
| `status` | string(20), default `new`, index | viz níže |
| `admin_note` | text, nullable | interní poznámka |
| `reservation_id` | unsignedBigInteger, nullable, index | rezervace založená z poptávky; bez cizího klíče v DB (viz níže) |
| `created_at`, `updated_at` | timestamps | `created_at` = kdy přišla |

Stav je backed enum `App\Enums\EnquiryStatus`:

- `new` – Nová
- `handled` – Vyřízená (i převedená na rezervaci; to poznáme podle `reservation_id`)
- `rejected` – Zamítnutá

Enum dává český popisek a barvu pro Filament (`HasLabel`, `HasColor`).

Vazba: `Enquiry::reservation()` (belongsTo).

`reservation_id` nemá cizí klíč v DB: typ `reservations.id` v ostré DB nemusí odpovídat
migracím, a kdyby vytvoření klíče selhalo, migrace by na hostingu bez SSH skončila v půlce.
Při smazání rezervace proto vazbu vynuluje model (`Reservation::deleted`).

## Web: uložení poptávky

`EnquiryController::store`:

1. Skryté pole proti robotům (`website`) beze změny: nic se neuloží ani neodešle.
2. Validace beze změny.
3. `Enquiry::create($data)` se stavem `new`.
4. `Log::info('Enquiry received', …)` s `id` poptávky.
5. E-mail `EnquiryReceived` jako dnes, navíc s odkazem „Otevřít v adminu“ na detail
   poptávky (URL z `EnquiryResource::getUrl('view', …)`).

Chyby:

- Když selže uložení do DB, chyba se zaloguje (`Log::error` s daty poptávky) a e-mail se
  pošle stejně, jen bez odkazu do adminu. Zákazník vidí stejné poděkování.
- Když selže e-mail, poptávka už je v DB; chyba se zaloguje jako dnes.

`EnquiryReceived` dál přijímá pole; odkaz přibude jako klíč `admin_url` (může chybět).
Šablona `emails/enquiry.blade.php` ho zobrazí, jen když je vyplněný.

## Admin (Filament)

Nový `EnquiryResource` (Filament 5, stejný styl jako `ReservationResource`):

- **Menu:** „Poptávky“, odznak s počtem nových (`getNavigationBadge`).
- **Seznam:** přijato (`created_at`), jméno, telefon, e-mail, datum akce, typ, místo,
  stav (badge), začátek zprávy. Řazení od nejnovější. Filtr podle stavu. Hledání podle
  jména, telefonu a e-mailu. Hromadné smazání (spam).
- **Bez vytváření:** poptávky vznikají jen z webu, stránka Create není.
- **Detail (View):** všechna pole, celá zpráva, stránka původu, odkaz na rezervaci, pokud
  existuje. Akce v hlavičce:
  - „Vytvořit rezervaci“ (skrytá, když už `reservation_id` je),
  - „Vyřízeno“ a „Zamítnout“ (přepnou stav),
  - „Upravit“.
- **Úprava (Edit):** jen `status` a `admin_note`; kontaktní údaje a zpráva jen ke čtení.

### Převod na rezervaci

„Vytvořit rezervaci“ otevře `ReservationResource` Create s `?enquiry={id}`.
`CreateReservation` page:

- Při `mount()` najde poptávku (jen pokud ještě nemá rezervaci) a předvyplní formulář:
  - `name`, `phone`, `email`, `event_type`, `event_place` z poptávky,
  - `note` = „Poptávka #{id}: {zpráva}“, oříznuté na 1000 znaků (limit pole `note`),
  - `start_date` = datum akce 10:00, `end_date` = následující den 10:00, obojí
    pražského času (bez data akce zůstanou prázdné),
  - `is_active` = true, `is_paid` = false, `price` prázdná (doplní se ručně).
- Id poptávky si stránka drží ve vlastnosti, aby přežilo Livewire požadavky.
- V `afterCreate()` nastaví poptávce `reservation_id` a stav `handled`.

Položky se pak přidávají v rezervaci jako dnes (relation manager).

## Admin MCP

Nové nástroje (všechny dědí `BaseTool`, registrace v `AdminServer`):

- **`list-enquiries`**: filtry `status`, `search` (jméno / telefon / e-mail, část
  textu), `limit` (výchozí 25, max 100). Vrací nejnovější první: id, přijato, jméno,
  telefon, e-mail, datum, typ a místo akce, stav, `reservation_id`, prvních 200 znaků
  zprávy.
- **`get-enquiry`**: `id`, vrací všechna pole včetně celé zprávy a `admin_note`.
- **`update-enquiry`**: `id`, volitelně `status`, `admin_note`, `reservation_id`
  (rezervace musí existovat). Mění jen předaná pole.

Úpravy existujících nástrojů (jen admin, veřejný `create-reservation` je dál odmítne):

- **`create-reservation`**: volitelné `enquiry_id`. Poptávka musí existovat a nesmí mít
  rezervaci, jinak nástroj skončí chybou a nic nezaloží. Po založení poptávku propojí a
  přepne na `handled`.
- **`create-reservation`** a **`update-reservation`**: volitelné `extra_items`
  (`[{name, amount}]`, stejný tvar jako repeater „Další věci ze skladu“). Při úpravě
  nahradí celý seznam; prázdné pole ho smaže.
- **`get-reservation`**: vrací i `extra_items`.
- Instrukce `AdminServer` doplní větu o poptávkách a o `extra_items`.

## Nasazení

Nová migrace se v produkci spustí přes Admin → Údržba (migrate), na hostingu není SSH.
Pak `./deploy-ftp.sh` jako obvykle. Stávající sloupce se nemění.

## Testy

Feature testy (PHPUnit třídy v `tests/Feature`, `RefreshDatabase`, běží v DDEV s
`APP_ENV=testing`):

- formulář uloží poptávku se stavem `new` a pošle e-mail s odkazem do adminu,
- poptávka zůstane v DB, i když odeslání e-mailu selže,
- skryté pole proti robotům nic neuloží,
- chybějící telefon i e-mail nic neuloží (dnešní test rozšířený o DB),
- Create rezervace s `?enquiry=` předvyplní formulář a po uložení poptávku propojí a
  přepne na `handled`,
- MCP: `list-enquiries` (filtr stavu, hledání), `get-enquiry`, `update-enquiry`,
  `create-reservation` s `enquiry_id` (propojení i odmítnutí už převedené),
  `extra_items` při vytvoření, úpravě a v `get-reservation`,
- veřejný `create-reservation` odmítne `enquiry_id` a `extra_items`.

## Mimo rozsah

- Zpětný import starších poptávek z e-mailů nebo logu.
- Odpověď zákazníkovi z adminu.
- Automatické mazání starých poptávek (retence osobních údajů).
- Ochrana proti spamu nad rámec skrytého pole.
- Odkaz z detailu rezervace zpět na poptávku.
