<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SupplierPaymentRequest;
use App\Http\Requests\SupplierStoreRequest;
use App\Http\Requests\SupplierUpdateRequest;
use App\Models\Business;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\MonthlyClosingService;
use App\Services\PurchaseService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SupplierController extends Controller
{
    public function __construct(
        protected PurchaseService $purchases,
        protected MonthlyClosingService $closings,
    ) {
        $this->middleware(['permission:view_suppliers'])->only(['index', 'show', 'pdfList', 'pdf']);
        $this->middleware(['permission:create_suppliers'])->only(['create', 'store']);
        $this->middleware(['permission:edit_suppliers'])->only(['edit', 'update']);
        $this->middleware(['permission:pay_suppliers'])->only(['pay']);
    }

    public function index(Request $request)
    {
        $suppliers = $this->supplierQuery($request->input('q'))
            ->paginate(15)
            ->withQueryString()
            ->through(function (Supplier $supplier) {
                $supplier->payable = round((float) ($supplier->payable ?? 0) + (float) $supplier->previous_payable, 0);

                return $supplier;
            });

        // Header total must cover ALL suppliers, not just the current page.
        $totalPayable = round((float) Purchase::sum('due_amount') + (float) Supplier::sum('previous_payable'), 0);

        // Inline search (admin list pages): return only the results partial.
        if ($request->ajax()) {
            return view('admin.suppliers._results', compact('suppliers'));
        }

        return view('admin.suppliers.index', compact('suppliers', 'totalPayable'));
    }

    /**
     * Shared aggregate query for the supplier list page and its PDF (§5):
     * one query instead of payableBalance() per row (N+1).
     */
    private function supplierQuery(?string $term)
    {
        return Supplier::query()
            ->withCount('purchases')
            ->withSum('purchases as payable', 'due_amount')
            ->when($term, function ($query) use ($term) {
                $query->where(function ($q) use ($term) {
                    $q->where('name', 'like', "%{$term}%")
                        ->orWhere('phone', 'like', "%{$term}%");
                });
            })
            ->orderBy('name');
    }

    public function pdfList(Request $request)
    {
        $term = $request->input('q');

        $suppliers = $this->supplierQuery($term)
            ->get()
            ->map(function (Supplier $supplier) {
                $supplier->payable = round((float) ($supplier->payable ?? 0) + (float) $supplier->previous_payable, 0);

                return $supplier;
            });

        return $this->pdfAttachment('admin.suppliers.pdf-list', [
            'suppliers' => $suppliers,
            'totalPayable' => round((float) Purchase::sum('due_amount') + (float) Supplier::sum('previous_payable'), 0),
            'searchTerm' => $term,
        ], 'suppliers.pdf');
    }

    public function pdf(Supplier $supplier)
    {
        $purchases = $supplier->purchases()->latest()->get();

        return $this->pdfAttachment('admin.suppliers.pdf-show', [
            'supplier' => $supplier,
            'purchases' => $purchases,
            'payable' => $supplier->payableBalance(),
        ], 'supplier-'.$supplier->id.'.pdf');
    }

    /**
     * Attachment response for supplier PDFs — mPDF options identical to
     * ReportController's (Bengali font backup, script-to-lang).
     */
    private function pdfAttachment(string $view, array $data, string $filename)
    {
        $pdf = \PDF::loadView($view, $data, [], [
            'instanceConfigurator' => function ($mpdf) {
                $mpdf->useSubstitutions = true;
                $mpdf->backupSubsFont = ['dejavusanscondensed'];
                $mpdf->autoScriptToLang = true;
                $mpdf->autoLangToFont = true;
            },
        ]);

        return response($pdf->output())
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="'.$filename.'"');
    }

    public function create()
    {
        return view('admin.suppliers.create');
    }

    public function store(SupplierStoreRequest $request)
    {
        $validated = $request->validated();

        Supplier::create([
            'business_id' => Business::forCurrent()->id,
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            // Nullable input living in a NOT NULL column.
            'previous_payable' => (float) ($validated['previous_payable'] ?? 0),
        ]);

        return redirect()->route('admin.suppliers.index')->with('success', 'Supplier added.');
    }

    public function show(Supplier $supplier)
    {
        $supplier->load('purchases.items');

        $purchases = $supplier->purchases()->latest()->get();
        $payable = $supplier->payableBalance();

        return view('admin.suppliers.show', compact('supplier', 'purchases', 'payable'));
    }

    public function edit(Supplier $supplier)
    {
        return view('admin.suppliers.edit', compact('supplier'));
    }

    public function update(SupplierUpdateRequest $request, Supplier $supplier)
    {
        $validated = $request->validated();

        $supplier->update([
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            // Nullable input living in a NOT NULL column.
            'previous_payable' => (float) ($validated['previous_payable'] ?? 0),
        ]);

        return redirect()
            ->route('admin.suppliers.show', $supplier)
            ->with('success', 'Supplier updated.');
    }

    public function pay(SupplierPaymentRequest $request, Supplier $supplier)
    {
        $duePurchases = $supplier->purchases()
            ->where('due_amount', '>', 0)
            ->orderBy('purchase_date')
            ->get();

        if ($duePurchases->isEmpty() && (float) $supplier->previous_payable <= 0) {
            return back()->withErrors(['message' => 'No outstanding balance owed to this supplier.']);
        }

        $validated = $request->validated();

        // §10.9: guard on the date the money actually moves — the parsed
        // request date, not today(). Otherwise a payment backdated into a
        // closed month would slip past the guard.
        $paymentDate = ($validated['date'] ?? null)
            ? Carbon::parse($validated['date'])->startOfDay()
            : today();

        if ($this->closings->isPeriodLocked($paymentDate)) {
            return back()->withErrors(['message' => 'This month is closed. Reopen it to make changes.']);
        }

        $this->purchases->paySupplierAcross(
            $duePurchases,
            (float) $validated['amount'],
            $paymentDate,
            $validated['note'] ?? null,
            $supplier
        );

        return back()->with('success', 'Supplier payment recorded.');
    }
}
