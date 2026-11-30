<?php

namespace Tests\Feature;

use App\Models\ExpenseCategory;
use App\Models\MoneyTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpenseCategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_new_category_while_recording_an_expense(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->from(route('admin.money.index'))
            ->post(route('admin.money.expense'), [
                'category' => 'Office Supplies',
                'amount' => 250,
                'expense_date' => now()->toDateString(),
                'description' => 'Printer paper',
            ])
            ->assertRedirect(route('admin.money.index'));

        $this->assertDatabaseHas('expense_categories', ['name' => 'Office Supplies']);
        $this->assertDatabaseHas('expenses', [
            'category' => 'Office Supplies',
            'amount' => 250.00,
        ]);
        $this->assertSame(1, MoneyTransaction::where('type', MoneyTransaction::TYPE_BUSINESS_EXPENSE)->count());
    }

    public function test_reusing_an_existing_category_does_not_duplicate_it(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        ExpenseCategory::create(['business_id' => 1, 'name' => 'Utilities']);

        $this->actingAs($admin)
            ->from(route('admin.money.index'))
            ->post(route('admin.money.expense'), [
                'category' => 'Utilities',
                'amount' => 150,
                'expense_date' => now()->toDateString(),
            ])
            ->assertRedirect(route('admin.money.index'));

        $this->assertSame(1, ExpenseCategory::where('name', 'Utilities')->count());
        $this->assertDatabaseHas('expenses', ['category' => 'Utilities', 'amount' => 150.00]);
    }

    public function test_money_page_shows_categories_from_database(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        ExpenseCategory::create(['business_id' => 1, 'name' => 'Office Supplies']);

        $this->actingAs($admin)
            ->get(route('admin.money.index'))
            ->assertOk()
            ->assertSee('Office Supplies')
            ->assertSee('expenseCategoryPicker');
    }
}
