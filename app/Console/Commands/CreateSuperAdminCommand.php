<?php

namespace App\Console\Commands;

use App\Actions\Admin\CreateSuperAdmin;
use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class CreateSuperAdminCommand extends Command
{
    use PasswordValidationRules, ProfileValidationRules;

    protected $signature = 'admin:create {--name= : Full name} {--email= : Login email}';

    protected $description = 'Create the super admin account of the platform';

    public function handle(CreateSuperAdmin $createSuperAdmin): int
    {
        $name = $this->option('name') ?: text('الاسم', required: true);
        $email = $this->option('email') ?: text('البريد الإلكتروني', required: true);
        $password = password('كلمة المرور', required: true);

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $password],
            [...$this->profileRules(), 'password' => $this->passwordRules()],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $createSuperAdmin->handle($name, $email, $password);

        $this->components->info("Super admin {$email} created.");

        return self::SUCCESS;
    }
}
