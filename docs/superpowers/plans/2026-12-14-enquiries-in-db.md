# Poptávky z webu v databázi – implementační plán

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Poptávky z formuláře `/poptavka` se ukládají do DB, v adminu jde měnit jejich stav a převést je na rezervaci a admin MCP je umí vypsat, upravit a převést (včetně `extra_items` u rezervací).

**Architecture:** Nová tabulka `enquiries` s modelem `Enquiry` a enumem `EnquiryStatus`. Model nese i logiku převodu (`reservationDefaults()`, `markConverted()`), kterou sdílí Filament stránka nové rezervace a MCP nástroj `create-reservation`. Kontroler formuláře nejdřív ukládá, pak posílá e-mail s odkazem do adminu; selhání jednoho nezastaví druhé.

**Tech Stack:** Laravel 13, Filament 5.11, Livewire, laravel/mcp, PHPUnit feature testy v DDEV (MariaDB).

**Spec:** `docs/superpowers/specs/2026-12-11-enquiries-in-db-design.md`

## Global Constraints

- Testy: `ddev exec 'APP_ENV=testing php artisan test --filter=<Název>'`. Bez `APP_ENV=testing` padají POSTy na 419. Testy běží proti lokální MariaDB a `RefreshDatabase` smaže lokální data.
- Nikdy nespouštět `php artisan route:cache` (MCP routy jsou closures).
- Ostrá DB: `reservations.email`, `phone`, `note` jsou NOT NULL – ukládat `''`, ne `null`.
- `enquiries.reservation_id` bez cizího klíče v DB; vazbu při smazání rezervace vynuluje model.
- MCP nástroje dědí `App\Mcp\Tools\BaseTool` a implementují `run(array $arguments): Response`; chyby vracet `Response::error(...)`, ne výjimkou.
- Časy rezervací jsou pražský „nástěnný“ čas uložený bez převodu (`'Y-m-d H:i:s'`).
- Stavy poptávky: `new` (Nová), `handled` (Vyřízená), `rejected` (Zamítnutá).
- Poznámka rezervace má max 1000 znaků; zpráva poptávky max 3000.
- Texty pro uživatele česky, komentáře v kódu anglicky (jako zbytek repa).
- Práce na větvi `feature/enquiries-in-db`, ne na `main`. Commity jen se souhlasem uživatele.

## Struktura souborů

| Soubor | Akce | Odpovědnost |
|---|---|---|
| `app/Enums/EnquiryStatus.php` | nový | stavy poptávky, český popisek a barva pro Filament |
| `database/migrations/2026_12_14_000000_create_enquiries_table.php` | nový | tabulka `enquiries` |
| `app/Models/Enquiry.php` | nový | model, předvyplnění rezervace, převod, výstup pro MCP |
| `database/factories/EnquiryFactory.php` | nový | továrna pro testy |
| `app/Models/Reservation.php` | úprava | při smazání vynulovat `enquiries.reservation_id` |
| `app/Filament/Resources/EnquiryResource.php` (+ `Pages/`) | nový | seznam, detail s akcemi, úprava stavu a poznámky |
| `app/Http/Controllers/EnquiryController.php` | úprava | uložit, pak poslat e-mail s odkazem |
| `resources/views/emails/enquiry.blade.php` | úprava | odkaz „Otevřít poptávku v adminu“ |
| `app/Filament/Resources/ReservationResource/Pages/CreateReservation.php` | úprava | předvyplnění z `?enquiry=` a propojení po uložení |
| `app/Mcp/Tools/ListEnquiries.php`, `GetEnquiry.php`, `UpdateEnquiry.php` | nový | MCP nástroje pro poptávky |
| `app/Mcp/Tools/CreateReservation.php`, `AdminCreateReservation.php` | úprava | `enquiry_id`, `extra_items` (jen admin) |
| `app/Mcp/Tools/UpdateReservation.php`, `GetReservation.php` | úprava | `extra_items` |
| `app/Mcp/Servers/AdminServer.php`, `MCP.md` | úprava | registrace nástrojů, instrukce, dokumentace |
| `tests/Feature/EnquiryModelTest.php` | nový | model |
| `tests/Feature/EnquiryAdminTest.php` | nový | Filament: poptávky a převod |
| `tests/Feature/EnquiryAndSeoTest.php` | úprava | ukládání z webu |
| `tests/Feature/McpAdminEnquiriesTest.php` | nový | MCP poptávky, `enquiry_id`, `extra_items` |
| `tests/Feature/McpPublicServerTest.php` | úprava | veřejný server odmítne `enquiry_id` a `extra_items` |
| `tests/Feature/AdminPanelSmokeTest.php` | úprava | stránky poptávek ve smoke testu |

---

### Task 1: Datová vrstva (enum, migrace, model, továrna)

**Files:**
- Create: `app/Enums/EnquiryStatus.php`
- Create: `database/migrations/2026_12_14_000000_create_enquiries_table.php`
- Create: `app/Models/Enquiry.php`
- Create: `database/factories/EnquiryFactory.php`
- Modify: `app/Models/Reservation.php` (přidat `booted()`)
- Test: `tests/Feature/EnquiryModelTest.php`

**Interfaces:**
- Consumes: `App\Models\Reservation`
- Produces:
  - `enum App\Enums\EnquiryStatus: string { New = 'new'; Handled = 'handled'; Rejected = 'rejected'; getLabel(): string; getColor(): string }`
  - `App\Models\Enquiry` (fillable: `name, phone, email, event_date, event_type, event_place, message, page, status, admin_note, reservation_id`; casts: `event_date` → date, `status` → `EnquiryStatus`)
  - `Enquiry::reservation(): BelongsTo`
  - `Enquiry::reservationDefaults(): array` – klíče `name, phone, email, event_type, event_place, note, start_date, end_date, is_active, is_paid`
  - `Enquiry::markConverted(Reservation $reservation): void`
  - `Enquiry::factory()`

- [ ] **Step 0: Větev**

```bash
git switch -c feature/enquiries-in-db
```

- [ ] **Step 1: Napsat padající testy**

`tests/Feature/EnquiryModelTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Enums\EnquiryStatus;
use App\Models\Enquiry;
use App\Models\Reservation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnquiryModelTest extends TestCase
{
    use RefreshDatabase;

    private function reservation(): Reservation
    {
        return Reservation::factory()->create([
            'phone' => '1', 'start_date' => '2027-07-06 10:00', 'end_date' => '2027-07-07 10:00',
            'is_active' => true, 'is_paid' => false,
        ]);
    }

    public function test_a_new_enquiry_has_status_new(): void
    {
        $enquiry = Enquiry::create(['name' => 'Jana', 'phone' => '777', 'message' => 'Svatba']);

        $this->assertSame(EnquiryStatus::New, $enquiry->status);
        $this->assertSame(EnquiryStatus::New, $enquiry->fresh()->status);
    }

    public function test_reservation_defaults_come_from_the_enquiry(): void
    {
        $enquiry = Enquiry::factory()->create([
            'name' => 'Jan Huryta',
            'phone' => '775859171',
            'email' => 'jan@example.com',
            'event_date' => '2026-12-12',
            'event_type' => 'Oslava / narozeniny',
            'event_place' => 'Malá Morávka',
            'message' => 'Potřeboval bych 2x eon compact',
        ]);

        $this->assertSame([
            'name' => 'Jan Huryta',
            'phone' => '775859171',
            'email' => 'jan@example.com',
            'event_type' => 'Oslava / narozeniny',
            'event_place' => 'Malá Morávka',
            'note' => "Poptávka #{$enquiry->id}: Potřeboval bych 2x eon compact",
            'start_date' => '2026-12-12 10:00:00',
            'end_date' => '2026-12-13 10:00:00',
            'is_active' => true,
            'is_paid' => false,
        ], $enquiry->reservationDefaults());
    }

    public function test_without_an_event_date_the_term_stays_empty(): void
    {
        $defaults = Enquiry::factory()->create(['event_date' => null])->reservationDefaults();

        $this->assertNull($defaults['start_date']);
        $this->assertNull($defaults['end_date']);
    }

    public function test_a_long_message_is_cut_to_fit_the_reservation_note(): void
    {
        $note = Enquiry::factory()->create(['message' => str_repeat('a', 3000)])->reservationDefaults()['note'];

        $this->assertSame(1000, mb_strlen($note));
        $this->assertStringEndsWith('…', $note);
    }

    public function test_mark_converted_links_the_reservation_and_closes_the_enquiry(): void
    {
        $enquiry = Enquiry::factory()->create();
        $reservation = $this->reservation();

        $enquiry->markConverted($reservation);
        $enquiry->refresh();

        $this->assertSame($reservation->id, $enquiry->reservation_id);
        $this->assertSame(EnquiryStatus::Handled, $enquiry->status);
        $this->assertTrue($enquiry->reservation->is($reservation));
    }

    public function test_deleting_the_reservation_unlinks_the_enquiry(): void
    {
        $enquiry = Enquiry::factory()->create();
        $reservation = $this->reservation();
        $enquiry->markConverted($reservation);

        $reservation->delete();

        $this->assertNull($enquiry->fresh()->reservation_id);
        $this->assertSame(EnquiryStatus::Handled, $enquiry->fresh()->status);
    }
}
```

