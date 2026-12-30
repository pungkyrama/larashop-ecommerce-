<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\HandlesUploads;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BannerRequest;
use App\Models\Banner;

class BannerController extends Controller
{
    use HandlesUploads;

    public function index()
    {
        $banners = Banner::orderBy('sort_order')->paginate(10);

        return view('admin.banners.index', compact('banners'));
    }

    public function create()
    {
        return view('admin.banners.form', ['banner' => new Banner(['sort_order' => 0, 'is_active' => true])]);
    }

    public function store(BannerRequest $request)
    {
        $data = $request->safe()->except('version');
        $data['image'] = $this->uploadFile($request, 'image', 'banners');

        Banner::create($data);

        return redirect()->route('admin.banners.index')->with('success', 'Banner berhasil ditambahkan.');
    }

    public function edit(Banner $banner)
    {
        return view('admin.banners.form', compact('banner'));
    }

    public function update(BannerRequest $request, Banner $banner)
    {
        $data = $request->safe()->except('version');
        $data['image'] = $this->uploadFile($request, 'image', 'banners', $banner->image);

        $banner->update($data);

        return redirect()->route('admin.banners.index')->with('success', 'Banner berhasil diperbarui.');
    }

    public function destroy(Banner $banner)
    {
        $this->deleteFile($banner->image);
        $banner->delete();

        return back()->with('success', 'Banner berhasil dihapus.');
    }
}
