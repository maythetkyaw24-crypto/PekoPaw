<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\SpaPackage;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Spa packages and the stand-alone add-on services (two separate lists – no duplication). */
class SpaController extends Controller
{
    public function index()
    {
        return view('admin.spa.index', [
            'packages' => SpaPackage::withCount('bookingItems')->orderBy('price')->get(),
            'services' => Service::withCount('bookingItems')->orderBy('price')->get(),
            'hours' => config('shop.spa'),
        ]);
    }

    public function storePackage(Request $request)
    {
        SpaPackage::create($this->packageData($request) + ['is_active' => true]);

        return back()->with('success', 'Package added.');
    }

    public function updatePackage(Request $request, SpaPackage $package)
    {
        $package->update($this->packageData($request, $package) + ['is_active' => $request->boolean('is_active')]);

        return back()->with('success', 'Package updated.');
    }

    public function storeService(Request $request)
    {
        Service::create($this->serviceData($request) + ['is_active' => true]);

        return back()->with('success', 'Add-on service added.');
    }

    public function updateService(Request $request, Service $service)
    {
        $service->update($this->serviceData($request, $service) + ['is_active' => $request->boolean('is_active')]);

        return back()->with('success', 'Add-on service updated.');
    }

    private function packageData(Request $request, ?SpaPackage $p = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('spa_packages', 'name')->ignore($p?->spa_package_id, 'spa_package_id')],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0'],
            'duration_minutes' => ['required', 'integer', 'min:15', 'max:480'],
        ]);
    }

    private function serviceData(Request $request, ?Service $s = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('services', 'name')->ignore($s?->service_id, 'service_id')],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => ['required', 'numeric', 'min:0'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:240'],
        ]);
    }
}