- [ ] **Step 2: Ověřit, že testy padají**

Run: `ddev exec 'APP_ENV=testing php artisan test --filter=EnquiryModelTest'`
Expected: FAIL – `Class "App\Models\Enquiry" not found`.

- [ ] **Step 3: Enum**

`app/Enums/EnquiryStatus.php`:

```php
<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Where an enquiry ("poptávka") from the website stands. */
enum EnquiryStatus: string implements HasLabel, HasColor
{
    case New = 'new';
    case Handled = 'handled';
    case Rejected = 'rejected';

    public function getLabel(): string
    {
        return match ($this) {
            self::New => 'Nová',
            self::Handled => 'Vyřízená',
            self::Rejected => 'Zamítnutá',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::New => 'warning',
            self::Handled => 'success',
            self::Rejected => 'gray',
        };
    }
}
```

- [ ] **Step 4: Migrace**

`database/migrations/2026_12_14_000000_create_enquiries_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Enquiries ("poptávky") sent from the website form. reservation_id has no
 * foreign key on purpose: the live reservations table drifted from the
 * migrations, and a failed constraint would leave this migration half-done on
 * hosting without SSH. Reservation::deleted() clears the link instead.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('enquiries')) {
            return;
        }

        Schema::create('enquiries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone', 50)->nullable();
            $table->string('email')->nullable();
            $table->date('event_date')->nullable();
            $table->string('event_type', 100)->nullable();
            $table->string('event_place')->nullable();
            $table->text('message');
            $table->string('page', 2048)->nullable();
            $table->string('status', 20)->default('new')->index();
            $table->text('admin_note')->nullable();
            $table->unsignedBigInteger('reservation_id')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enquiries');
    }
};
```

- [ ] **Step 5: Model**

`app/Models/Enquiry.php`:

```php
<?php

namespace App\Models;

use App\Enums\EnquiryStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A "poptávka" sent from the website form: the customer asks instead of
 * building a cart. The admin (Filament or MCP) turns it into a reservation.
 */
class Enquiry extends Model
{
    use HasFactory;

    /** Longest note the reservation form accepts. */
    public const NOTE_LIMIT = 1000;

    protected $fillable = [
        'name',
        'phone',
        'email',
        'event_date',
        'event_type',
        'event_place',
        'message',
        'page',
        'status',
        'admin_note',
        'reservation_id',
    ];

    protected $attributes = [
        'status' => 'new',
    ];

    protected $casts = [
        'event_date' => 'date',
        'status' => EnquiryStatus::class,
        'reservation_id' => 'integer',
    ];

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    /**
     * Values for a new reservation made from this enquiry. The term is a guess
     * (event day 10:00 to the next day 10:00) for the admin to adjust.
     *
     * @return array<string, mixed>
     */
    public function reservationDefaults(): array
    {
        $start = $this->event_date?->copy()->setTime(10, 0);

        return [
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'event_type' => $this->event_type,
            'event_place' => $this->event_place,
            'note' => Str::limit("Poptávka #{$this->id}: {$this->message}", self::NOTE_LIMIT - 1, '…'),
            'start_date' => $start?->format('Y-m-d H:i:s'),
            'end_date' => $start?->copy()->addDay()->format('Y-m-d H:i:s'),
            'is_active' => true,
            'is_paid' => false,
        ];
    }

    /** Link the reservation made from this enquiry and close the enquiry. */
    public function markConverted(Reservation $reservation): void
    {
        $this->update([
            'reservation_id' => $reservation->id,
            'status' => EnquiryStatus::Handled,
        ]);
    }
}
```

- [ ] **Step 6: Továrna**

`database/factories/EnquiryFactory.php`:

```php
<?php

namespace Database\Factories;

use App\Models\Enquiry;
use Illuminate\Database\Eloquent\Factories\Factory;

class EnquiryFactory extends Factory
{
    protected $model = Enquiry::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => '+420 777 123 456',
            'email' => fake()->safeEmail(),
            'event_date' => '2027-06-12',
            'event_type' => 'Svatba',
            'event_place' => 'Olomouc',
            'message' => 'Ozvučení pro 100 hostů.',
        ];
    }
}
```

- [ ] **Step 7: Vynulování vazby při smazání rezervace**

V `app/Models/Reservation.php` přidat za `reservationItems()`:

```php
    protected static function booted(): void
    {
        // enquiries.reservation_id has no foreign key (see the enquiries
        // migration), so clear the link here.
        static::deleted(function (Reservation $reservation): void {
            Enquiry::where('reservation_id', $reservation->id)->update(['reservation_id' => null]);
        });
    }
```

- [ ] **Step 8: Ověřit, že testy procházejí**

Run: `ddev exec 'APP_ENV=testing php artisan test --filter=EnquiryModelTest'`
Expected: PASS (6 testů).

- [ ] **Step 9: Commit**

```bash
git add app/Enums/EnquiryStatus.php database/migrations/2026_12_14_000000_create_enquiries_table.php app/Models/Enquiry.php app/Models/Reservation.php database/factories/EnquiryFactory.php tests/Feature/EnquiryModelTest.php docs/superpowers
git commit -m "Store website enquiries: enquiries table, model and status enum"
```

---

### Task 2: Admin – sekce Poptávky (EnquiryResource)

**Files:**
- Create: `app/Filament/Resources/EnquiryResource.php`
- Create: `app/Filament/Resources/EnquiryResource/Pages/ListEnquiries.php`
- Create: `app/Filament/Resources/EnquiryResource/Pages/ViewEnquiry.php`
- Create: `app/Filament/Resources/EnquiryResource/Pages/EditEnquiry.php`
- Modify: `tests/Feature/AdminPanelSmokeTest.php` (seznam stránek)
- Test: `tests/Feature/EnquiryAdminTest.php`

**Interfaces:**
- Consumes: `Enquiry`, `EnquiryStatus`, `Enquiry::markConverted()` (Task 1); `ReservationResource::getUrl()`
- Produces:
  - `App\Filament\Resources\EnquiryResource` se stránkami `index` (`/admin/enquiries`), `view` (`/admin/enquiries/{record}`), `edit` (`/admin/enquiries/{record}/edit`); žádná `create`
  - `EnquiryResource::getNavigationBadge(): ?string`
  - akce na `ViewEnquiry`: `createReservation` (URL `ReservationResource::getUrl('create', ['enquiry' => $id])`), `markHandled`, `reject`, `edit`

- [ ] **Step 1: Napsat padající testy**

