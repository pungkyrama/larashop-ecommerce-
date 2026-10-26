<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CourierRequest;
use App\Models\Courier;

class CourierController extends Controller
{
    public function index()
    {
        $couriers = Courier::withCount('orders')->orderBy('name')->paginate(10);

        return view('admin.couriers.index', compact('couriers'));
    }

    public function create()
    {
        return view('admin.couriers.form', ['courier' => new Courier(['is_active' => true])]);
    }

    public function store(CourierRequest $request)
    {
        Courier::create($request->validated());

        return redirect()->route('admin.couriers.index')->with('success', 'Kurir berhasil ditambahkan.');
    }

    public function edit(Courier $courier)
    {
        return view('admin.couriers.form', compact('courier'));
    }

    public function update(CourierRequest $request, Courier $courier)
    {
        $courier->update($request->validated());

        return redirect()->route('admin.couriers.index')->with('success', 'Kurir berhasil diperbarui.');
    }

    public function destroy(Courier $courier)
    {
        $courier->delete();

        return back()->with('success', 'Kurir berhasil dihapus.');
    }
}
