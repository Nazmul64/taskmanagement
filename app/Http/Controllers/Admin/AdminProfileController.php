<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminProfileController extends Controller
{
    public function index(Request $request): View
    {
        $admin = $request->user();

        return view('admin.profile.index', compact('admin'));
    }

    public function update(Request $request): RedirectResponse
    {
        $admin = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($admin->id)],
            'phone' => ['nullable', 'string', 'max:30', Rule::unique('users', 'phone')->ignore($admin->id)],
            'avatar' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif'],
            'current_password' => ['nullable', 'string'],
            'new_password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ]);

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? $admin->phone,
        ];

        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $dir = public_path('uploads/avatars');
            if (! is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            $filename = 'admin_'.$admin->id.'_'.now()->format('YmdHis').'_'.Str::random(5).'.'.$file->getClientOriginalExtension();
            $file->move($dir, $filename);
            $data['avatar'] = 'uploads/avatars/'.$filename;
        }

        if (! empty($validated['new_password'])) {
            if (empty($validated['current_password']) || ! Hash::check($validated['current_password'], $admin->password)) {
                return back()->with('error', 'Current password is incorrect.');
            }
            $data['password'] = $validated['new_password'];
        }

        $admin->update($data);

        return back()->with('success', 'Admin profile updated successfully!');
    }
}