`tests/Feature/EnquiryAdminTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Enums\EnquiryStatus;
use App\Filament\Resources\EnquiryResource;
use App\Filament\Resources\EnquiryResource\Pages\EditEnquiry;
use App\Filament\Resources\EnquiryResource\Pages\ViewEnquiry;
use App\Models\Enquiry;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EnquiryAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    private function reservation(): Reservation
    {
        return Reservation::factory()->create([
            'phone' => '1', 'start_date' => '2027-07-06 10:00', 'end_date' => '2027-07-07 10:00',
            'is_active' => true, 'is_paid' => false,
        ]);
    }

    public function test_enquiry_pages_render_and_there_is_no_create_page(): void
    {
        $enquiry = Enquiry::factory()->create(['name' => 'Jan Huryta', 'message' => 'Potřeboval bych 2x eon compact']);

        $this->get('/admin/enquiries')->assertOk()->assertSee('Jan Huryta');
        $this->get("/admin/enquiries/{$enquiry->id}")->assertOk()->assertSee('Potřeboval bych 2x eon compact');
        $this->get("/admin/enquiries/{$enquiry->id}/edit")->assertOk();
        $this->get('/admin/enquiries/create')->assertNotFound();
    }

    public function test_navigation_badge_counts_new_enquiries(): void
    {
        $this->assertNull(EnquiryResource::getNavigationBadge());

        Enquiry::factory()->count(2)->create();
        Enquiry::factory()->create(['status' => EnquiryStatus::Handled]);

        $this->assertSame('2', EnquiryResource::getNavigationBadge());
    }

    public function test_enquiry_can_be_marked_handled_and_rejected(): void
    {
        $enquiry = Enquiry::factory()->create();

        Livewire::test(ViewEnquiry::class, ['record' => $enquiry->id])->callAction('markHandled');
        $this->assertSame(EnquiryStatus::Handled, $enquiry->fresh()->status);

        Livewire::test(ViewEnquiry::class, ['record' => $enquiry->id])->callAction('reject');
        $this->assertSame(EnquiryStatus::Rejected, $enquiry->fresh()->status);
    }

    public function test_create_reservation_is_offered_until_the_enquiry_is_converted(): void
    {
        $enquiry = Enquiry::factory()->create();

        Livewire::test(ViewEnquiry::class, ['record' => $enquiry->id])
            ->assertActionVisible('createReservation');

        $enquiry->markConverted($this->reservation());

        Livewire::test(ViewEnquiry::class, ['record' => $enquiry->id])
            ->assertActionHidden('createReservation');
    }

    public function test_edit_changes_only_status_and_note(): void
    {
        $enquiry = Enquiry::factory()->create(['name' => 'Jan Huryta']);

        Livewire::test(EditEnquiry::class, ['record' => $enquiry->id])
            ->fillForm(['status' => EnquiryStatus::Rejected->value, 'admin_note' => 'Spam'])
            ->call('save')
            ->assertHasNoFormErrors();

        $enquiry->refresh();
        $this->assertSame(EnquiryStatus::Rejected, $enquiry->status);
        $this->assertSame('Spam', $enquiry->admin_note);
        $this->assertSame('Jan Huryta', $enquiry->name);
    }
}
```

V `tests/Feature/AdminPanelSmokeTest.php` v `test_every_admin_page_renders()`:
- za `$item = ReservationItem::create(...)` přidat `$enquiry = \App\Models\Enquiry::factory()->create();`
- do pole `$pages` přidat řádek:

```php
            '/admin/enquiries', "/admin/enquiries/{$enquiry->id}", "/admin/enquiries/{$enquiry->id}/edit",
```

- [ ] **Step 2: Ověřit, že testy padají**

Run: `ddev exec 'APP_ENV=testing php artisan test --filter="EnquiryAdminTest|AdminPanelSmokeTest"'`
Expected: FAIL – 404 na `/admin/enquiries`, `Class "App\Filament\Resources\EnquiryResource" not found`.

- [ ] **Step 3: Resource**

`app/Filament/Resources/EnquiryResource.php`:

```php
<?php

namespace App\Filament\Resources;

use App\Enums\EnquiryStatus;
use App\Filament\Resources\EnquiryResource\Pages;
use App\Models\Enquiry;
use Filament\Forms;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * "Poptávky" sent from the website form. They only come from the web, so there
 * is no create page: the admin changes the status, keeps an internal note and
 * turns an enquiry into a reservation (ViewEnquiry).
 */
class EnquiryResource extends Resource
{
    protected static ?string $model = Enquiry::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-inbox';

    protected static ?string $navigationLabel = 'Poptávky';

    protected static ?string $modelLabel = 'poptávka';

    protected static ?string $pluralModelLabel = 'poptávky';

    public static function getNavigationBadge(): ?string
    {
        $new = Enquiry::where('status', EnquiryStatus::New)->count();

        return $new > 0 ? (string) $new : null;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Forms\Components\Select::make('status')
                    ->label('Stav')
                    ->options(EnquiryStatus::class)
                    ->required(),
                Forms\Components\Textarea::make('admin_note')
                    ->label('Interní poznámka')
                    ->rows(4)
                    ->maxLength(5000)
                    ->columnSpanFull(),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('created_at')->label('Přijato')->dateTime('j. n. Y H:i'),
                TextEntry::make('status')->label('Stav')->badge(),
                TextEntry::make('name')->label('Jméno'),
                TextEntry::make('phone')->label('Telefon')->placeholder('—'),
                TextEntry::make('email')->label('E-mail')->placeholder('—'),
                TextEntry::make('event_date')->label('Datum akce')->date('j. n. Y')->placeholder('—'),
                TextEntry::make('event_type')->label('Typ akce')->placeholder('—'),
                TextEntry::make('event_place')->label('Místo akce')->placeholder('—'),
                TextEntry::make('reservation_id')
                    ->label('Rezervace')
                    ->formatStateUsing(fn ($state): string => "#{$state}")
                    ->url(fn (Enquiry $record): ?string => $record->reservation_id
                        ? ReservationResource::getUrl('view', ['record' => $record->reservation_id])
                        : null)
                    ->placeholder('—'),
                TextEntry::make('message')->label('Zpráva')->columnSpanFull(),
                TextEntry::make('admin_note')->label('Interní poznámka')->placeholder('—')->columnSpanFull(),
                TextEntry::make('page')->label('Odesláno ze stránky')->placeholder('—')->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Přijato')
                    ->dateTime('j. n. Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Jméno')
                    ->searchable(),
                Tables\Columns\TextColumn::make('phone')
                    ->label('Telefon')
                    ->searchable(),
                Tables\Columns\TextColumn::make('email')
                    ->label('E-mail')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('event_date')
                    ->label('Datum akce')
                    ->date('j. n. Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('event_type')
                    ->label('Typ')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('event_place')
                    ->label('Místo')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Stav')
                    ->badge(),
                Tables\Columns\TextColumn::make('message')
                    ->label('Zpráva')
                    ->limit(60),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Stav')
                    ->options(EnquiryStatus::class),
            ])
            ->recordActions([
                \Filament\Actions\ViewAction::make(),
                \Filament\Actions\EditAction::make(),
            ])
            ->toolbarActions([
                \Filament\Actions\BulkActionGroup::make([
                    \Filament\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEnquiries::route('/'),
            'view' => Pages\ViewEnquiry::route('/{record}'),
            'edit' => Pages\EditEnquiry::route('/{record}/edit'),
        ];
    }
}
```

- [ ] **Step 4: Stránky**

`app/Filament/Resources/EnquiryResource/Pages/ListEnquiries.php`:

```php
<?php

namespace App\Filament\Resources\EnquiryResource\Pages;

use App\Filament\Resources\EnquiryResource;
use Filament\Resources\Pages\ListRecords;

class ListEnquiries extends ListRecords
{
    protected static string $resource = EnquiryResource::class;
}
```

`app/Filament/Resources/EnquiryResource/Pages/ViewEnquiry.php`:

