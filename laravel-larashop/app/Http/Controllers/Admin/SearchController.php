<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ReadsFilters;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

/**
 * Pencarian di kepala panel. Setiap bagian hanya diisi jika petugas boleh membuka modulnya.
 */
class SearchController extends Controller
{
    use ReadsFilters;

    private const LIMIT = 5;

    public function __invoke(Request $request)
    {
        $search = $this->textFilter($request, 'q');
        $keyword = $this->likeKeyword($search ?? '');

        return view('admin.search', [
            'search' => $search,
            'products' => $this->results($search, Product::class, fn () => Product::with('category')->applyFilters(['search' => $search])),
            'orders' => $this->results($search, Order::class, fn () => Order::with('user')
                ->where(fn ($query) => $query->whereRaw("invoice_number like ? escape '!'", [$keyword])
                    ->orWhereHas('user', fn ($user) => $user->whereRaw("name like ? escape '!'", [$keyword]))
                    ->orWhereHas('returns', fn ($return) => $return->whereRaw("number like ? escape '!'", [$keyword])))),
            'users' => $this->results($search, User::class, fn () => User::with('role')
                ->where(fn ($query) => $query->whereRaw("name like ? escape '!'", [$keyword])
                    ->orWhereRaw("email like ? escape '!'", [$keyword]))),
        ]);
    }

    /**
     * @param  class-string  $model
     */
    private function results(?string $search, string $model, callable $query): Collection
    {
        return $search && Gate::allows('viewAny', $model) ? $query()->latest()->take(self::LIMIT)->get() : collect();
    }
}
