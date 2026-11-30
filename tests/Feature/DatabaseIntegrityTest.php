<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Comision;
use App\Models\Emprendimiento;
use App\Models\Pedido;
use App\Models\Plan;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class DatabaseIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_emprendimiento_requires_valid_user()
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessageMatches('/foreign key constraint fails/');

        Emprendimiento::factory()->create(['usuario_id' => 999]);
    }

    public function test_user_can_only_have_one_emprendimiento()
    {
        $user = User::factory()->create();

        Emprendimiento::factory()->create(['usuario_id' => $user->id]);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessageMatches('/Duplicate entry/');

        Emprendimiento::factory()->create(['usuario_id' => $user->id]);
    }

    public function test_order_can_only_have_one_commission()
    {
        $plan = Plan::factory()->create();
        $user = User::factory()->create();
        $emprendimiento = Emprendimiento::factory()->create(['usuario_id' => $user->id]);

        $pedido = Pedido::create([
            'emprendimiento_id' => $emprendimiento->id,
            'codigo_publico' => (string) Str::uuid(),
            'token_idempotencia' => (string) Str::uuid(),
            'nombre_cliente' => 'Juan',
            'telefono_cliente' => '1234',
            'modalidad_entrega' => 'retiro',
            'estado_actual' => 'Entregado',
            'subtotal' => 100,
            'plan_id_aplicado' => $plan->id,
            'nombre_plan_aplicado' => $plan->nombre,
            'porcentaje_comision_aplicado' => $plan->porcentaje_comision,
        ]);

        Comision::create([
            'pedido_id' => $pedido->id,
            'emprendimiento_id' => $emprendimiento->id,
            'monto_base' => 100,
            'porcentaje_aplicado' => 10,
            'total_comision' => 10,
        ]);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessageMatches('/Duplicate entry/');

        Comision::create([
            'pedido_id' => $pedido->id,
            'emprendimiento_id' => $emprendimiento->id,
            'monto_base' => 100,
            'porcentaje_aplicado' => 10,
            'total_comision' => 10,
        ]);
    }

    public function test_category_soft_delete_sets_products_category_id_to_null_on_delete()
    {
        $user = User::factory()->create();
        $emprendimiento = Emprendimiento::factory()->create(['usuario_id' => $user->id]);
        $categoria = Categoria::factory()->create(['emprendimiento_id' => $emprendimiento->id]);

        $producto = Producto::factory()->create([
            'emprendimiento_id' => $emprendimiento->id,
            'categoria_id' => $categoria->id,
        ]);

        $categoria->forceDelete();

        $producto->refresh();
        $this->assertNull($producto->categoria_id);
    }

    public function test_reporting_indexes_exist_for_orders_and_commissions(): void
    {
        $orderIndexes = collect(DB::select('SHOW INDEX FROM pedidos'))
            ->pluck('Key_name')
            ->unique();
        $commissionIndexes = collect(DB::select('SHOW INDEX FROM comisiones'))
            ->pluck('Key_name')
            ->unique();

        $this->assertTrue($orderIndexes->contains('pedidos_negocio_fecha_idx'));
        $this->assertTrue($orderIndexes->contains('pedidos_estado_fecha_idx'));
        $this->assertTrue($commissionIndexes->contains('comisiones_negocio_fecha_idx'));
    }
}
