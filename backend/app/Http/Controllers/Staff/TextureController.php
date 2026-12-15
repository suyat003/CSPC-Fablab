<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\Texture;
use App\Models\Supplier;

/**
 * The staff Textures page: the texture list and editing one. Staff can't add
 * or delete a texture.
 *
 * update() saves the name, description, image, supplier, cost, stock,
 * low-stock line, unit, price modifier, and the raw material drawn for each
 * item made in it (Models\Concerns\ConsumesRawMaterial). Stock is typed
 * straight in: textures have no usage ledger, unlike raw materials.
 *
 * Staff's copy of Admin\TextureController, without store() or destroy();
 * its form has no department or report counters (units_*).
 * Staff\ColorController does the same for plain colours.
 */
class TextureController extends Controller
{
    public function index(Request $request)
    {
        $perPage = (int) $request->query('per_page', 12);
        if (!in_array($perPage, [12, 24, 48, 96])) {
            $perPage = 12;
        }

        $search = trim((string) $request->query('search', ''));

        $query = Texture::with('supplier');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('unit', 'like', "%{$search}%")
                  ->orWhereHas('supplier', function ($s) use ($search) {
                      $s->where('name', 'like', "%{$search}%");
                  });
            });
        }

        $textures = $query->latest()->paginate($perPage)->withQueryString();
        $suppliers = Supplier::all();
        $materials = \App\Models\RawMaterial::orderBy('name')->get(['raw_material_id', 'name', 'unit']);

        return view('staff.textures.index', compact('textures', 'suppliers', 'perPage', 'search', 'materials'));
    }

    public function update(Request $request, $id)
    {
        $texture = Texture::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'image_file' => 'nullable|image|max:2048',
            'supplier_id' => 'nullable|exists:suppliers,supplier_id',
            'cost_per_unit' => 'nullable|numeric|min:0',
            'stock_quantity' => 'nullable|numeric|min:0',
            'low_stock_threshold' => 'nullable|numeric|min:0',
            'unit' => ['nullable', Rule::in(\App\Enums\MaterialUnit::allowedFor($texture->unit))],
            'price_modifier' => 'nullable|numeric|min:0',
        ] + Texture::MATERIAL_VALIDATION_RULES, [
            'unit.in' => 'Pick a unit from the list.',
        ] + Texture::MATERIAL_VALIDATION_MESSAGES);

        // Only what the staff form edits. except() used to pass on anything
        // else in the request too, so a hand-made one could set the image
        // path, the department or the unit counters, none of them checked here.
        $data = Texture::normaliseMaterial($request->only([
            'name', 'description', 'supplier_id', 'cost_per_unit', 'stock_quantity',
            'low_stock_threshold', 'unit', 'price_modifier',
            'raw_material_id', 'material_quantity',
        ]));

        // `textures.unit` is NOT NULL with a 'pcs' default, and Laravel turns an
        // empty form field into null — which would fail the update rather than
        // fall back to the default. Dropping the key lets the column decide.
        if (array_key_exists('unit', $data) && ($data['unit'] === null || $data['unit'] === '')) {
            unset($data['unit']);
        }

        if ($request->hasFile('image_file')) {
            $data['image_path'] = $texture->storeImage($request->file('image_file'));
        }

        $texture->update($data);

        return redirect()->route('staff.textures.index')->with('success', 'Texture updated successfully.');
    }
}
