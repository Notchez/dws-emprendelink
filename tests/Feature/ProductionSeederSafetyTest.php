<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Comision;
use App\Models\EstadoCuenta;
use App\Models\Pedido;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\DemoShowcaseSeeder;
use Database\Seeders\EvaluationSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class ProductionSeederSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_database_seeder_never_creates_known_demo_accounts_in_production(): void
    {
        app()->detectEnvironment(fn (): string => 'production');

        try {
            app(DatabaseSeeder::class)->run();

            $this->assertDatabaseMissing('users', ['email' => 'admin@emprendelink.test']);
            $this->assertDatabaseMissing('users', ['email' => 'emprendedor@emprendelink.test']);
            $this->assertDatabaseMissing('users', ['email' => 'cliente@emprendelink.test']);
            $this->assertDatabaseCount('planes', 4);
        } finally {
            app()->detectEnvironment(fn (): string => 'testing');
        }
    }

    public function test_local_demo_seeders_reject_direct_production_execution(): void
    {
        app()->detectEnvironment(fn (): string => 'production');

        try {
            foreach ([UserSeeder::class, DemoDataSeeder::class, DemoShowcaseSeeder::class] as $seeder) {
                try {
                    app($seeder)->run();
                    $this->fail($seeder.' no rechazó el entorno de producción.');
                } catch (RuntimeException $exception) {
                    $this->assertStringContainsString('local o testing', $exception->getMessage());
                }
            }
        } finally {
            app()->detectEnvironment(fn (): string => 'testing');
        }
    }

    public function test_evaluation_seeder_requires_explicit_enablement(): void
    {
        config()->set('evaluation.enabled', false);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('EVALUATION_DATA_ENABLED=true');

        $this->seed(EvaluationSeeder::class);
    }

    public function test_evaluation_seeder_uses_external_secrets_and_is_idempotent(): void
    {
        $accounts = [
            'admin' => ['email' => 'qa.admin@example.test', 'password' => 'Admin-Secret-4101!'],
            'entrepreneur' => ['email' => 'qa.owner@example.test', 'password' => 'Owner-Secret-4102!'],
            'customer' => ['email' => 'qa.customer@example.test', 'password' => 'Customer-Secret-4103!'],
        ];

        config()->set('evaluation.enabled', true);
        config()->set('evaluation.accounts', $accounts);

        $this->seed(EvaluationSeeder::class);
        $this->seed(EvaluationSeeder::class);

        foreach ($accounts as $account) {
            $user = User::query()->where('email', $account['email'])->sole();
            $this->assertTrue(Hash::check($account['password'], $user->password));
        }

        $order = Pedido::query()->where('codigo_publico', 'f4000000-0000-4000-8000-000000000001')->sole();

        $this->assertSame(OrderStatus::ENTREGADO, $order->estado_actual);
        $this->assertCount(4, $order->historialEstados);
        $this->assertSame(1, Comision::query()->where('pedido_id', $order->id)->count());
        $this->assertSame(1, EstadoCuenta::query()->where('emprendimiento_id', $order->emprendimiento_id)->count());
        $this->assertSame(3, User::query()->whereIn('email', array_column($accounts, 'email'))->count());
    }

    public function test_evaluation_seeder_refuses_to_take_over_an_existing_account(): void
    {
        User::factory()->create([
            'name' => 'Cuenta real existente',
            'email' => 'qa.admin@example.test',
        ]);

        config()->set('evaluation.enabled', true);
        config()->set('evaluation.accounts', [
            'admin' => ['email' => 'qa.admin@example.test', 'password' => 'Admin-Secret-4101!'],
            'entrepreneur' => ['email' => 'qa.owner@example.test', 'password' => 'Owner-Secret-4102!'],
            'customer' => ['email' => 'qa.customer@example.test', 'password' => 'Customer-Secret-4103!'],
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('cuenta ajena a la evaluación');

        $this->seed(EvaluationSeeder::class);
    }
}
