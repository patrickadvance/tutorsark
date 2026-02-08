<?php

namespace App\Http\Controllers\School\Api;

use App\Http\Controllers\Controller;
use App\Models\Module;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ModuleController extends Controller
{
    /**
     * Get a list of modules with filtering options.
     */
    public function __invoke(Request $request): JsonResponse
    {
        // Validate request parameters
        $this->validate($request, [
            'search' => 'sometimes|string|max:255',
            'parent_id' => 'sometimes|integer|exists:modules,id',
            'relationship' => 'sometimes|string',
            'paginate' => 'sometimes|integer|min:1|max:100',
        ]);

        // Initialize query
        $query = Module::active();

        // Apply search filter
        if ($request->filled('search')) {
            $searchTerm = $request->search;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'LIKE', '%'.$searchTerm.'%')
                    ->orWhere('description', 'LIKE', '%'.$searchTerm.'%')
                    ->orWhere('slug', 'LIKE', '%'.$searchTerm.'%');
            });
        }

        // Apply parent_id filter
        if ($request->filled('parent_id')) {
            $query->where('parent_id', $request->parent_id);
        }

        // Load relationships
        if ($request->filled('relationship')) {
            if (! method_exists(Module::class, $request->relationship)) {
                return response()->json(['error' => 'Invalid relationship'], 400);
            }

            $query->with($request->relationship)->has($request->relationship);
        }

        // Order results
        $query->orderBy('name', 'asc');

        // Return paginated or all results
        if ($request->filled('paginate')) {
            return response()->json($query->paginate($request->paginate));
        }

        return response()->json($query->get());
    }
}
