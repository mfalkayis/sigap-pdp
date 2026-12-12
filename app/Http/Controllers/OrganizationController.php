<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class OrganizationController extends Controller
{
    /**
     * Memperbarui informasi kop surat & logo organisasi (Khusus DPO).
     */
    public function updateLetterhead(Request $request): RedirectResponse
    {
        $user = $request->user();
        $organization = Organization::findOrFail($user->organization_id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:400'],
            'phone' => ['nullable', 'string', 'max:60'],
            'website' => ['nullable', 'string', 'max:150'],
            'dpo_title' => ['nullable', 'string', 'max:150'],
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,svg,webp', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
        ]);

        $updateData = [
            'name' => $validated['name'],
            'address' => $validated['address'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'website' => $validated['website'] ?? null,
            'dpo_title' => $validated['dpo_title'] ?: 'Data Protection Officer',
        ];

        if ($request->boolean('remove_logo') && $organization->logo_path) {
            Storage::disk('local')->delete($organization->logo_path);
            $updateData['logo_path'] = null;
        }

        if ($request->hasFile('logo')) {
            if ($organization->logo_path) {
                Storage::disk('local')->delete($organization->logo_path);
            }
            $updateData['logo_path'] = $request->file('logo')->store("logos/{$organization->id}", 'local');
        }

        $organization->update($updateData);

        AuditLogger::record(
            action: 'organization_letterhead_updated',
            entityType: 'Organization',
            entityId: $organization->id,
            detail: ['name' => $organization->name, 'has_logo' => $organization->logo_path !== null]
        );

        return back()->with('success', 'Organization letterhead settings have been updated.');
    }

    /**
     * Menyajikan berkas logo organisasi secara aman hanya untuk anggota organisasi tersebut.
     */
    public function showLogo(Request $request, int $id): Response
    {
        $user = $request->user();
        abort_unless($user && $user->organization_id === $id, 403);

        $organization = Organization::findOrFail($id);
        if (! $organization->logo_path || ! Storage::disk('local')->exists($organization->logo_path)) {
            abort(404);
        }

        return Storage::disk('local')->response($organization->logo_path);
    }
}
