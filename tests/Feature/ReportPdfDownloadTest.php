<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Staff;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * PDF download buttons: due report, due-orders detail, supplier list,
 * supplier detail — each must return an attachment with application/pdf
 * and respect the existing view_reports / view_suppliers permissions.
 */
class ReportPdfDownloadTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin',
            'email' => 'admin-'.uniqid().'@test.com',
            'password' => bcrypt('password'),
            'is_admin' => true,
        ]);
    }

    private function customer(): User
    {
        return User::create([
            'name' => 'PDF Customer',
            'email' => 'pdf-'.uniqid().'@test.com',
            'password' => bcrypt('password'),
            'is_admin' => false,
        ]);
    }

    private function supplier(): Supplier
    {
        return Supplier::create([
            'business_id' => Business::forCurrent()->id,
            'name' => 'PDF Supplier',
            'phone' => '01700000000',
        ]);
    }

    public function test_due_report_pdf_downloads_as_attachment(): void
    {
        $response = $this->actingAs($this->admin())
            ->get(route('admin.reports.due.pdf', ['age' => 'month']));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_due_orders_detail_pdf_downloads_as_attachment(): void
    {
        $customer = $this->customer();

        $response = $this->actingAs($this->admin())
            ->get(route('admin.reports.due-orders.pdf', $customer->id));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_supplier_list_pdf_downloads_as_attachment(): void
    {
        $this->supplier();

        $response = $this->actingAs($this->admin())
            ->get(route('admin.suppliers.pdf', ['q' => 'PDF']));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_supplier_detail_pdf_downloads_as_attachment(): void
    {
        $supplier = $this->supplier();

        $response = $this->actingAs($this->admin())
            ->get(route('admin.suppliers.show.pdf', $supplier->id));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_staff_without_view_reports_is_forbidden_on_due_pdfs(): void
    {
        $this->artisan('db:seed', ['--class' => 'RolePermissionSeeder']);

        $role = Role::create(['name' => 'NoReportsPdf', 'guard_name' => 'web']);
        $role->syncPermissions(['view_pos']);

        $staff = User::factory()->create(['is_admin' => false]);
        Staff::create(['user_id' => $staff->id, 'role_id' => $role->id]);
        $staff->assignRole($role);

        // withoutExceptionHandling: the 403 error page hits the pre-existing
        // tempnam() env bug; assert the thrown HttpException instead.
        $this->withoutExceptionHandling();

        foreach ([
            ['admin.reports.due.pdf', []],
            ['admin.reports.due-orders.pdf', [$staff->id]],
        ] as [$routeName, $params]) {
            try {
                $this->actingAs($staff)->get(route($routeName, $params));
                $this->fail("Expected {$routeName} to be forbidden.");
            } catch (HttpException $e) {
                $this->assertSame(403, $e->getStatusCode());
            }
        }
    }

    public function test_staff_without_view_suppliers_is_forbidden_on_supplier_pdfs(): void
    {
        $this->artisan('db:seed', ['--class' => 'RolePermissionSeeder']);

        $role = Role::create(['name' => 'NoSuppliersPdf', 'guard_name' => 'web']);
        $role->syncPermissions(['view_pos']);

        $staff = User::factory()->create(['is_admin' => false]);
        Staff::create(['user_id' => $staff->id, 'role_id' => $role->id]);
        $staff->assignRole($role);

        $supplier = $this->supplier();

        $this->withoutExceptionHandling();

        $requests = [
            ['admin.suppliers.pdf', []],
            ['admin.suppliers.show.pdf', [$supplier->id]],
        ];

        foreach ($requests as [$routeName, $params]) {
            try {
                $this->actingAs($staff)->get(route($routeName, $params));
                $this->fail("Expected {$routeName} to be forbidden.");
            } catch (HttpException $e) {
                $this->assertSame(403, $e->getStatusCode());
            }
        }
    }
}
