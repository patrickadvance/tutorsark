<?php

use App\Http\Middleware\EnsureProfileIsComplete;
use App\Http\Middleware\EnsureSchoolIsSubscribed;
use App\Models\School;
use App\Models\User;
use App\Modules\School\FinanceManagement\Enums\PaymentMethod;
use App\Modules\School\FinanceManagement\Enums\PaymentStatus;
use App\Modules\School\FinanceManagement\Models\Invoice;
use App\Modules\School\FinanceManagement\Models\InvoiceItem;
use App\Modules\School\FinanceManagement\Models\Payment;
use App\Modules\School\FinanceManagement\Permissions\InvoicePermissions;
use Database\Seeders\PermissionSeeder;
use Inertia\Testing\AssertableInertia;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;
use Stancl\Tenancy\Middleware\ScopeSessions;

/**
 * Create an invoice for the current tenant with one billable item and one
 * confirmed payment, so its overpayment is $paid - $billed.
 */
function createPaidInvoice(float $billed, float $paid): Invoice
{
    $invoice = Invoice::create([
        'user_id' => User::factory()->create()->id,
        'type' => 'school_fee',
    ]);

    InvoiceItem::create([
        'invoice_id' => $invoice->id,
        'title' => 'Tuition',
        'unit_amount' => $billed,
        'total_amount' => $billed,
    ]);

    Payment::create([
        'payable_type' => 'invoice',
        'payable_id' => $invoice->id,
        'user_id' => $invoice->user_id,
        'amount' => $paid,
        'channel' => PaymentMethod::POS->value,
        'paid_at' => now(),
        'status' => PaymentStatus::Confirmed->value,
    ]);

    return $invoice;
}

beforeEach(function () {
    $this->seed(PermissionSeeder::class);

    $this->otherSchool = School::factory()->create();
    tenancy()->initialize($this->otherSchool);
    createPaidInvoice(billed: 5000, paid: 9000);
    tenancy()->end();

    $this->school = School::factory()->create();
    tenancy()->initialize($this->school);
    createPaidInvoice(billed: 1000, paid: 1500);
    createPaidInvoice(billed: 2000, paid: 500);

    setPermissionsTeamId($this->school->id);
    $this->user = User::factory()->create();
    $this->user->givePermissionTo(InvoicePermissions::VIEW_INVOICES->value);
});

afterEach(function () {
    tenancy()->end();
});

it('only includes the current school in the expected and overpaid totals', function () {
    $response = $this->withoutMiddleware([
        PreventAccessFromCentralDomains::class,
        InitializeTenancyByDomain::class,
        ScopeSessions::class,
        EnsureProfileIsComplete::class,
        EnsureSchoolIsSubscribed::class,
        EnsureFeaturesAreActive::class,
    ])->actingAs($this->user)->get('/finance-management/dashboard');

    $response->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->where('collectionStats.total_expected', fn ($total) => (float) $total === 3000.0)
        ->where('collectionStats.total_collected', fn ($total) => (float) $total === 2000.0)
        ->where('collectionStats.total_overpaid', fn ($total) => (float) $total === 500.0)
    );
});
