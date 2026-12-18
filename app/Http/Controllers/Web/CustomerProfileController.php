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
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'avatar' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif'],
        ]);

        $user = $request->user();
        $data = ['name' => $validated['name']];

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

        $user->update($data);

        return back()->with('success', 'Profile & picture updated! Your new photo will appear across the website, referral tree, and mobile app.');
    }
}
