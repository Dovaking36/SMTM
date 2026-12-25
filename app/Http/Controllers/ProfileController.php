<?php

namespace App\Http\Controllers;

use App\Models\Department;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();

        $departments = $user->company_id === null
            ? new Collection
            : Department::query()
                ->where('company_id', $user->company_id)
                ->active()
                ->orderBy('name')
                ->get(['id', 'name']);

        return view('profile.edit', compact('user', 'departments'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'department_id' => $user->company_id === null
                ? ['nullable', 'prohibited']
                : [
                    'nullable',
                    Rule::exists('departments', 'id')->where(
                        fn ($query) => $query->where('company_id', $user->company_id)->where('is_active', true)
                    ),
                ],
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $user->update([
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'department_id' => $user->company_id === null ? null : ($data['department_id'] ?? null),
        ]);

        if (! empty($data['password'])) {
            $user->update(['password_hash' => $data['password']]);
        }

        return redirect()
            ->route('profile.edit')
            ->with('status', 'Профиль обновлён.');
    }
}
