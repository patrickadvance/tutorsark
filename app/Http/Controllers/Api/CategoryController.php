<?php

namespace App\Http\Controllers\Api;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;

class CategoryController extends Controller
{
    /**
     * Get a list of categories with filtering options.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function __invoke(Request $request): JsonResponse
    {
        // Validate request parameters
        $this->validate($request, [
            'search' => 'sometimes|string|max:255',
            'parent_id' => 'sometimes|integer|exists:categories,id',
            'relationship' => 'sometimes|string',
            'paginate' => 'sometimes|integer|min:1|max:100',
        ]);

        // Initialize query
        $query = Category::active();

        // Apply search filter
        if ($request->filled('search')) {
            $searchTerm = $request->search;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'LIKE', '%' . $searchTerm . '%')
                  ->orWhere('description', 'LIKE', '%' . $searchTerm . '%')
                  ->orWhere('slug', 'LIKE', '%' . $searchTerm . '%');
            });
        }

        // Apply parent_id filter
        if ($request->filled('parent_id')) {
            $query->where('parent_id', $request->parent_id);
        }

        // Load relationships
        if ($request->filled('relationship')) {
            if (!method_exists(Category::class, $request->relationship)) {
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
