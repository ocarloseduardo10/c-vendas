<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;

/**
 * Criação inicial (segura) do administrador do painel.
 *
 * Forma recomendada de criar o primeiro acesso ao painel Filament:
 *
 *   php artisan admin:create
 *
 * A senha é digitada no prompt (entrada oculta + confirmação) e guardada
 * APENAS como hash — nenhum credencial fica em seeders, código, .env
 * versionado ou documentação. Aceita também opções não interativas
 * (--name/--email/--password) para automação controlada; nesse caso a senha
 * trafega pela linha de comando do processo responsável — prefira o prompt.
 */
class CreateAdminUser extends Command
{
    protected $signature = 'admin:create
        {--name= : Nome do administrador (interativo se omitido)}
        {--email= : E-mail do administrador (interativo se omitido)}
        {--password= : Senha inicial (use apenas em automação; prefira o prompt)}';

    protected $description = 'Cria o usuário administrador do painel (senha via prompt oculto, armazenada apenas como hash).';

    public function handle(): int
    {
        $name = (string) ($this->option('name') ?: $this->ask('Nome do administrador'));
        $email = (string) ($this->option('email') ?: $this->ask('E-mail do administrador'));

        $existing = User::where('email', strtolower(trim($email)))->first();

        if ($existing !== null && $existing->hasRole('admin')) {
            $this->info('Este e-mail já é administrador. Nada a fazer.');

            return self::SUCCESS;
        }

        if ($existing !== null) {
            $promote = $this->confirm("O usuário '{$existing->email}' já existe. Promover a administrador (sem alterar a senha atual)?", true);
            if (! $promote) {
                $this->info('Operação cancelada.');

                return self::SUCCESS;
            }

            $existing->forceFill(['is_active' => true])->save();
            $existing->assignRole('admin');
            $this->info("Usuário '{$existing->email}' promovido a administrador com sucesso.");

            return self::SUCCESS;
        }

        $password = (string) ($this->option('password') ?: $this->secret('Senha do administrador (mínimo 8 caracteres)'));
        $confirm = (string) ($this->option('password') ?: $this->secret('Confirme a senha'));

        $validator = Validator::make(
            [
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'password_confirmation' => $confirm,
            ],
            [
                'name' => ['required', 'string', 'min:2', 'max:255'],
                'email' => ['required', 'email', 'max:255'],
                'password' => ['required', 'string', 'min:8', 'confirmed'],
            ],
            [
                'password.min' => 'A senha deve ter no mínimo 8 caracteres.',
                'password.confirmed' => 'A confirmação da senha não confere.',
                'email.email' => 'Informe um e-mail válido.',
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $role = Role::findOrCreate('admin', 'web');

        $admin = User::create([
            'name' => trim($name),
            'email' => strtolower(trim($email)),
            'password' => Hash::make($password),
            'is_active' => true,
        ]);
        $admin->assignRole($role);

        $this->info('Administrador criado com sucesso.');
        $this->table(
            ['Campo', 'Valor'],
            [
                ['Nome', $admin->name],
                ['E-mail', $admin->email],
                ['Papel', 'admin'],
                ['Senha', '(não exibida — guardada apenas como hash)'],
            ],
        );
        $this->info('Acesse o painel em /admin com este e-mail e a senha digitada.');

        return self::SUCCESS;
    }
}