```php
<?php

namespace App\Filament\Resources\EnquiryResource\Pages;

use App\Enums\EnquiryStatus;
use App\Filament\Resources\EnquiryResource;
use App\Filament\Resources\ReservationResource;
use App\Models\Enquiry;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewEnquiry extends ViewRecord
{
    protected static string $resource = EnquiryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('createReservation')
                ->label('Vytvořit rezervaci')
                ->icon('heroicon-o-calendar-days')
                ->url(fn (Enquiry $record): string => ReservationResource::getUrl('create', ['enquiry' => $record->id]))
                ->hidden(fn (Enquiry $record): bool => filled($record->reservation_id)),
            Action::make('markHandled')
                ->label('Vyřízeno')
                ->icon('heroicon-o-check')
                ->color('success')
                ->action(fn (Enquiry $record) => $record->update(['status' => EnquiryStatus::Handled]))
                ->hidden(fn (Enquiry $record): bool => $record->status === EnquiryStatus::Handled),
            Action::make('reject')
                ->label('Zamítnout')
                ->icon('heroicon-o-x-mark')
                ->color('gray')
                ->requiresConfirmation()
                ->action(fn (Enquiry $record) => $record->update(['status' => EnquiryStatus::Rejected]))
                ->hidden(fn (Enquiry $record): bool => $record->status === EnquiryStatus::Rejected),
            EditAction::make(),
        ];
    }
}
```

`app/Filament/Resources/EnquiryResource/Pages/EditEnquiry.php`:

```php
<?php

namespace App\Filament\Resources\EnquiryResource\Pages;

use App\Filament\Resources\EnquiryResource;
use Filament\Resources\Pages\EditRecord;

class EditEnquiry extends EditRecord
{
    protected static string $resource = EnquiryResource::class;
}
```

- [ ] **Step 5: Ověřit, že testy procházejí**

Run: `ddev exec 'APP_ENV=testing php artisan test --filter="EnquiryAdminTest|AdminPanelSmokeTest"'`
Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add app/Filament/Resources/EnquiryResource.php app/Filament/Resources/EnquiryResource tests/Feature/EnquiryAdminTest.php tests/Feature/AdminPanelSmokeTest.php
git commit -m "Admin: Poptávky section with status actions and a new-count badge"
```

---

### Task 3: Web – formulář poptávku uloží a e-mail odkáže do adminu

**Files:**
- Modify: `app/Http/Controllers/EnquiryController.php`
- Modify: `resources/views/emails/enquiry.blade.php`
- Test: `tests/Feature/EnquiryAndSeoTest.php`

**Interfaces:**
- Consumes: `Enquiry` (Task 1), `EnquiryResource::getUrl('view', ['record' => $enquiry])` (Task 2)
- Produces: `EnquiryReceived::$enquiry['admin_url']` (`?string`, chybí-li uložení `null`)

- [ ] **Step 1: Napsat padající testy**

V `tests/Feature/EnquiryAndSeoTest.php` doplnit `use`:

```php
use App\Enums\EnquiryStatus;
use App\Filament\Resources\EnquiryResource;
use App\Models\Enquiry;
```

přidat pomocnou metodu a testy:

```php
    private function sendEnquiry(): \Illuminate\Testing\TestResponse
    {
        return $this->from(route('home'))->post(route('enquiry.store'), [
            'name' => 'Jana Nováková',
            'phone' => '+420 777 111 222',
            'event_date' => '2027-06-12',
            'event_type' => 'Svatba',
            'event_place' => 'Olomouc',
            'message' => 'Svatba pro 120 hostů.',
        ]);
    }

    public function test_enquiry_is_saved_and_the_mail_links_to_the_admin(): void
    {
        Mail::fake();

        $this->sendEnquiry()->assertRedirect(route('home'))->assertSessionHas('enquiry_sent');

        $enquiry = Enquiry::sole();
        $this->assertSame('Jana Nováková', $enquiry->name);
        $this->assertSame('+420 777 111 222', $enquiry->phone);
        $this->assertSame('2027-06-12', $enquiry->event_date->toDateString());
        $this->assertSame('Olomouc', $enquiry->event_place);
        $this->assertSame('Svatba pro 120 hostů.', $enquiry->message);
        $this->assertSame(route('home'), $enquiry->page);
        $this->assertSame(EnquiryStatus::New, $enquiry->status);

        $adminUrl = EnquiryResource::getUrl('view', ['record' => $enquiry]);
        Mail::assertSent(EnquiryReceived::class, fn ($m) => $m->enquiry['admin_url'] === $adminUrl
            && str_contains($m->render(), $adminUrl));
    }

    public function test_enquiry_stays_saved_when_the_mail_fails(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('mail down'));

        $this->sendEnquiry()->assertRedirect(route('home'))->assertSessionHas('enquiry_sent');

        $this->assertDatabaseCount('enquiries', 1);
    }

    public function test_enquiry_is_still_mailed_when_saving_fails(): void
    {
        Mail::fake();
        Enquiry::creating(fn () => throw new \RuntimeException('db down'));

        $this->sendEnquiry()->assertRedirect(route('home'))->assertSessionHas('enquiry_sent');

        $this->assertDatabaseCount('enquiries', 0);
        Mail::assertSent(EnquiryReceived::class, fn ($m) => $m->enquiry['name'] === 'Jana Nováková'
            && $m->enquiry['admin_url'] === null);
    }
```

Do existujících testů `test_enquiry_needs_phone_or_email` a `test_honeypot_silently_drops_bots` přidat na konec:

```php
        $this->assertDatabaseCount('enquiries', 0);
```

- [ ] **Step 2: Ověřit, že testy padají**

Run: `ddev exec 'APP_ENV=testing php artisan test --filter=EnquiryAndSeoTest'`
Expected: FAIL – `Enquiry::sole()` nenajde záznam, `admin_url` v mailu chybí.

- [ ] **Step 3: Kontroler**

`app/Http/Controllers/EnquiryController.php` – nahradit celé tělo třídy (honeypot a validace zůstávají):

```php
<?php

namespace App\Http\Controllers;

use App\Filament\Resources\EnquiryResource;
use App\Mail\EnquiryReceived;
use App\Models\Enquiry;
use App\Services\ReservationBooking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Lightweight "poptávka" (enquiry) for visitors who would rather ask than
 * build a cart. Saved for the admin, then announced to the business inbox.
 */
class EnquiryController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        // Honeypot: real visitors never see or fill this field.
        if (filled($request->input('website'))) {
            return back()->with('enquiry_sent', true);
        }

        $data = $request->validate(ReservationBooking::contactRules() + [
            'event_date' => ['nullable', 'date'],
            'event_type' => ['nullable', 'string', 'max:100'],
            'event_place' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:3000'],
        ], ReservationBooking::messages() + [
            'event_date.date' => 'Datum akce nemá platný tvar.',
            'message.required' => 'Napište nám prosím, co na akci potřebujete.',
        ]);

        $data['page'] = mb_substr((string) $request->headers->get('referer', ''), 0, 2048);

        // Saving and mailing are independent: if one fails the other still
        // happens, so an enquiry is never lost.
        $enquiry = $this->save($data);

        Log::info('Enquiry received', $data + ['id' => $enquiry?->id]);

        try {
            Mail::to(config('contact.enquiry_notify'))->send(new EnquiryReceived($data + [
                'admin_url' => $enquiry ? EnquiryResource::getUrl('view', ['record' => $enquiry]) : null,
            ]));
        } catch (\Throwable $e) {
            Log::error('Enquiry email failed: '.$e->getMessage(), ['enquiry' => $data]);
        }

        return back()
            ->with('enquiry_sent', true)
            ->with('success', 'Děkujeme, poptávku jsme přijali. Ozveme se co nejdříve.');
    }

    private function save(array $data): ?Enquiry
    {
        try {
            return Enquiry::create($data);
        } catch (\Throwable $e) {
            Log::error('Enquiry could not be saved: '.$e->getMessage(), ['enquiry' => $data]);

            return null;
        }
    }
}
```

- [ ] **Step 4: Odkaz v e-mailu**

V `resources/views/emails/enquiry.blade.php` vložit těsně před `</body>`:

```blade
@if(!empty($enquiry['admin_url']))
    <p><a href="{{ $enquiry['admin_url'] }}">Otevřít poptávku v adminu</a></p>
