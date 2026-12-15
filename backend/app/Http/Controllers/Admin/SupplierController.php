<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\Supplier;

/**
 * The admin's Suppliers page: who the FabLab buys from.
 *
 * index() lists and searches them (name, contact person, email, phone);
 * store(), update() and destroy() add, edit and delete. destroy() refuses a
 * supplier that still has purchase orders or raw materials, since both
 * cascade on delete and the history would go with it. Its product links
 * (product_suppliers) go with it; textures and machines only lose their
 * supplier.
 *
 * A product's suppliers and costs are set on the product's own page
 * (ProductController::assignSuppliers()).
 */
class SupplierController extends Controller
{
    public function index(Request $request)
    {
        // Cleared search fields arrive as null, not '', once
        // ConvertEmptyStringsToNull has been through them.
        $search = (string) $request->input('search', '');
        $perPage = (int) $request->input('per_page', 10);
        // The sizes the page offers. Anything else (a huge or negative number
        // typed into the address bar) falls back to the default.
        if (! in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $query = Supplier::latest();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('contact_person', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $suppliers = $query->paginate($perPage)->withQueryString();

        return view('admin.suppliers.suppliers', compact('suppliers', 'search', 'perPage'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255|unique:suppliers,email',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
        ]);

        Supplier::create($request->all());

        return redirect()->route('admin.suppliers.index')->with('success', 'Supplier added successfully.');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255|unique:suppliers,email,' . $id . ',supplier_id',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
        ]);

        $supplier = Supplier::findOrFail($id);
        $supplier->update($request->all());

        return redirect()->route('admin.suppliers.index')->with('success', 'Supplier updated successfully.');
    }

    public function destroy($id)
    {
        $supplier = Supplier::findOrFail($id);

        // Both purchase_orders.supplier_id and raw_materials.supplier_id cascade
        // on delete, so removing a supplier in use would erase its procurement
        // history and every material bought from it.
        $blockers = [];

        $poCount = \App\Models\PurchaseOrder::where('supplier_id', $id)->count();
        if ($poCount > 0) {
            $blockers[] = "{$poCount} purchase order(s)";
        }

        $materialCount = \App\Models\RawMaterial::where('supplier_id', $id)->count();
        if ($materialCount > 0) {
            $blockers[] = "{$materialCount} raw material(s)";
        }

        if ($blockers !== []) {
            return back()->with('error', "\"{$supplier->name}\" is still referenced by " . implode(' and ', $blockers) . '. Reassign those first — deleting the supplier would delete them too.');
        }

        // A deleted material only hides: its row, with its Usage Log, stays,
        // and the cascade would erase it for good. The app can't bring one
        // back to reassign it, so the supplier stays.
        $deletedMaterials = \App\Models\RawMaterial::onlyTrashed()->where('supplier_id', $id)->count();
        if ($deletedMaterials > 0) {
            return back()->with('error', "\"{$supplier->name}\" can't be deleted. {$deletedMaterials} deleted raw material(s) still name it, and deleting the supplier would erase them and their Usage Log history.");
        }

        $supplier->delete();

        return redirect()->route('admin.suppliers.index')->with('success', 'Supplier deleted successfully.');
    }
}
