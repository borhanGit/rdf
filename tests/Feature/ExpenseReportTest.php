<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Expense;
use App\Models\MoneyTransaction;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Expense Report (reports page): money-page-parity ledger with type/category/
 * date filters, summary over the FULL filtered set, and PDF download.
 */
class ExpenseReportTest extends TestCase
{
    use RefreshDatabase;

    private function seedPermissions(): void
    {
        $this->artisan('db:seed', ['--class' => 'RolePermissionSeeder']);
    }

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    /**
     * Three ledger rows: cash in (sale), business expense (Shop Rent),
     * and an August owner withdrawal (outside September fixtures).
     */
    private function fixtures(): void
    {
        $businessId = Business::forCurrent()->id;

        MoneyTransaction::create([
            'business_id' => $businessId,
            'type' => MoneyTransaction::TYPE_SALE_PAYMENT,
            'amount' => 1000,
            'transaction_date' => '2026-09-10',
            'description' => 'SALE-DESC-ALPHA',
        ]);

        $expense = Expense::create([
            'business_id' => $businessId,
            'category' => 'Shop Rent',
            'amount' => 500,
            'expense_date' => '2026-09-12',
        ]);
        MoneyTransaction::create([
            'business_id' => $businessId,
            'type' => MoneyTransaction::TYPE_BUSINESS_EXPENSE,
            'amount' => 500,
            'transaction_date' => '2026-09-12',
            'reference_type' => Expense::class,
            'reference_id' => $expense->id,
            'description' => 'EXPENSE-DESC-BETA',
        ]);

        MoneyTransaction::create([
            'business_id' => $businessId,
            'type' => MoneyTransaction::TYPE_OWNER_WITHDRAWAL,
            'amount' => 300,
            'transaction_date' => '2026-08-01',
            'description' => 'WITHDRAW-DESC-GAMMA',
        ]);
    }

    public function test_expense_report_shows_summary_and_all_rows(): void
    {
        $this->fixtures();

        $this->actingAs($this->admin())
            ->get(route('admin.reports.expense'))
            ->assertOk()
            ->assertSee('All types')
            ->assertSee('All categories')
            ->assertSee('SALE-DESC-ALPHA')
            ->assertSee('EXPENSE-DESC-BETA')
            ->assertSee('WITHDRAW-DESC-GAMMA')
            // Summary over the full filtered set: in 1000, out 800, net 200.
            ->assertSee(format_price(1000))
            ->assertSee(format_price(800))
            ->assertSee(format_price(200))
            ->assertSee('Entries');
    }

    public function test_expense_report_type_filter(): void
    {
        $this->fixtures();

        $this->actingAs($this->admin())
            ->get(route('admin.reports.expense', ['type' => 'business_expense']))
            ->assertOk()
            ->assertSee('EXPENSE-DESC-BETA')
            ->assertDontSee('SALE-DESC-ALPHA')
            ->assertDontSee('WITHDRAW-DESC-GAMMA')
            ->assertSee(format_price(500))
            ->assertDontSee(format_price(300));
    }

    public function test_expense_report_category_filter(): void
    {
        $this->fixtures();

        $this->actingAs($this->admin())
            ->get(route('admin.reports.expense', ['category' => 'Shop Rent']))
            ->assertOk()
            ->assertSee('EXPENSE-DESC-BETA')
            ->assertDontSee('SALE-DESC-ALPHA')
            ->assertDontSee('WITHDRAW-DESC-GAMMA')
            ->assertSee(format_price(500));
    }

    public function test_expense_report_date_range_filter(): void
    {
        $this->fixtures();

        $this->actingAs($this->admin())
            ->get(route('admin.reports.expense', ['from' => '2026-09-01', 'to' => '2026-09-30']))
            ->assertOk()
            ->assertSee('SALE-DESC-ALPHA')
            ->assertSee('EXPENSE-DESC-BETA')
            ->assertDontSee('WITHDRAW-DESC-GAMMA')
            ->assertSee(format_price(1000))
            ->assertSee(format_price(500));
    }

    public function test_expense_report_pdf_downloads_as_attachment(): void
    {
        $this->fixtures();

        $this->actingAs($this->admin())
            ->get(route('admin.reports.expense.pdf'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_expense_report_requires_view_reports(): void
    {
        $this->seedPermissions();

        $role = Role::create(['name' => 'Expense Report Denied', 'guard_name' => 'web']);
        $staff = User::factory()->create(['is_admin' => false]);
        Staff::create(['user_id' => $staff->id, 'role_id' => $role->id]);
        $staff->assignRole($role);

        $this->actingAs($staff)
            ->get(route('admin.reports.expense'))
            ->assertForbidden();
    }

    public function test_money_page_still_works_after_ledger_extraction(): void
    {
        $this->fixtures();

        $this->actingAs($this->admin())
            ->get(route('admin.money.index'))
            ->assertOk()
            ->assertSee('Ledger')
            ->assertSee('SALE-DESC-ALPHA')
            ->assertSee('EXPENSE-DESC-BETA');
    }
}