@endif
```

- [ ] **Step 5: Ověřit, že testy procházejí**

Run: `ddev exec 'APP_ENV=testing php artisan test --filter=EnquiryAndSeoTest'`
Expected: PASS (včetně původních testů poptávky).

- [ ] **Step 6: Commit**

```bash
git add app/Http/Controllers/EnquiryController.php resources/views/emails/enquiry.blade.php tests/Feature/EnquiryAndSeoTest.php
git commit -m "Save website enquiries before mailing them, with a link to the admin"
```

---

### Task 4: Admin – převod poptávky na rezervaci

**Files:**
- Modify: `app/Filament/Resources/ReservationResource/Pages/CreateReservation.php`
- Test: `tests/Feature/EnquiryAdminTest.php` (přidat testy)

**Interfaces:**
- Consumes: `Enquiry::reservationDefaults()`, `Enquiry::markConverted()` (Task 1); URL `?enquiry={id}` z akce `createReservation` (Task 2)
- Produces: `CreateReservation::$enquiryId` (`#[Locked] public ?int`)

- [ ] **Step 1: Napsat padající testy**

Do `tests/Feature/EnquiryAdminTest.php` doplnit `use App\Filament\Resources\ReservationResource\Pages\CreateReservation;` a testy:

```php
    public function test_new_reservation_is_prefilled_from_the_enquiry_and_linked(): void
    {
        $enquiry = Enquiry::factory()->create([
            'name' => 'Jan Huryta',
            'phone' => '775859171',
            'email' => 'jan@example.com',
            'event_date' => '2026-12-12',
            'event_type' => 'Oslava / narozeniny',
            'event_place' => 'Malá Morávka',
            'message' => 'Potřeboval bych 2x eon compact',
        ]);

        Livewire::withQueryParams(['enquiry' => $enquiry->id])
            ->test(CreateReservation::class)
            ->assertSchemaStateSet([
                'name' => 'Jan Huryta',
                'phone' => '775859171',
                'email' => 'jan@example.com',
                'event_type' => 'Oslava / narozeniny',
                'event_place' => 'Malá Morávka',
                'note' => "Poptávka #{$enquiry->id}: Potřeboval bych 2x eon compact",
                'start_date' => '2026-12-12 10:00:00',
                'end_date' => '2026-12-13 10:00:00',
            ])
            ->fillForm(['price' => 1000])
            ->call('create')
            ->assertHasNoFormErrors();

        $reservation = Reservation::sole();
        $this->assertSame('Jan Huryta', $reservation->name);
        $this->assertSame(1000.0, (float) $reservation->price);

        $enquiry->refresh();
        $this->assertSame($reservation->id, $enquiry->reservation_id);
        $this->assertSame(EnquiryStatus::Handled, $enquiry->status);
    }

    public function test_an_already_converted_enquiry_does_not_prefill_a_new_reservation(): void
    {
        $enquiry = Enquiry::factory()->create(['name' => 'Jan Huryta']);
        $first = $this->reservation();
        $enquiry->markConverted($first);

        Livewire::withQueryParams(['enquiry' => $enquiry->id])
            ->test(CreateReservation::class)
            ->assertSchemaStateSet(['name' => null])
            ->assertSet('enquiryId', null);

        $this->assertSame($first->id, $enquiry->fresh()->reservation_id);
    }

    public function test_plain_new_reservation_is_not_linked_to_any_enquiry(): void
    {
        $enquiry = Enquiry::factory()->create();

        Livewire::test(CreateReservation::class)
            ->fillForm([
                'name' => 'Petr', 'phone' => '777', 'price' => 500, 'note' => 'x',
                'start_date' => '2027-07-06 10:00:00', 'end_date' => '2027-07-07 10:00:00',
                'is_active' => true, 'is_paid' => false,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertNull($enquiry->fresh()->reservation_id);
        $this->assertSame(EnquiryStatus::New, $enquiry->fresh()->status);
    }
```

- [ ] **Step 2: Ověřit, že testy padají**

Run: `ddev exec 'APP_ENV=testing php artisan test --filter=EnquiryAdminTest'`
Expected: FAIL – formulář není předvyplněný (`name` je `null`), poptávka nemá `reservation_id`.

- [ ] **Step 3: Implementace**

`app/Filament/Resources/ReservationResource/Pages/CreateReservation.php`:

```php
<?php

namespace App\Filament\Resources\ReservationResource\Pages;

use App\Filament\Resources\ReservationResource;
use App\Models\Enquiry;
use Filament\Resources\Pages\CreateRecord;
use Livewire\Attributes\Locked;

class CreateReservation extends CreateRecord
{
    protected static string $resource = ReservationResource::class;

    /** The enquiry this reservation is made from (?enquiry= in the URL), if any. */
    #[Locked]
    public ?int $enquiryId = null;

    protected function fillForm(): void
    {
        $enquiry = Enquiry::whereNull('reservation_id')->find(request()->integer('enquiry'));

        if (! $enquiry) {
            parent::fillForm();

            return;
        }

        $this->enquiryId = $enquiry->id;

        $this->callHook('beforeFill');
        $this->form->fill($enquiry->reservationDefaults());
        $this->callHook('afterFill');
    }

    protected function afterCreate(): void
    {
        if ($this->enquiryId) {
            Enquiry::find($this->enquiryId)?->markConverted($this->record);
        }
    }
}
```

- [ ] **Step 4: Ověřit, že testy procházejí**

Run: `ddev exec 'APP_ENV=testing php artisan test --filter="EnquiryAdminTest|AdminPanelSmokeTest"'`
Expected: PASS.

Kdyby `assertSchemaStateSet` hlásil jiný tvar data u `start_date` (např. bez sekund), uprav očekávanou hodnotu v testu na skutečný stav `DateTimePicker`u, ne implementaci.

- [ ] **Step 5: Commit**

```bash
git add app/Filament/Resources/ReservationResource/Pages/CreateReservation.php tests/Feature/EnquiryAdminTest.php
git commit -m "Admin: turn an enquiry into a prefilled reservation and link them"
```

---

### Task 5: Admin MCP – list-enquiries, get-enquiry, update-enquiry

**Files:**
- Modify: `app/Models/Enquiry.php` (přidat `toAdminArray()`)
- Create: `app/Mcp/Tools/ListEnquiries.php`
- Create: `app/Mcp/Tools/GetEnquiry.php`
- Create: `app/Mcp/Tools/UpdateEnquiry.php`
- Modify: `app/Mcp/Servers/AdminServer.php` (registrace)
- Test: `tests/Feature/McpAdminEnquiriesTest.php`

**Interfaces:**
- Consumes: `Enquiry`, `EnquiryStatus` (Task 1)
- Produces:
  - `Enquiry::toAdminArray(): array` – klíče `id, received_at, name, phone, email, event_date, event_type, event_place, status, reservation_id, message, admin_note, page`
  - MCP nástroje `list-enquiries`, `get-enquiry`, `update-enquiry`

- [ ] **Step 1: Napsat padající testy**

