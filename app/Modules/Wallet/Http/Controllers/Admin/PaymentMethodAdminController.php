<?php

namespace App\Modules\Wallet\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Wallet\Models\PaymentMethod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PaymentMethodAdminController extends Controller
{
    public function index(): View
    {
        $methods = PaymentMethod::orderBy('display_order')->orderBy('id')->get();

        return view('admin.payment_methods.index', compact('methods'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:60', 'unique:payment_methods,code'],
            'account_number' => ['nullable', 'string', 'max:120'],
            'account_type' => ['nullable', 'string', 'max:80'],
            'instructions' => ['nullable', 'string', 'max:1000'],
            'withdrawal_commission_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'display_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $code = ! empty($validated['code'])
            ? Str::slug($validated['code'], '_')
            : Str::slug($validated['name'], '_');

        if (PaymentMethod::where('code', $code)->exists()) {
            $code .= '_'.strtolower(Str::random(4));
        }

        PaymentMethod::create([
            'name' => $validated['name'],
            'code' => $code,
            'account_number' => $validated['account_number'] ?? null,
            'account_type' => $validated['account_type'] ?? null,
            'instructions' => $validated['instructions'] ?? null,
            'supports_deposit' => $request->boolean('supports_deposit', true),
            'supports_withdrawal' => $request->boolean('supports_withdrawal', true),
            'withdrawal_commission_percent' => $validated['withdrawal_commission_percent'],
            'is_active' => true,
            'display_order' => (int) ($validated['display_order'] ?? ((int) PaymentMethod::max('display_order') + 1)),
        ]);

        return back()->with('success', "Payment method '{$validated['name']}' created and synced to Website & App.");
    }

    public function update(Request $request, PaymentMethod $paymentMethod): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'account_number' => ['nullable', 'string', 'max:120'],
            'account_type' => ['nullable', 'string', 'max:80'],
            'instructions' => ['nullable', 'string', 'max:1000'],
            'withdrawal_commission_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'display_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $paymentMethod->update([
            'name' => $validated['name'],
            'account_number' => $validated['account_number'] ?? null,
            'account_type' => $validated['account_type'] ?? null,
            'instructions' => $validated['instructions'] ?? null,
            'supports_deposit' => $request->boolean('supports_deposit'),
            'supports_withdrawal' => $request->boolean('supports_withdrawal'),
            'withdrawal_commission_percent' => $validated['withdrawal_commission_percent'],
            'display_order' => (int) ($validated['display_order'] ?? $paymentMethod->display_order),
        ]);

        return back()->with('success', "Payment method '{$paymentMethod->name}' updated.");
    }

    public function toggle(PaymentMethod $paymentMethod): RedirectResponse
    {
        $paymentMethod->update(['is_active' => ! $paymentMethod->is_active]);

        return back()->with('success', "Payment method '{$paymentMethod->name}' status updated.");
    }

    public function destroy(PaymentMethod $paymentMethod): RedirectResponse
    {
        $name = $paymentMethod->name;
        $paymentMethod->delete();

        return back()->with('success', "Payment method '{$name}' deleted.");
    }
}
