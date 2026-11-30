@extends('layouts.adminlte')

@section('title', 'Ventas')

@section('content_header')
    <h1 class="fw-bold">Ventas entregadas</h1>
@endsection

@section('content')
    @include('components.flash')

    <form class="card card-body mb-3" method="GET">
        <div class="row g-2">
            <div class="col-md-4">
                <label class="form-label" for="desde">Desde</label>
                <input class="form-control" id="desde" name="desde" type="date" value="{{ request('desde') }}">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="hasta">Hasta</label>
                <input class="form-control" id="hasta" name="hasta" type="date" value="{{ request('hasta') }}">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button class="btn btn-primary w-100">Filtrar</button>
            </div>
        </div>
    </form>

    <div class="card">
        <div class="card-header bg-white d-flex justify-content-between">
            <strong>Total</strong>
            <strong class="price">${{ number_format($total, 2) }}</strong>
        </div>
        <div class="table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>Pedido</th>
                        <th>Cliente</th>
                        <th>Fecha</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pedidos as $pedido)
                        <tr>
                            <td>Pedido #{{ $pedido->id }}</td>
                            <td>{{ $pedido->nombre_cliente }}</td>
                            <td>{{ $pedido->created_at->format('d/m/Y') }}</td>
                            <td>${{ number_format($pedido->subtotal, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty-state">No hay ventas para el período.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $pedidos->links() }}</div>
@endsection