`tests/Feature/McpAdminEnquiriesTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Enums\EnquiryStatus;
use App\Models\Enquiry;
use App\Models\Reservation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class McpAdminEnquiriesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        config(['mcp.token' => 'secret']);
    }

    private function callAdmin(string $tool, array $arguments): TestResponse
    {
        return $this->withToken('secret')->postJson('/mcp/admin', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/call',
            'params' => ['name' => $tool, 'arguments' => $arguments],
        ]);
    }

    /** Decoded JSON payload of a successful tool result. */
    private function payload(TestResponse $response): array
    {
        $response->assertOk()->assertJsonPath('result.isError', false);

        return json_decode($response->json('result.content.0.text'), true);
    }

    private function errorText(TestResponse $response): string
    {
        $response->assertOk()->assertJsonPath('result.isError', true);

        return (string) $response->json('result.content.0.text');
    }

    private function reservation(): Reservation
    {
        return Reservation::factory()->create([
            'phone' => '1', 'start_date' => '2027-07-06 10:00', 'end_date' => '2027-07-07 10:00',
            'is_active' => true, 'is_paid' => false,
        ]);
    }

    public function test_admin_server_lists_the_enquiry_tools(): void
    {
        $names = collect($this->withToken('secret')->postJson('/mcp/admin', [
            'jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list', 'params' => [],
        ])->assertOk()->json('result.tools'))->pluck('name');

        foreach (['list-enquiries', 'get-enquiry', 'update-enquiry'] as $tool) {
            $this->assertContains($tool, $names);
        }
    }

    public function test_list_enquiries_filters_searches_and_shortens_the_message(): void
    {
        $old = Enquiry::factory()->create(['name' => 'Jan Huryta', 'email' => 'jan.huryta03@example.com', 'message' => str_repeat('x', 500)]);
        $new = Enquiry::factory()->create(['name' => 'Jana Nováková']);
        Enquiry::factory()->create(['name' => 'Petr', 'status' => EnquiryStatus::Rejected]);

        $all = $this->payload($this->callAdmin('list-enquiries', []));
        $this->assertSame(3, $all['count']);

        $fresh = $this->payload($this->callAdmin('list-enquiries', ['status' => 'new']));
        $this->assertSame([$new->id, $old->id], array_column($fresh['enquiries'], 'id'));

        $found = $this->payload($this->callAdmin('list-enquiries', ['search' => 'huryta']));
        $this->assertSame([$old->id], array_column($found['enquiries'], 'id'));
        $this->assertSame(201, mb_strlen($found['enquiries'][0]['message']));
        $this->assertArrayNotHasKey('admin_note', $found['enquiries'][0]);

        $this->assertStringContainsString('Unknown status', $this->errorText(
            $this->callAdmin('list-enquiries', ['status' => 'done'])
        ));
    }

    public function test_get_enquiry_returns_every_field(): void
    {
        $enquiry = Enquiry::factory()->create([
            'event_date' => '2026-12-12', 'message' => str_repeat('y', 500), 'admin_note' => 'Volal jsem',
        ]);

        $data = $this->payload($this->callAdmin('get-enquiry', ['id' => $enquiry->id]));

        $this->assertSame($enquiry->id, $data['id']);
        $this->assertSame('2026-12-12', $data['event_date']);
        $this->assertSame(str_repeat('y', 500), $data['message']);
        $this->assertSame('Volal jsem', $data['admin_note']);
        $this->assertSame('new', $data['status']);
        $this->assertNull($data['reservation_id']);
        $this->assertNotNull($data['received_at']);

        $this->assertStringContainsString('No enquiry found', $this->errorText(
            $this->callAdmin('get-enquiry', ['id' => 999])
        ));
    }

    public function test_update_enquiry_changes_only_the_given_fields(): void
    {
        $enquiry = Enquiry::factory()->create(['admin_note' => 'Původní']);
        $reservation = $this->reservation();

        $data = $this->payload($this->callAdmin('update-enquiry', ['id' => $enquiry->id, 'status' => 'rejected']));
        $this->assertSame(['status'], $data['changed_fields']);
        $this->assertSame(EnquiryStatus::Rejected, $enquiry->fresh()->status);
        $this->assertSame('Původní', $enquiry->fresh()->admin_note);

        $this->payload($this->callAdmin('update-enquiry', [
            'id' => $enquiry->id, 'admin_note' => 'Spam', 'reservation_id' => $reservation->id,
        ]));
        $this->assertSame('Spam', $enquiry->fresh()->admin_note);
        $this->assertSame($reservation->id, $enquiry->fresh()->reservation_id);
    }

    public function test_update_enquiry_rejects_bad_input(): void
    {
        $enquiry = Enquiry::factory()->create();

        $this->errorText($this->callAdmin('update-enquiry', ['id' => $enquiry->id, 'status' => 'done']));
        $this->errorText($this->callAdmin('update-enquiry', ['id' => $enquiry->id, 'reservation_id' => 999]));
        $this->assertStringContainsString('No fields', $this->errorText($this->callAdmin('update-enquiry', ['id' => $enquiry->id])));
        $this->assertStringContainsString('No enquiry found', $this->errorText($this->callAdmin('update-enquiry', ['id' => 999, 'status' => 'handled'])));

        $this->assertSame(EnquiryStatus::New, $enquiry->fresh()->status);
    }
}
```

- [ ] **Step 2: Ověřit, že testy padají**

Run: `ddev exec 'APP_ENV=testing php artisan test --filter=McpAdminEnquiriesTest'`
Expected: FAIL – nástroje `list-enquiries` atd. neexistují.

- [ ] **Step 3: `toAdminArray()` v modelu**

Do `app/Models/Enquiry.php` přidat za `markConverted()`:

```php
    /**
     * Every field, as the admin MCP tools report it.
     *
     * @return array<string, mixed>
     */
    public function toAdminArray(): array
    {
        return [
            'id' => $this->id,
            'received_at' => $this->created_at?->toIso8601String(),
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'event_date' => $this->event_date?->toDateString(),
            'event_type' => $this->event_type,
            'event_place' => $this->event_place,
            'status' => $this->status->value,
            'reservation_id' => $this->reservation_id,
            'message' => $this->message,
            'admin_note' => $this->admin_note,
            'page' => $this->page,
        ];
    }
```

- [ ] **Step 4: `list-enquiries`**

`app/Mcp/Tools/ListEnquiries.php`:

```php
<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Enums\EnquiryStatus;
use App\Models\Enquiry;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Title('List enquiries')]
#[IsReadOnly]
class ListEnquiries extends BaseTool
{
    public function description(): string
    {
        return 'List enquiries ("poptávky") sent from the website form, newest first. Filter '
            .'by status (new, handled, rejected) or search the name, phone or e-mail. Messages '
            .'are shortened; get-enquiry returns one in full. Turn an enquiry into a '
            .'reservation with create-reservation and enquiry_id.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'status' => $schema->string()
                ->enum(array_column(EnquiryStatus::cases(), 'value'))
                ->description('Only enquiries with this status: new, handled or rejected.'),
            'search' => $schema->string()
                ->description('Part of the customer name, phone or e-mail.'),
            'limit' => $schema->integer()
                ->description('Maximum number of enquiries to return (default 25, max 100).'),
        ];
    }

    protected function run(array $arguments): Response
    {
        $query = Enquiry::query();

        if (filled($arguments['status'] ?? null)) {
            $status = EnquiryStatus::tryFrom((string) $arguments['status']);

            if (! $status) {
                return Response::error('Unknown status. Use new, handled or rejected.');
            }

            $query->where('status', $status);
        }

        if (filled($arguments['search'] ?? null)) {
            $term = '%'.$arguments['search'].'%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)
                ->orWhere('phone', 'like', $term)
                ->orWhere('email', 'like', $term));
        }

        $limit = max(1, min((int) ($arguments['limit'] ?? 25), 100));

        $enquiries = $query->orderByDesc('id')->limit($limit)->get();

        return Response::json([
            'count' => $enquiries->count(),
            'enquiries' => $enquiries->map(fn (Enquiry $enquiry) => array_merge(
                Arr::except($enquiry->toAdminArray(), ['admin_note', 'page']),
                ['message' => Str::limit($enquiry->message, 200, '…')],
            ))->all(),
        ]);
    }
}
```

- [ ] **Step 5: `get-enquiry`**

`app/Mcp/Tools/GetEnquiry.php`:

```php
<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\Enquiry;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Title('Get enquiry')]
#[IsReadOnly]
class GetEnquiry extends BaseTool
{
    public function description(): string
    {
        return 'Fetch one enquiry by id with its full message, internal note, the page it '
            .'was sent from and the linked reservation, if any.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()
                ->description('The enquiry id.')
                ->required(),
        ];
    }

    protected function run(array $arguments): Response
    {
        $enquiry = Enquiry::find($arguments['id'] ?? null);

        if (! $enquiry) {
            return Response::error('No enquiry found with id '.($arguments['id'] ?? 'null').'.');
        }

        return Response::json($enquiry->toAdminArray());
    }
}
```

- [ ] **Step 6: `update-enquiry`**

`app/Mcp/Tools/UpdateEnquiry.php`:

