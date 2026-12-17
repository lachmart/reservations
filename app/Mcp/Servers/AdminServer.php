<?php

declare(strict_types=1);

namespace App\Mcp\Servers;

use Laravel\Mcp\Server;
use App\Mcp\Tools\AddReservationItem;
use App\Mcp\Tools\AttachProductPhoto;
use App\Mcp\Tools\AttachProductPort;
use App\Mcp\Tools\CheckProductAvailability;
use App\Mcp\Tools\CreateCategory;
use App\Mcp\Tools\CreatePort;
use App\Mcp\Tools\CreateProduct;
use App\Mcp\Tools\AdminCreateReservation;
use App\Mcp\Tools\CreateTag;
use App\Mcp\Tools\DeleteCategory;
use App\Mcp\Tools\DeleteProduct;
use App\Mcp\Tools\DeleteReservation;
use App\Mcp\Tools\DeleteTag;
use App\Mcp\Tools\GetEnquiry;
use App\Mcp\Tools\GetReservation;
use App\Mcp\Tools\ListEnquiries;
use App\Mcp\Tools\UpdateEnquiry;
use App\Mcp\Tools\ListCategories;
use App\Mcp\Tools\ListPorts;
use App\Mcp\Tools\ListProducts;
use App\Mcp\Tools\ListReservations;
use App\Mcp\Tools\ListTags;
use App\Mcp\Tools\SyncProductTags;
use App\Mcp\Tools\InviteAdminUser;
use App\Mcp\Tools\ListAdminUsers;
use App\Mcp\Tools\DeleteAdminUser;
use App\Mcp\Tools\UpdateCategory;
use App\Mcp\Tools\UpdateProduct;
use App\Mcp\Tools\UpdateReservation;
use App\Mcp\Tools\AttachProductManual;
use App\Mcp\Tools\UploadProductPhoto;

class AdminServer extends Server
{
    /**
     * The name of the MCP server.
     */
    protected string $name = 'Reservations Admin';

    /**
     * The version of the MCP server.
     */
    protected string $version = '1.0.0';

    /**
     * Instructions given to the AI agent connecting to this server.
     */
    protected string $instructions = <<<'TXT'
    This authenticated server administers the whole rental reservations system: customer
    reservations and their line items, the product catalog, and the linked entities
    (categories, tags and ports).

    Guidance:
    - Terms are event days: first_day and last_day ("YYYY-MM-DD", both included), stored
      as midnight of the first day to midnight after the last and billed per day. Exact
      times go as start_date/end_date (ISO-8601, end not included, billed per started
      24 hours). Every reservation is reported with both forms and its billed days.
    - Before adding a line item, use check-product-availability to confirm enough stock
      exists for the reservation's date range (add-reservation-item enforces this too).
    - Price fields are decimals in the store's currency.
    - Deleting a reservation is permanent and also removes its line items.
    - Products link to tags via set-product-tags and to ports via attach-product-port.
    - Enquiries ("poptávky") from the website form: list-enquiries, get-enquiry and
      update-enquiry. Make a reservation from one with create-reservation and enquiry_id;
      that links the enquiry and marks it handled.
    - extra_items on create-reservation / update-reservation are warehouse extras that are
      not catalog products (cables, adapters…): they show on the rental sheet and change
      neither the price nor stock.
    TXT;

    /**
     * The tools exposed by this server.
     *
     * @var array<int, class-string>
     */
    protected array $tools = [
        // Reservations
        ListReservations::class,
        GetReservation::class,
        AdminCreateReservation::class,
        UpdateReservation::class,
        DeleteReservation::class,
        AddReservationItem::class,

        // Enquiries from the website form
        ListEnquiries::class,
        GetEnquiry::class,
        UpdateEnquiry::class,

        // Catalog
        ListProducts::class,
        CreateProduct::class,
        UpdateProduct::class,
        DeleteProduct::class,
        CheckProductAvailability::class,
        AttachProductPhoto::class,
        UploadProductPhoto::class,
        AttachProductManual::class,

        // Linked entities
        ListCategories::class,
        CreateCategory::class,
        UpdateCategory::class,
        DeleteCategory::class,
        ListTags::class,
        CreateTag::class,
        DeleteTag::class,
        ListPorts::class,
        CreatePort::class,
        SyncProductTags::class,
        AttachProductPort::class,

        // Admin access
        ListAdminUsers::class,
        InviteAdminUser::class,
        DeleteAdminUser::class,
    ];
}
