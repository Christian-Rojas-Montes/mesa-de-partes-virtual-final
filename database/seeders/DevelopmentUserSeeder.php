<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class DevelopmentUserSeeder extends Seeder
{
    public function run(): void
    {
        if (! config('development-users.enabled')) {
            return;
        }

        $users = $this->validatedUsers();

        DB::transaction(function () use ($users): void {
            foreach ($users as $data) {
                $role = Role::query()->where('name', $data['role'])->firstOrFail();
                $areaId = $data['area'] === null
                    ? null
                    : Area::query()->where('code', $data['area'])->firstOrFail()->id;

                $user = User::query()
                    ->where('document_number', $data['document_number'])
                    ->orWhere('email', $data['email'])
                    ->first() ?? new User;

                $passwordChanged = ! $user->exists || ! Hash::check($data['password'], (string) $user->password);

                $user->fill([
                    'role_id' => $role->id,
                    'area_id' => $areaId,
                    'document_type' => 'FICTICIO',
                    'document_number' => $data['document_number'],
                    'first_name' => $data['first_name'],
                    'last_name' => $data['last_name'],
                    'email' => $data['email'],
                    'phone' => null,
                    'active' => true,
                ]);
                $user->email_verified_at = '2026-01-01 00:00:00';

                if ($passwordChanged) {
                    $user->password = $data['password'];
                    $user->remember_token = Str::random(60);
                }

                $user->save();

                if ($passwordChanged && $user->wasRecentlyCreated === false) {
                    DB::table('sessions')->where('user_id', $user->id)->delete();
                }
            }
        });
    }

    /** @return list<array{email: string, password: string, role: string, area: string|null, document_number: string, first_name: string, last_name: string}> */
    private function validatedUsers(): array
    {
        $defaultPassword = (string) config('development-users.default_password', '');
        $configuredUsers = config('development-users.users', []);

        if (! is_array($configuredUsers) || $configuredUsers === []) {
            throw new RuntimeException('No hay cuentas de desarrollo configuradas.');
        }

        $users = [];
        $emails = [];
        $documentNumbers = [];

        foreach ($configuredUsers as $configuredUser) {
            if (! is_array($configuredUser)) {
                throw new RuntimeException('La configuración de cuentas de desarrollo no es válida.');
            }

            $email = Str::lower(trim((string) ($configuredUser['email'] ?? '')));
            $password = (string) (($configuredUser['password'] ?? null) ?: $defaultPassword);
            $documentNumber = trim((string) ($configuredUser['document_number'] ?? ''));

            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                throw new RuntimeException('Una cuenta de desarrollo tiene un correo inválido.');
            }

            if (strlen($password) < 8) {
                throw new RuntimeException('Cada cuenta de desarrollo necesita una contraseña de al menos 8 caracteres.');
            }

            if ($documentNumber === '') {
                throw new RuntimeException('Cada cuenta de desarrollo necesita un documento ficticio.');
            }

            if (isset($emails[$email]) || isset($documentNumbers[$documentNumber])) {
                throw new RuntimeException('Las cuentas de desarrollo no pueden repetir correo o documento.');
            }

            $emails[$email] = true;
            $documentNumbers[$documentNumber] = true;
            $users[] = [
                ...$configuredUser,
                'email' => $email,
                'password' => $password,
                'document_number' => $documentNumber,
            ];
        }

        return $users;
    }
}