```php
<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Enums\EnquiryStatus;
use App\Models\Enquiry;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[Title('Update enquiry')]
#[IsIdempotent]
class UpdateEnquiry extends BaseTool
{
    public function description(): string
    {
        return 'Change an enquiry\'s status (new, handled, rejected), internal note or linked '
            .'reservation. Only the fields you provide change.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()
                ->description('The enquiry id to update.')
                ->required(),
            'status' => $schema->string()
                ->enum(array_column(EnquiryStatus::cases(), 'value'))
                ->description('new, handled or rejected.'),
            'admin_note' => $schema->string()
                ->description('Internal note, not shown to the customer.'),
            'reservation_id' => $schema->integer()
                ->description('Reservation made from this enquiry.'),
        ];
    }

    protected function run(array $arguments): Response
    {
        $enquiry = Enquiry::find($arguments['id'] ?? null);

        if (! $enquiry) {
            return Response::error('No enquiry found with id '.($arguments['id'] ?? 'null').'.');
        }

        $validator = Validator::make($arguments, [
            'status' => ['sometimes', Rule::enum(EnquiryStatus::class)],
            'admin_note' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'reservation_id' => ['sometimes', 'nullable', 'integer', 'exists:reservations,id'],
        ]);

        if ($validator->fails()) {
            return Response::error($validator->errors()->first());
        }

        $data = $validator->validated();

        if ($data === []) {
            return Response::error('No fields provided to update.');
        }

        $enquiry->update($data);

        return Response::json([
            'updated' => true,
            'changed_fields' => array_keys($data),
        ] + $enquiry->fresh()->toAdminArray());
    }
}
```

- [ ] **Step 7: Registrace v AdminServer**

V `app/Mcp/Servers/AdminServer.php` přidat importy:

```php
use App\Mcp\Tools\GetEnquiry;
use App\Mcp\Tools\ListEnquiries;
use App\Mcp\Tools\UpdateEnquiry;
```

a do `$tools` za blok `// Reservations` (za `AddReservationItem::class,`):

```php

        // Enquiries from the website form
        ListEnquiries::class,
        GetEnquiry::class,
        UpdateEnquiry::class,
```

- [ ] **Step 8: Ověřit, že testy procházejí**

Run: `ddev exec 'APP_ENV=testing php artisan test --filter=McpAdminEnquiriesTest'`
Expected: PASS.

- [ ] **Step 9: Commit**

```bash
git add app/Models/Enquiry.php app/Mcp/Tools/ListEnquiries.php app/Mcp/Tools/GetEnquiry.php app/Mcp/Tools/UpdateEnquiry.php app/Mcp/Servers/AdminServer.php tests/Feature/McpAdminEnquiriesTest.php
git commit -m "Admin MCP: list-enquiries, get-enquiry and update-enquiry"
```

---

### Task 6: Admin MCP – rezervace z poptávky a `extra_items`

**Files:**
- Modify: `app/Mcp/Tools/CreateReservation.php` (`ADMIN_FIELDS`, admin schéma, hook `precheck()`)
- Modify: `app/Mcp/Tools/AdminCreateReservation.php`
- Modify: `app/Mcp/Tools/UpdateReservation.php`
- Modify: `app/Mcp/Tools/GetReservation.php`
- Modify: `app/Mcp/Servers/AdminServer.php` (instrukce)
- Modify: `MCP.md`
- Test: `tests/Feature/McpAdminEnquiriesTest.php`, `tests/Feature/McpPublicServerTest.php`

**Interfaces:**
- Consumes: `Enquiry::markConverted()` (Task 1); helpery `callAdmin`, `payload`, `errorText`, `reservation` z `McpAdminEnquiriesTest` (Task 5)
- Produces:
  - `CreateReservation::precheck(array $data): ?string` (protected, výchozí `null`)
  - `create-reservation` (admin): `enquiry_id`, `extra_items`; výstup navíc `extra_items`, `enquiry_id`
  - `update-reservation`: `extra_items`; `get-reservation`: `extra_items`

- [ ] **Step 1: Napsat padající testy**

Do `tests/Feature/McpAdminEnquiriesTest.php` přidat:

```php
    private function booking(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Jan Huryta',
            'phone' => '775859171',
            'start_date' => '2026-12-11 14:00',
            'end_date' => '2026-12-13 12:00',
            'delivery_zone' => 'pickup',
            'price' => 1000,
        ], $overrides);
    }

    public function test_create_reservation_from_an_enquiry_links_and_closes_it(): void
    {
        $enquiry = Enquiry::factory()->create();

        $data = $this->payload($this->callAdmin('create-reservation', $this->booking(['enquiry_id' => $enquiry->id])));

        $enquiry->refresh();
        $this->assertSame($data['id'], $enquiry->reservation_id);
        $this->assertSame(EnquiryStatus::Handled, $enquiry->status);
        $this->assertSame($enquiry->id, $data['enquiry_id']);
    }

    public function test_create_reservation_refuses_a_converted_or_missing_enquiry(): void
    {
        $enquiry = Enquiry::factory()->create();
        $first = $this->reservation();
        $enquiry->markConverted($first);

        $error = $this->errorText($this->callAdmin('create-reservation', $this->booking(['enquiry_id' => $enquiry->id])));
        $this->assertStringContainsString("already linked to reservation #{$first->id}", $error);

        $this->assertStringContainsString('No enquiry found', $this->errorText(
            $this->callAdmin('create-reservation', $this->booking(['enquiry_id' => 999]))
        ));

        $this->assertDatabaseCount('reservations', 1);
    }

    public function test_extra_items_on_create_update_and_get(): void
    {
        $data = $this->payload($this->callAdmin('create-reservation', $this->booking([
            'extra_items' => [['name' => 'Redukce jack 6,3 mm – XLR', 'amount' => 1]],
        ])));
        $this->assertSame([['name' => 'Redukce jack 6,3 mm – XLR', 'amount' => 1]], $data['extra_items']);
        $this->assertNull($data['enquiry_id']);

        $id = $data['id'];
        $this->assertSame(
            [['name' => 'Redukce jack 6,3 mm – XLR', 'amount' => 1]],
            Reservation::find($id)->extra_items,
        );

        $this->payload($this->callAdmin('update-reservation', [
            'id' => $id,
            'extra_items' => [['name' => 'Gaffa páska', 'amount' => 2]],
        ]));
        $this->assertSame(
            [['name' => 'Gaffa páska', 'amount' => 2]],
            $this->payload($this->callAdmin('get-reservation', ['id' => $id]))['extra_items'],
        );

        $this->payload($this->callAdmin('update-reservation', ['id' => $id, 'extra_items' => []]));
        $this->assertSame([], $this->payload($this->callAdmin('get-reservation', ['id' => $id]))['extra_items']);

        $this->errorText($this->callAdmin('update-reservation', [
            'id' => $id, 'extra_items' => [['name' => 'Bez počtu']],
        ]));
    }
```

V `tests/Feature/McpPublicServerTest.php` přidat:

```php
    public function test_public_reservation_rejects_admin_only_enquiry_and_extras(): void
    {
        $product = Product::factory()->create(['stock' => 2, 'price_per_day' => 500]);

        foreach (['enquiry_id' => 1, 'extra_items' => [['name' => 'Kabel', 'amount' => 1]]] as $field => $value) {
            $error = $this->errorText($this->callTool('create-reservation', $this->booking([
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
                $field => $value,
            ])));
            $this->assertStringContainsString($field, $error);
        }

        $this->assertDatabaseCount('reservations', 0);

        $schema = collect($this->rpc('tools/list')->assertOk()->json('result.tools'))
            ->keyBy('name')['create-reservation']['inputSchema'];
        $this->assertArrayNotHasKey('enquiry_id', $schema['properties']);
        $this->assertArrayNotHasKey('extra_items', $schema['properties']);
    }
```

- [ ] **Step 2: Ověřit, že testy padají**

Run: `ddev exec 'APP_ENV=testing php artisan test --filter="McpAdminEnquiriesTest|McpPublicServerTest"'`
Expected: FAIL – `enquiry_id` se ignoruje, `extra_items` chybí ve výstupu, veřejný server pole nezamítne.

- [ ] **Step 3: `CreateReservation` – admin pole a hook**

V `app/Mcp/Tools/CreateReservation.php`:

1. Konstanta:

