<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BankAccountController extends Controller
{
    public function index(): Response
    {
        $accounts = BankAccount::query()
            ->orderBy('sort_order')
            ->orderBy('bank_name')
            ->get([
                'id',
                'bank_name',
                'account_number',
                'account_holder',
                'instructions',
                'is_active',
                'sort_order',
            ]);

        return Inertia::render('admin/BankAccountsManager', [
            'accounts' => $accounts,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateAccount($request);
        $validated['sort_order'] = (int) ($validated['sort_order'] ?? BankAccount::count());
        $validated['is_active'] = (bool) ($validated['is_active'] ?? true);

        BankAccount::query()->create($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Rekening pembayaran berhasil ditambahkan.']);

        return back();
    }

    public function update(Request $request, BankAccount $bankAccount): RedirectResponse
    {
        $validated = $this->validateAccount($request);
        $validated['is_active'] = (bool) ($validated['is_active'] ?? false);
        $validated['sort_order'] = (int) ($validated['sort_order'] ?? $bankAccount->sort_order);

        $bankAccount->update($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Rekening pembayaran berhasil diperbarui.']);

        return back();
    }

    public function destroy(BankAccount $bankAccount): RedirectResponse
    {
        $bankAccount->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Rekening pembayaran berhasil dihapus.']);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function validateAccount(Request $request): array
    {
        return $request->validate([
            'bank_name' => ['required', 'string', 'max:100'],
            'account_number' => ['required', 'string', 'max:60'],
            'account_holder' => ['required', 'string', 'max:255'],
            'instructions' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ], [
            'bank_name.required' => 'Nama bank wajib diisi.',
            'account_number.required' => 'Nomor rekening wajib diisi.',
            'account_holder.required' => 'Nama pemilik rekening wajib diisi.',
        ]);
    }
}
