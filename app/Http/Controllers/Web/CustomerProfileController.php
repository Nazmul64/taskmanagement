<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Wallet\Models\WalletDeposit;
use App\Modules\Wallet\Models\WalletWithdrawal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CustomerProfileController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $totalDeposited = (float) WalletDeposit::where('user_id', $user->id)
            ->where('status', 'approved')
            ->sum('amount');

        $totalWithdrawn = (float) WalletWithdrawal::where('user_id', $user->id)
            ->where('status', 'approved')
            ->sum('requested_amount');

        $totalPackagesPurchased = $user->subscriptions()
            ->whereIn('status', ['active', 'expired'])
            ->count();

        return view('customer.profile.index', compact(
            'user',
            'totalDeposited',
            'totalWithdrawn',
            'totalPackagesPurchased'
        ));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', \Illuminate\Validation\Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30', \Illuminate\Validation\Rule::unique('users', 'phone')->ignore($user->id)],
            'avatar' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif'],
            'new_password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ]);

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? $user->phone,
        ];

        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $dir = public_path('uploads/avatars');
            if (! is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            $filename = 'user_'.$user->id.'_'.now()->format('YmdHis').'_'.Str::random(5).'.'.$file->getClientOriginalExtension();
            $file->move($dir, $filename);
            $data['avatar'] = 'uploads/avatars/'.$filename;
        }

        if (! empty($validated['new_password'])) {
            $data['password'] = $validated['new_password'];
        }

        $user->update($data);

        return back()->with('success', 'Profile, email & picture updated! Changes are synced across Website & Mobile App.');
    }

    public function deleteAccount(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->isAdmin()) {
            return back()->with('error', 'Admin accounts cannot be self-deleted.');
        }

        $validated = $request->validate([
            'password' => ['required', 'string'],
        ]);

        if (! \Illuminate\Support\Facades\Hash::check($validated['password'], $user->password)) {
            return back()->with('error', 'Incorrect password. Account deletion cancelled.');
        }

        $user->tokens()->delete();
        $user->update(['is_active' => false]);
        \Illuminate\Support\Facades\Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $user->delete();

        return redirect()->route('login')->with('success', 'Your account has been permanently deleted.');
    }
}
