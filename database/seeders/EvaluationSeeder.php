<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Pedido;
use App\Models\Plan;
use App\Models\User;
use App\Services\Orders\OrderWorkflowService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class EvaluationSeeder extends Seeder
{
    private const ORDER_CODE = 'f4000000-0000-4000-8000-000000000001';

    public function run(): void
    {
        if (config('evaluation.enabled') !== true) {
            throw new RuntimeException(
                'EvaluationSeeder requiere EVALUATION_DATA_ENABLED=true.',
            );
        }

        $accounts = $this->validatedAccounts();

        $this->call(PlanSeeder::class);

        DB::transaction(function () use ($accounts): void {
            $this->upsertUser(
                $accounts['admin'],
                'Administración de evaluación',
                UserRole::ADMIN,
                '7000-4101',
            );
            $owner = $this->upsertUser(
                $accounts['entrepreneur'],
                'Emprendimiento de evaluación',
                UserRole::EMPRENDEDOR,
                '7000-4102',
            );
            $customer = $this->upsertUser(
                $accounts['customer'],
                'Cliente de evaluación',
                UserRole::CLIENTE,
                '7000-4103',
            );

            $plan = Plan::query()->where('nombre', 'Estándar')->firstOrFail();
            $business = $owner->emprendimiento()->withTrashed()->firstOrNew();
            $business->fill([
                'nombre' => 'Taller de evaluación EmprendeLink',
                'slug' => 'taller-evaluacion-emprendelink',
                'descripcion' => 'Datos sintéticos para validar los flujos de la entrega final.',
                'telefono_contacto' => '7000-4102',
                'estado' => true,
            ])->save();
            if ($business->trashed()) {
                $business->restore();
            }

            $business->suscripciones()
                ->where('estado', 'activa')
                ->where('plan_id', '!=', $plan->id)
                ->update(['estado' => 'cancelada', 'fecha_fin' => today()]);

            $business->suscripciones()->updateOrCreate(
                ['plan_id' => $plan->id],
                ['fecha_inicio' => today(), 'fecha_fin' => null, 'estado' => 'activa'],
            );

            $category = $business->categorias()->updateOrCreate(
                ['nombre' => 'Evaluación'],
                ['descripcion' => 'Categoría sintética de evaluación.', 'estado' => true],
            );
            $product = $business->productos()->updateOrCreate(
                ['nombre' => 'Producto sintético de evaluación'],
                [
                    'categoria_id' => $category->id,
                    'descripcion' => 'Producto sin información personal ni recursos externos.',
                    'precio' => 18.50,
                    'estado' => true,
                ],
            );

            $order = Pedido::query()->firstOrCreate(
                ['codigo_publico' => self::ORDER_CODE],
                [
                    'emprendimiento_id' => $business->id,
                    'cliente_id' => $customer->id,
                    'token_idempotencia' => 'f4000000-0000-4000-8000-000000000002',
                    'checkout_token' => 'f4000000-0000-4000-8000-000000000003',
                    'nombre_cliente' => $customer->name,
                    'telefono_cliente' => $customer->telefono,
                    'correo_cliente' => $customer->email,
                    'modalidad_entrega' => 'retiro',
                    'estado_actual' => OrderStatus::PENDIENTE,
                    'subtotal' => 18.50,
                    'plan_id_aplicado' => $plan->id,
                    'nombre_plan_aplicado' => $plan->nombre,
                    'porcentaje_comision_aplicado' => $plan->porcentaje_comision,
                ],
            );

            if (! $order->wasRecentlyCreated
                && ($order->emprendimiento_id !== $business->id || $order->cliente_id !== $customer->id)) {
                throw new RuntimeException(
                    'El identificador del pedido sintético ya pertenece a datos ajenos a la evaluación.',
                );
            }

            $order->detallePedidos()->firstOrCreate(
                ['producto_id' => $product->id],
                ['cantidad' => 1, 'precio_unitario' => 18.50, 'subtotal' => 18.50],
            );

            if ($order->estado_actual === OrderStatus::CANCELADO) {
                throw new RuntimeException('El pedido sintético de evaluación fue cancelado y no puede repararse automáticamente.');
            }

            $path = [
                OrderStatus::PENDIENTE,
                OrderStatus::CONFIRMADO,
                OrderStatus::EN_PREPARACION,
                OrderStatus::LISTO,
                OrderStatus::ENTREGADO,
            ];
            $currentIndex = array_search($order->estado_actual, $path, true);

            if ($currentIndex === false) {
                throw new RuntimeException('El pedido sintético tiene un estado que no puede continuar automáticamente.');
            }

            $workflow = app(OrderWorkflowService::class);
            foreach (array_slice($path, $currentIndex + 1) as $status) {
                $order = $workflow->transition($order, $status, $owner);
            }
        });
    }

    /** @return array<string, array{email: string, password: string}> */
    private function validatedAccounts(): array
    {
        $accounts = config('evaluation.accounts');

        if (! is_array($accounts)) {
            throw new RuntimeException('La configuración de cuentas de evaluación no es válida.');
        }

        $emails = [];
        $passwords = [];

        foreach (['admin', 'entrepreneur', 'customer'] as $key) {
            $account = $accounts[$key] ?? null;
            $email = is_array($account) ? ($account['email'] ?? null) : null;
            $password = is_array($account) ? ($account['password'] ?? null) : null;

            if (! is_string($email) || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                throw new RuntimeException("El correo de evaluación [{$key}] no es válido.");
            }

            if (! is_string($password) || strlen($password) < 12 || strtolower($password) === 'password') {
                throw new RuntimeException(
                    "La contraseña de evaluación [{$key}] debe provenir del entorno y tener al menos 12 caracteres.",
                );
            }

            $emails[] = strtolower($email);
            $passwords[] = $password;
        }

        if (count(array_unique($emails)) !== count($emails)) {
            throw new RuntimeException('Cada cuenta de evaluación debe usar un correo diferente.');
        }

        if (count(array_unique($passwords)) !== count($passwords)) {
            throw new RuntimeException('Cada cuenta de evaluación debe usar una contraseña diferente.');
        }

        /** @var array<string, array{email: string, password: string}> $accounts */
        return $accounts;
    }

    /** @param array{email: string, password: string} $account */
    private function upsertUser(
        array $account,
        string $name,
        UserRole $role,
        string $phone,
    ): User {
        $user = User::withTrashed()->where('email', $account['email'])->first();

        if ($user && ($user->name !== $name || ! $user->hasRole($role))) {
            throw new RuntimeException(
                "El correo [{$account['email']}] ya pertenece a una cuenta ajena a la evaluación.",
            );
        }

        $user ??= new User(['email' => $account['email']]);
        $user->fill([
            'name' => $name,
            'password' => $account['password'],
            'rol' => $role,
            'estado' => true,
            'telefono' => $phone,
            'direccion' => 'Dirección sintética de evaluación',
        ])->save();

        if ($user->trashed()) {
            $user->restore();
        }

        return $user;
    }
}