```php
    /** Fields only the admin server may set; the public server rejects them. */
    protected const ADMIN_FIELDS = ['price', 'is_active', 'is_paid', 'extra_items', 'enquiry_id'];
```

2. V `schema()` rozšířit blok `if ($this->isAdmin()) { $properties += [ ... ]; }` o:

```php
                'extra_items' => $schema->array()
                    ->description('Things from the warehouse that are not catalog products (cables, '
                        .'adapters, tape…). Shown on the rental sheet only; they change neither the '
                        .'price nor stock.')
                    ->items($schema->object([
                        'name' => $schema->string()->description('What it is, e.g. "Redukce jack 6,3 mm – XLR".')->required(),
                        'amount' => $schema->integer()->min(1)->description('Number of pieces.')->required(),
                    ])),
                'enquiry_id' => $schema->integer()->description('The enquiry (list-enquiries) this '
                    .'reservation is made from: it gets linked and marked handled. Refused if that '
                    .'enquiry already has a reservation.'),
```

3. V `run()` hned za `$data = $validator->validated();` vložit:

```php
        if ($error = $this->precheck($data)) {
            return Response::error($error);
        }
```

4. Za metodu `isAdmin()` přidat:

```php
    /**
     * Last check before anything is saved; return an error message to stop.
     */
    protected function precheck(array $data): ?string
    {
        return null;
    }
```

- [ ] **Step 4: `AdminCreateReservation`**

`app/Mcp/Tools/AdminCreateReservation.php` – celé nové znění:

```php
<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\Enquiry;
use App\Models\Reservation;
use Laravel\Mcp\Server\Attributes\Title;

/**
 * Admin flavour of create-reservation: items are optional (add more later with
 * add-reservation-item), price / active / paid may be overridden, warehouse
 * extras may be listed and the reservation may close an enquiry.
 */
#[Title('Create reservation')]
class AdminCreateReservation extends CreateReservation
{
    /** Admin fields stored on the reservation as given. */
    private const OVERRIDE_FIELDS = ['price', 'is_active', 'is_paid', 'extra_items'];

    public function name(): string
    {
        return 'create-reservation';
    }

    public function description(): string
    {
        return 'Create a reservation, optionally with items (availability is checked and the '
            .'price computed from them). Add more items later with add-reservation-item. '
            .'price, is_active and is_paid override the computed values. extra_items lists '
            .'warehouse extras that are not catalog products. enquiry_id links the enquiry '
            .'it is made from and marks it handled. Sends no e-mails.';
    }

    protected function isAdmin(): bool
    {
        return true;
    }

    protected function rules(): array
    {
        return array_merge(parent::rules(), [
            'items' => ['nullable', 'array'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'is_paid' => ['nullable', 'boolean'],
            'extra_items' => ['nullable', 'array'],
            'extra_items.*.name' => ['required', 'string', 'max:255'],
            'extra_items.*.amount' => ['required', 'integer', 'min:1'],
            'enquiry_id' => ['nullable', 'integer'],
        ]);
    }

    protected function precheck(array $data): ?string
    {
        if (empty($data['enquiry_id'])) {
            return null;
        }

        $enquiry = Enquiry::find($data['enquiry_id']);

        if (! $enquiry) {
            return "No enquiry found with id {$data['enquiry_id']}. Nothing was saved.";
        }

        if ($enquiry->reservation_id) {
            return "Enquiry #{$enquiry->id} is already linked to reservation #{$enquiry->reservation_id}. Nothing was saved.";
        }

        return null;
    }

    protected function afterCreate(Reservation $reservation, array $data): void
    {
        $overrides = array_filter(
            array_intersect_key($data, array_flip(self::OVERRIDE_FIELDS)),
            fn ($v) => ! is_null($v),
        );

        if ($overrides) {
            $reservation->update($overrides);
        }

        if (! empty($data['enquiry_id'])) {
            Enquiry::find($data['enquiry_id'])?->markConverted($reservation);
        }
    }

    protected function present(Reservation $reservation): array
    {
        return parent::present($reservation) + [
            'extra_items' => $reservation->extra_items ?? [],
            'enquiry_id' => Enquiry::where('reservation_id', $reservation->id)->value('id'),
        ];
    }
}
```

- [ ] **Step 5: `update-reservation` a `get-reservation`**

V `app/Mcp/Tools/UpdateReservation.php`:

1. Do `schema()` za `is_paid` přidat:

```php
            'extra_items' => $schema->array()
                ->description('Warehouse extras that are not catalog products: [{name, amount}]. '
                    .'Replaces the whole list; [] clears it.')
                ->items($schema->object([
                    'name' => $schema->string()->required(),
                    'amount' => $schema->integer()->min(1)->required(),
                ])),
```

2. Do pravidel `Validator::make` přidat:

```php
            'extra_items' => ['sometimes', 'array'],
            'extra_items.*.name' => ['required', 'string', 'max:255'],
            'extra_items.*.amount' => ['required', 'integer', 'min:1'],
```

3. Do výstupu `Response::json([...])` přidat:

```php
            'extra_items' => $reservation->extra_items ?? [],
```

V `app/Mcp/Tools/GetReservation.php` do výstupu za `'is_paid' => $reservation->is_paid,` přidat:

```php
            'extra_items' => $reservation->extra_items ?? [],
```

- [ ] **Step 6: Instrukce serveru a dokumentace**

V `app/Mcp/Servers/AdminServer.php` doplnit do `$instructions` za řádek o `attach-product-port`:

```
    - Enquiries ("poptávky") from the website form: list-enquiries, get-enquiry and
      update-enquiry. Make a reservation from one with create-reservation and enquiry_id;
      that links the enquiry and marks it handled.
    - extra_items on create-reservation / update-reservation are warehouse extras that are
      not catalog products (cables, adapters…): they show on the rental sheet and change
      neither the price nor stock.
```

V `MCP.md` u admin serveru (řádky s `list-reservations` … `add-reservation-item`) doplnit:

```markdown
- Enquiries: `list-enquiries`, `get-enquiry`, `update-enquiry`; `create-reservation`
  takes `enquiry_id` (links the enquiry and marks it handled) and `extra_items`
  (warehouse extras, also on `update-reservation` and in `get-reservation`)
```

- [ ] **Step 7: Ověřit, že testy procházejí**

Run: `ddev exec 'APP_ENV=testing php artisan test --filter="McpAdminEnquiriesTest|McpPublicServerTest"'`
Expected: PASS (včetně původních testů public serveru).

- [ ] **Step 8: Commit**

```bash
git add app/Mcp/Tools/CreateReservation.php app/Mcp/Tools/AdminCreateReservation.php app/Mcp/Tools/UpdateReservation.php app/Mcp/Tools/GetReservation.php app/Mcp/Servers/AdminServer.php MCP.md tests/Feature/McpAdminEnquiriesTest.php tests/Feature/McpPublicServerTest.php
git commit -m "Admin MCP: reservations from enquiries and warehouse extra_items"
```

---

### Task 7: Celá sada testů a nasazení

**Files:** žádné nové.

- [ ] **Step 1: Celá sada**

Run: `ddev exec 'APP_ENV=testing php artisan test'`
Expected: PASS, žádný test nespadl.

- [ ] **Step 2: Ruční kontrola v lokálním adminu**

Po testech je lokální DB prázdná. Vytvořit uživatele a poptávku přes tinker (`ddev exec php artisan tinker`): `App\Models\User::factory()->create(['email' => 'admin@example.test'])`, `App\Models\Enquiry::factory()->create()`. V Chrome otevřít `https://reservations.ddev.site/admin/enquiries` (přesnou adresu vypíše `ddev describe`), projít detail, „Vytvořit rezervaci“, uložit a ověřit, že poptávka je „Vyřízená“ s odkazem na rezervaci.

- [ ] **Step 3: Nasazení (jen se souhlasem uživatele)**

1. Merge větve do `main` podle rozhodnutí uživatele.
2. `./deploy-ftp.sh`
3. Admin → Údržba → migrace (vytvoří tabulku `enquiries`).
4. Ověřit přes `reservations-admin-prod`: `list-enquiries` vrátí `{"count":0,...}` bez chyby.
