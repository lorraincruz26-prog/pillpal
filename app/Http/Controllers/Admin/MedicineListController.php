<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\MedicineList;
use App\Models\MedicineCategory;
use App\Models\AuditLog;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class MedicineListController extends Controller
{
    /**
     * Display a listing of active medicines.
     */
    public function index(Request $request)
    {
        $query = MedicineList::with(['category', 'medicines'])->active();

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('description', 'LIKE', "%{$search}%");
            });
        }

        // Get medicines
        $medicines = $query->get();

        // Apply client-side filtering and sorting
        if ($request->filled('category')) {
            $categoryId = $request->category;
            $medicines = $medicines->filter(function($medicine) use ($categoryId) {
                return $medicine->category_id == $categoryId;
            });
        }

        if ($request->filled('usage')) {
            $usageFilter = $request->usage;
            $medicines = $medicines->filter(function($medicine) use ($usageFilter) {
                if ($usageFilter === 'in_use') {
                    return $medicine->isInUse();
                } elseif ($usageFilter === 'not_in_use') {
                    return !$medicine->isInUse();
                }
                return true;
            });
        }

        // Sort
        if ($request->filled('sort')) {
            $sort = $request->sort;
            if ($sort === 'category') {
                $medicines = $medicines->sortBy(function($medicine) {
                    return $medicine->category->category_name;
                });
            } elseif ($sort === 'date_added') {
                $medicines = $medicines->sortByDesc('created_at');
            } else {
                // Default: sort by name
                $medicines = $medicines->sortBy('name');
            }
        } else {
            // Default: sort by name
            $medicines = $medicines->sortBy('name');
        }

        $categories = MedicineCategory::orderBy('category_name')->get();

        // Get count of deleted medicines for the trash link
        $deletedCount = MedicineList::onlyTrashed()->count();

        return view('pages.admin.medicine-list.index', compact('medicines', 'categories', 'deletedCount'));
    }

    /**
     * Display a listing of deleted/trash medicines.
     */
    public function trash()
    {
        $medicines = MedicineList::with(['category', 'medicines'])
            ->onlyTrashed()
            ->orderBy('deleted_at', 'desc')
            ->get();

        return view('pages.admin.medicine-list.trash', compact('medicines'));
    }

    /**
     * Show the form for creating a new medicine.
     */
    public function create()
    {
        $categories = MedicineCategory::orderBy('category_name')->get();
        return view('pages.admin.medicine-list.create', compact('categories'));
    }

    /**
     * Store a newly created medicine in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100|unique:medicine_list,name',
            'description' => 'nullable|string|max:500',
            'category_id' => 'required|exists:medicine_categories,id',
        ]);

        try {
            $medicine = MedicineList::create([
                'name' => $request->name,
                'description' => $request->description,
                'category_id' => $request->category_id,
            ]);

            // Log audit action
            AuditLog::create([
                'admin_id' => Auth::id(),
                'action' => 'create',
                'model_type' => 'MedicineList',
                'model_id' => $medicine->id,
                'description' => "Created new medicine '{$medicine->name}' in category '{$medicine->category->category_name}'",
                'old_values' => null,
                'new_values' => $medicine->toArray(),
            ]);

            return redirect()->route('admin.medicine-list.index')
                ->with('success', 'Medicine added successfully to the system database!');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Failed to add medicine. Please try again.')
                ->withInput();
        }
    }

    /**
     * Display the specified medicine.
     */
    public function show(MedicineList $medicineList)
    {
        $medicineList->load(['category', 'medicines.user']);
        return view('pages.admin.medicine-list.show', compact('medicineList'));
    }

    /**
     * Show the form for editing the specified medicine.
     */
    public function edit(MedicineList $medicineList)
    {
        $categories = MedicineCategory::orderBy('category_name')->get();
        return view('pages.admin.medicine-list.edit', compact('medicineList', 'categories'));
    }

    /**
     * Update the specified medicine in storage.
     */
    public function update(Request $request, MedicineList $medicineList)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('medicine_list')->ignore($medicineList->id)],
            'description' => 'nullable|string|max:500',
            'category_id' => 'required|exists:medicine_categories,id',
        ]);

        try {
            // Check if medicine is in use and warn if category is being changed
            $inUse = $medicineList->isInUse();
            $categoryChanged = $medicineList->category_id != $request->category_id;

            if ($inUse && $categoryChanged) {
                return redirect()->back()
                    ->with('warning', 'Warning: This medicine is currently used by ' . $medicineList->getUsageCount() . ' user(s). Changing the category may affect existing medicine records.')
                    ->withInput();
            }

            $oldValues = $medicineList->toArray();

            $medicineList->update([
                'name' => $request->name,
                'description' => $request->description,
                'category_id' => $request->category_id,
            ]);

            // Log audit action
            AuditLog::create([
                'admin_id' => Auth::id(),
                'action' => 'update',
                'model_type' => 'MedicineList',
                'model_id' => $medicineList->id,
                'description' => "Updated medicine '{$medicineList->name}' (previously '{$oldValues['name']}')",
                'old_values' => $oldValues,
                'new_values' => $medicineList->toArray(),
            ]);

            $message = $inUse
                ? 'Medicine updated successfully! Note: This medicine is currently in use by ' . $medicineList->getUsageCount() . ' user(s).'
                : 'Medicine updated successfully!';

            return redirect()->route('admin.medicine-list.index')->with('success', $message);
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Failed to update medicine. Please try again.')
                ->withInput();
        }
    }

    /**
     * Soft delete the specified medicine from storage.
     */
    public function destroy(MedicineList $medicineList)
    {
        if ($medicineList->isInUse()) {
            $userCount = $medicineList->getUsageCount();
            return redirect()->back()
                ->with('error', "Cannot delete this medicine. It is currently in use by {$userCount} user(s). Please remove all user associations first.");
        }

        try {
            $oldValues = $medicineList->toArray();

            $medicineList->delete(); // Soft delete

            // Log audit action
            AuditLog::create([
                'admin_id' => Auth::id(),
                'action' => 'delete',
                'model_type' => 'MedicineList',
                'model_id' => $medicineList->id,
                'description' => "Soft deleted medicine '{$medicineList->name}' from category '{$medicineList->category->category_name}'",
                'old_values' => $oldValues,
                'new_values' => null,
            ]);

            return redirect()->route('admin.medicine-list.index')
                ->with('success', 'Medicine moved to trash successfully!');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Failed to delete medicine. Please try again.');
        }
    }

    /**
     * Restore the specified medicine from trash.
     */
    public function restore($id)
    {
        try {
            $medicine = MedicineList::withTrashed()->findOrFail($id);

            $medicine->restore();

            // Log audit action
            AuditLog::create([
                'admin_id' => Auth::id(),
                'action' => 'restore',
                'model_type' => 'MedicineList',
                'model_id' => $medicine->id,
                'description' => "Restored medicine '{$medicine->name}' from trash",
                'old_values' => ['deleted_at' => $medicine->deleted_at],
                'new_values' => ['deleted_at' => null],
            ]);

            return redirect()->route('admin.medicine-list.trash')
                ->with('success', 'Medicine restored successfully!');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Failed to restore medicine. Please try again.');
        }
    }

    /**
     * Permanently delete the specified medicine from storage.
     */
    public function forceDelete($id)
    {
        try {
            $medicine = MedicineList::withTrashed()->findOrFail($id);

            if ($medicine->isInUse()) {
                return redirect()->back()
                    ->with('error', 'Cannot permanently delete this medicine. It is still in use by users.');
            }

            $oldValues = $medicine->toArray();

            $medicine->forceDelete();

            // Log audit action
            AuditLog::create([
                'admin_id' => Auth::id(),
                'action' => 'force_delete',
                'model_type' => 'MedicineList',
                'model_id' => $medicine->id,
                'description' => "Permanently deleted medicine '{$medicine->name}' from trash",
                'old_values' => $oldValues,
                'new_values' => null,
            ]);

            return redirect()->route('admin.medicine-list.trash')
                ->with('success', 'Medicine permanently deleted!');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Failed to permanently delete medicine. Please try again.');
        }
    }

    /**
     * Bulk operations for medicines.
     */
    public function bulkAction(Request $request)
    {
        $request->validate([
            'action' => 'required|in:delete,restore,force_delete',
            'medicine_ids' => 'required|array',
            'medicine_ids.*' => 'integer',
        ]);

        $medicineIds = $request->medicine_ids;
        $action = $request->action;

        try {
            DB::beginTransaction();

            $medicines = MedicineList::withTrashed()->whereIn('id', $medicineIds)->get();

            switch ($action) {
                case 'delete':
                    $deletableMedicines = $medicines->filter(function ($medicine) {
                        return !$medicine->isInUse();
                    });

                    if ($deletableMedicines->count() !== $medicines->count()) {
                        $inUseCount = $medicines->count() - $deletableMedicines->count();
                        DB::rollBack();
                        return redirect()->back()
                            ->with('error', "{$inUseCount} medicine(s) cannot be deleted because they are in use by users.");
                    }

                    $deletedMedicines = MedicineList::whereIn('id', $deletableMedicines->pluck('id'))->get();

                    MedicineList::whereIn('id', $deletableMedicines->pluck('id'))->delete();

                    // Log bulk delete audit actions
                    foreach ($deletedMedicines as $medicine) {
                        AuditLog::create([
                            'admin_id' => Auth::id(),
                            'action' => 'bulk_delete',
                            'model_type' => 'MedicineList',
                            'model_id' => $medicine->id,
                            'description' => "Bulk soft deleted medicine '{$medicine->name}' as part of bulk operation",
                            'old_values' => $medicine->toArray(),
                            'new_values' => null,
                        ]);
                    }

                    $message = "{$deletableMedicines->count()} medicine(s) moved to trash!";
                    break;

                case 'restore':
                    $restoredMedicines = MedicineList::withTrashed()->whereIn('id', $medicineIds)->get();

                    MedicineList::withTrashed()->whereIn('id', $medicineIds)->restore();

                    // Log bulk restore audit actions
                    foreach ($restoredMedicines as $medicine) {
                        AuditLog::create([
                            'admin_id' => Auth::id(),
                            'action' => 'bulk_restore',
                            'model_type' => 'MedicineList',
                            'model_id' => $medicine->id,
                            'description' => "Bulk restored medicine '{$medicine->name}' as part of bulk operation",
                            'old_values' => ['deleted_at' => $medicine->deleted_at],
                            'new_values' => ['deleted_at' => null],
                        ]);
                    }

                    $message = count($medicineIds) . " medicine(s) restored!";
                    break;

                case 'force_delete':
                    $forceDeletableMedicines = $medicines->filter(function ($medicine) {
                        return !$medicine->isInUse();
                    });

                    if ($forceDeletableMedicines->count() !== $medicines->count()) {
                        $inUseCount = $medicines->count() - $forceDeletableMedicines->count();
                        DB::rollBack();
                        return redirect()->back()
                            ->with('error', "{$inUseCount} medicine(s) cannot be permanently deleted because they are in use by users.");
                    }

                    // Log bulk force delete audit actions before deletion
                    foreach ($forceDeletableMedicines as $medicine) {
                        AuditLog::create([
                            'admin_id' => Auth::id(),
                            'action' => 'bulk_force_delete',
                            'model_type' => 'MedicineList',
                            'model_id' => $medicine->id,
                            'description' => "Bulk permanently deleted medicine '{$medicine->name}' as part of bulk operation",
                            'old_values' => $medicine->toArray(),
                            'new_values' => null,
                        ]);
                    }

                    MedicineList::withTrashed()->whereIn('id', $forceDeletableMedicines->pluck('id'))->forceDelete();
                    $message = count($forceDeletableMedicines) . " medicine(s) permanently deleted!";
                    break;
            }

            DB::commit();

            $redirectRoute = in_array($action, ['restore', 'force_delete'])
                ? 'admin.medicine-list.trash'
                : 'admin.medicine-list.index';

            return redirect()->route($redirectRoute)->with('success', $message);

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Bulk operation failed. Please try again.');
        }
    }
}
