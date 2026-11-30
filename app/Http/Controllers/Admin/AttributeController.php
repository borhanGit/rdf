<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attribute;
use App\Models\AttributeValue;
use Illuminate\Http\Request;

class AttributeController extends Controller
{
    public function __construct()
    {
        $this->middleware(['permission:view_products'])->only(['index']);
        $this->middleware(['permission:create_products'])->only(['store', 'storeValue']);
        $this->middleware(['permission:edit_products'])->only(['edit', 'update', 'updateValue']);
        $this->middleware(['permission:delete_products'])->only(['destroy', 'destroyValue']);
    }

    public function index()
    {
        $attributes = Attribute::with('values')->latest()->paginate(20);

        return view('admin.attributes.index', compact('attributes'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        Attribute::create($validated);

        return back()->with('success', 'Attribute created.');
    }

    public function edit(Attribute $attribute)
    {
        return view('admin.attributes.edit', [
            'attribute' => $attribute,
            'values' => $attribute->values()->latest()->paginate(50),
        ]);
    }

    public function update(Request $request, Attribute $attribute)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $attribute->update([
            'name' => $validated['name'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.attributes.edit', $attribute)
            ->with('success', 'Attribute updated.');
    }

    public function destroy(Attribute $attribute)
    {
        $attribute->delete();

        return back()->with('success', 'Attribute deleted.');
    }

    public function storeValue(Request $request, Attribute $attribute)
    {
        $validated = $request->validate([
            'value' => ['required', 'string', 'max:255'],
            'color_code' => ['nullable', 'string', 'max:20'],
        ]);

        $attribute->values()->create([
            'value' => $validated['value'],
            'color_code' => $validated['color_code'] ?? null,
        ]);

        return back()->with('success', 'Value added.');
    }

    public function updateValue(Request $request, Attribute $attribute, AttributeValue $value)
    {
        $validated = $request->validate([
            'value' => ['required', 'string', 'max:255'],
            'color_code' => ['nullable', 'string', 'max:20'],
        ]);

        $value->update($validated);

        return back()->with('success', 'Value updated.');
    }

    public function destroyValue(Attribute $attribute, AttributeValue $value)
    {
        $value->delete();

        return back()->with('success', 'Value deleted.');
    }
}
