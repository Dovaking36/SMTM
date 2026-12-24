<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $agent = DB::table('roles')->where('name', 'agent')->first();
        $employee = DB::table('roles')->where('name', 'employee')->first();

        if ($agent !== null) {
            if ($employee === null) {
                DB::table('roles')->where('id', $agent->id)->update(['name' => 'employee']);
            } else {
                DB::table('users')->where('role_id', $agent->id)->update(['role_id' => $employee->id]);
                DB::table('roles')->where('id', $agent->id)->delete();
            }
        }

        $roles = [
            'app_admin' => 'Администратор приложения',
            'admin' => 'Администратор компании',
            'employee' => 'Сотрудник',
            'user' => 'Пользователь',
        ];

        foreach ($roles as $name => $description) {
            $role = DB::table('roles')->where('name', $name)->first();

            if ($role === null) {
                DB::table('roles')->insert([
                    'name' => $name,
                    'description' => $description,
                    'created_at' => $now,
                ]);
            } else {
                DB::table('roles')->where('id', $role->id)->update(['description' => $description]);
            }
        }
    }

    public function down(): void
    {
        $admin = DB::table('roles')->where('name', 'admin')->first();
        $appAdmin = DB::table('roles')->where('name', 'app_admin')->first();

        if ($appAdmin !== null && $admin !== null) {
            DB::table('users')->where('role_id', $appAdmin->id)->update(['role_id' => $admin->id]);
            DB::table('roles')->where('id', $appAdmin->id)->delete();
        }

        $employee = DB::table('roles')->where('name', 'employee')->first();
        $agent = DB::table('roles')->where('name', 'agent')->first();

        if ($employee !== null) {
            if ($agent === null) {
                DB::table('roles')->where('id', $employee->id)->update(['name' => 'agent']);
            } else {
                DB::table('users')->where('role_id', $employee->id)->update(['role_id' => $agent->id]);
                DB::table('roles')->where('id', $employee->id)->delete();
            }
        }
    }
};
