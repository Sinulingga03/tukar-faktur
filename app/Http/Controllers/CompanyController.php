<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class CompanyController extends Controller
{
    public function index()
    {
        $companies = Company::withCount('receipts')->orderBy('code')->get();
        return Inertia::render('Companies/Index', [
            'companies' => $companies,
        ]);
    }

    public function update(Request $request, Company $company)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string|in:PT,CV',
            'address' => 'nullable|string',
            'phone' => 'nullable|string|max:100',
            'email' => 'nullable|email|max:255',
            'npwp' => 'nullable|string|max:50',
            'default_receiver_name' => 'nullable|string|max:255',
            'default_receiver_title' => 'nullable|string|max:255',
            'logo' => 'nullable|image|max:2048|mimes:jpeg,jpg,png,webp',
        ]);

        // Handle logo upload
        if ($request->hasFile('logo')) {
            // Delete old logo if exists
            if ($company->logo_path && Storage::disk('public')->exists($company->logo_path)) {
                Storage::disk('public')->delete($company->logo_path);
            }
            // Use company code as filename with original extension
            $extension = $request->file('logo')->getClientOriginalExtension();
            $filename = $company->code . '.' . strtolower($extension);
            $path = $request->file('logo')->storeAs('company_logos', $filename, 'public');
            $validated['logo_path'] = $path;
        }

        $company->update($validated);

        return back()->with('success', "Data {$company->code} berhasil diperbarui");
    }

    public function uploadLogo(Request $request, Company $company)
    {
        $request->validate([
            'logo' => 'required|image|max:2048|mimes:jpeg,jpg,png,webp',
        ]);

        // Delete old logo if exists
        if ($company->logo_path && Storage::disk('public')->exists($company->logo_path)) {
            Storage::disk('public')->delete($company->logo_path);
        }

        // Use company code as filename with original extension
        $extension = $request->file('logo')->getClientOriginalExtension();
        $filename = $company->code . '.' . strtolower($extension);
        $path = $request->file('logo')->storeAs('company_logos', $filename, 'public');
        $company->update(['logo_path' => $path]);

        // Inertia form submissions expect an Inertia response; plain fetch/XHR gets JSON.
        if ($request->header('X-Inertia')) {
            return back()->with('success', 'Logo berhasil diupload');
        }

        return response()->json([
            'success' => true,
            'logo_url' => Storage::url($path),
            'message' => 'Logo berhasil diupload',
        ]);
    }

    public function deleteLogo(Company $company)
    {
        if ($company->logo_path && Storage::disk('public')->exists($company->logo_path)) {
            Storage::disk('public')->delete($company->logo_path);
        }

        $company->update(['logo_path' => null]);

        return response()->json([
            'success' => true,
            'message' => 'Logo berhasil dihapus',
        ]);
    }
}
