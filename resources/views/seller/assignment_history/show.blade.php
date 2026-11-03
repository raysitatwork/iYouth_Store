@extends('seller.layouts.app')

@section('panel_content')
    <div class="aiz-titlebar mt-2 mb-4">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h1 class="h3">{{ translate('Assignment History') }}</h1>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">{{ translate('Assigned Products') }}</h5>

            <span class="badge badge-inline badge-primary">
                {{ translate('Seller') }}: {{ $seller->name }}
            </span>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table aiz-table mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>{{ translate('Shop ID') }}</th>
                            <th>{{ translate('Product') }}</th>
                            <th>{{ translate('Quantity') }}</th>
                            <th>{{ translate('Assigned Date') }}</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($history as $key => $item)
                            <tr>
                                <td>{{ $key + 1 }}</td>
                                <td>{{ $item->shop_id }}</td>
                                <td>{{ $item->product_name }}</td>
                                <td>
                                    <span class="badge badge-inline badge-success">
                                        {{ $item->quantity }}
                                    </span>
                                </td>
                                <td>
                                    {{ \Carbon\Carbon::parse($item->created_at)->format('d M Y H:i') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted">
                                    {{ translate('No products have been assigned to you yet.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
