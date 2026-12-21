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
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif,svg'],
            'code' => ['nullable', 'string', 'max:60', 'unique:payment_methods,code'],
            'method_type' => ['required', 'string', 'max:60'],
            'currency' => ['required', 'in:BDT,USDT,BOTH'],
            'account_number' => ['nullable', 'string', 'max:255'],
            'payment_link' => ['nullable', 'string', 'max:500'],
            'account_type' => ['nullable', 'string', 'max:80'],
            'instructions' => ['nullable', 'string', 'max:1000'],
            'withdrawal_commission_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'min_withdrawal_amount' => ['nullable', 'numeric', 'min:0'],
            'max_withdrawal_amount' => ['nullable', 'numeric', 'min:0'],
            'display_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $code = ! empty($validated['code'])
            ? Str::slug($validated['code'], '_')
            : Str::slug($validated['name'], '_');

        if (PaymentMethod::where('code', $code)->exists()) {
            $code .= '_'.strtolower(Str::random(4));
        }

        $imagePath = $request->hasFile('image') ? $this->storeMethodImage($request) : null;

        PaymentMethod::create([
            'name' => $validated['name'],
            'image' => $imagePath,
            'code' => $code,
            'method_type' => $validated['method_type'],
            'currency' => $validated['currency'],
            'account_number' => $validated['account_number'] ?? null,
            'payment_link' => $validated['payment_link'] ?? null,
            'account_type' => $validated['account_type'] ?? null,
            'instructions' => $validated['instructions'] ?? null,
            'supports_deposit' => $request->boolean('supports_deposit', true),
            'supports_withdrawal' => $request->boolean('supports_withdrawal', true),
            'withdrawal_commission_percent' => $validated['withdrawal_commission_percent'],
            'min_withdrawal_amount' => $validated['min_withdrawal_amount'] ?? null,
            'max_withdrawal_amount' => $validated['max_withdrawal_amount'] ?? null,
            'is_active' => true,
            'display_order' => (int) ($validated['display_order'] ?? ((int) PaymentMethod::max('display_order') + 1)),
        ]);

        return back()->with('success', "Payment method '{$validated['name']}' created and synced to Website & App.");
    }

    public function update(Request $request, PaymentMethod $paymentMethod): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif,svg'],
            'method_type' => ['nullable', 'string', 'max:60'],
            'currency' => ['nullable', 'in:BDT,USDT,BOTH'],
            'account_number' => ['nullable', 'string', 'max:255'],
            'payment_link' => ['nullable', 'string', 'max:500'],
            'account_type' => ['nullable', 'string', 'max:80'],
            'instructions' => ['nullable', 'string', 'max:1000'],
            'withdrawal_commission_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'min_withdrawal_amount' => ['nullable', 'numeric', 'min:0'],
            'max_withdrawal_amount' => ['nullable', 'numeric', 'min:0'],
            'display_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $data = [
            'name' => $validated['name'],
            'method_type' => $validated['method_type'] ?? $paymentMethod->method_type,
            'currency' => $validated['currency'] ?? $paymentMethod->currency,
            'account_number' => $validated['account_number'] ?? null,
            'payment_link' => $validated['payment_link'] ?? $paymentMethod->payment_link,
            'account_type' => $validated['account_type'] ?? null,
            'instructions' => $validated['instructions'] ?? null,
            'supports_deposit' => $request->boolean('supports_deposit'),
            'supports_withdrawal' => $request->boolean('supports_withdrawal'),
            'withdrawal_commission_percent' => $validated['withdrawal_commission_percent'],
            'min_withdrawal_amount' => $validated['min_withdrawal_amount'] ?? null,
            'max_withdrawal_amount' => $validated['max_withdrawal_amount'] ?? null,
            'display_order' => (int) ($validated['display_order'] ?? $paymentMethod->display_order),
        ];

        if ($request->hasFile('image')) {
            $data['image'] = $this->storeMethodImage($request);
        }

        $paymentMethod->update($data);

        return back()->with('success', "Payment method '{$paymentMethod->name}' updated.");
    }

    private function storeMethodImage(Request $request): string
    {
        $file = $request->file('image');
        $dir = public_path('uploads/payment_method');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $filename = 'pm_'.now()->format('YmdHis').'_'.Str::random(6).'.'.$file->getClientOriginalExtension();
        $file->move($dir, $filename);

        return 'uploads/payment_method/'.$filename;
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
