<?php

namespace App\Http\Controllers;

use App\Models\Farm;
use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicMarketplaceController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'farm_id' => ['nullable', 'integer'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'sort' => ['nullable', 'string', 'in:newest,price-low,price-high,name'],
        ]);

        $baseQuery = Product::query()
            ->with(['farm.producer'])
            ->where('status', 'available')
            ->where('quantity_remaining', '>', 0)
            ->whereHas('farm', fn ($farmsQuery) => $farmsQuery
                ->where('status', 'active')
                ->whereHas('producer', fn ($producersQuery) => $producersQuery->where('status', 'active')));

        $categories = (clone $baseQuery)
            ->select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->values();

        $farms = Farm::query()
            ->where('status', 'active')
            ->whereHas('producer', fn ($producersQuery) => $producersQuery->where('status', 'active'))
            ->whereHas('products', fn ($productsQuery) => $productsQuery
                ->where('status', 'available')
                ->where('quantity_remaining', '>', 0))
            ->orderBy('farm_name')
            ->get(['id', 'farm_name'])
            ->map(fn (Farm $farm): array => ['id' => $farm->id, 'name' => $farm->farm_name])
            ->values();

        $search = trim($filters['search'] ?? '');
        $productQuery = clone $baseQuery;

        if ($search !== '') {
            $productQuery->where(function ($query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('farm', fn ($farmsQuery) => $farmsQuery->where(function ($farmSearch) use ($search): void {
                        $farmSearch->where('farm_name', 'like', "%{$search}%")
                            ->orWhere('location', 'like', "%{$search}%")
                            ->orWhere('county', 'like', "%{$search}%");
                    }));
            });
        }

        $productQuery
            ->when($filters['category'] ?? null, fn ($query, string $category) => $query->where('category', $category))
            ->when($filters['farm_id'] ?? null, fn ($query, int $farmId) => $query->where('farm_id', $farmId))
            ->when($filters['min_price'] ?? null, fn ($query, float $price) => $query->where('price', '>=', $price))
            ->when($filters['max_price'] ?? null, fn ($query, float $price) => $query->where('price', '<=', $price));

        match ($filters['sort'] ?? 'newest') {
            'price-low' => $productQuery->orderBy('price')->orderByDesc('created_at'),
            'price-high' => $productQuery->orderByDesc('price')->orderByDesc('created_at'),
            'name' => $productQuery->orderBy('name'),
            default => $productQuery->latest(),
        };

        $paginator = $productQuery->paginate(12, ['*'], 'products_page')->withQueryString();
        $products = $paginator->getCollection()
            ->map(fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'category' => $product->category,
                'description' => $product->description,
                'price' => (float) $product->price,
                'unit' => $product->unit,
                'quantity_remaining' => (float) $product->quantity_remaining,
                'image' => $product->image,
                'farm' => [
                    'id' => $product->farm_id,
                    'name' => $product->farm?->farm_name ?? 'Local farm',
                    'location' => $product->farm?->location,
                    'county' => $product->farm?->county,
                    'producer_name' => $product->farm?->producer?->full_name,
                ],
                'created_at' => $product->created_at?->toIso8601String(),
            ])
            ->values();

        return Inertia::render('PublicMarketplace', [
            'products' => $products,
            'categories' => $categories,
            'farms' => $farms,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'category' => $filters['category'] ?? '',
                'farm_id' => $filters['farm_id'] ?? '',
                'min_price' => $filters['min_price'] ?? '',
                'max_price' => $filters['max_price'] ?? '',
                'sort' => $filters['sort'] ?? 'newest',
            ],
            'pagination' => [
                'currentPage' => $paginator->currentPage(),
                'lastPage' => $paginator->lastPage(),
                'perPage' => $paginator->perPage(),
                'firstItem' => $paginator->firstItem(),
                'lastItem' => $paginator->lastItem(),
                'total' => $paginator->total(),
            ],
        ]);
    }
}
