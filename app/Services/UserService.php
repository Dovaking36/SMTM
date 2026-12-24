<?php

namespace App\Services;

use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use App\Services\Concerns\InteractsWithCompanyContext;
use Illuminate\Support\Arr;
use InvalidArgumentException;

class UserService
{
    use InteractsWithCompanyContext;

    /**
     * @param  array{name: string, email: string, password: string, role_id?: int|null, department_id?: int|null, phone?: string|null, is_active?: bool}  $data
     */
    public function create(array $data): User
    {
        $roleId = $data['role_id'] ?? Role::query()->where('name', 'user')->value('id');

        if ($roleId === null) {
            throw new InvalidArgumentException('A valid role_id is required.');
        }

        if (($data['department_id'] ?? null) !== null) {
            Department::query()->findOrFail($data['department_id']);
        }

        $user = User::query()->create([
            'company_id' => $this->companyId(),
            'role_id' => $roleId,
            'department_id' => $data['department_id'] ?? null,
            'name' => $data['name'],
            'email' => $data['email'],
            'password_hash' => $data['password'],
            'phone' => $data['phone'] ?? null,
            'is_active' => $data['is_active'] ?? true,
        ]);

        $user->companies()->attach($user->company_id);

        return $user;
    }

    /**
     * @param  array{name?: string, email?: string, password?: string, role_id?: int, department_id?: int|null, phone?: string|null, is_active?: bool}  $data
     */
    public function update(User $user, array $data): User
    {
        $this->ensureSameCompany($user);

        if (($data['department_id'] ?? null) !== null) {
            Department::query()->findOrFail($data['department_id']);
        }

        $attributes = Arr::only($data, ['name', 'email', 'role_id', 'department_id', 'phone', 'is_active']);

        if (array_key_exists('password', $data)) {
            $attributes['password_hash'] = $data['password'];
        }

        $user->update($attributes);

        return $user->refresh();
    }

    public function activate(User $user): User
    {
        $this->ensureSameCompany($user);

        $user->update(['is_active' => true]);

        return $user->refresh();
    }

    public function deactivate(User $user): User
    {
        $this->ensureSameCompany($user);

        $user->update(['is_active' => false]);

        return $user->refresh();
    }

    public function recordLogin(User $user): User
    {
        $user->update(['last_login_at' => now()]);

        return $user->refresh();
    }
}
