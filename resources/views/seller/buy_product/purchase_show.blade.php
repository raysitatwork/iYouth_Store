@extends('seller.layouts.app')

@section('panel_content')

<div class="aiz-titlebar mb-4">
    <h1 class="h3">Purchase Details</h1>
</div>

<div class="card shadow-sm">


<div class="card-body">

    <div class="row">

        <div class="col-md-6">

            <div class="mb-4">
                <small class="text-muted d-block">
                    Order Code
                </small>

                <h4 class="fw-700 mb-0">
                    #{{ $order->code }}
                </h4>
            </div>

            <div class="mb-4">
                <small class="text-muted d-block">
                    Order Date
                </small>

                <strong>
                    {{ date('d M Y, h:i A', $order->date) }}
                </strong>
            </div>

            <div class="mb-4">
                <small class="text-muted d-block">
                    Payment Method
                </small>

                <strong>
                    {{ ucfirst(str_replace('_',' ',$order->payment_type)) }}
                </strong>
            </div>

        </div>

        <div class="col-md-6">

            <div class="row">

                <div class="col-md-6">

                    <div class="border rounded p-4 text-center">

                        <small class="text-muted d-block mb-2">
                            Payment Status
                        </small>

                        @if($order->payment_status == 'paid')

                            <span class="badge badge-inline badge-success">
                                Paid
                            </span>

                        @else

                            <span class="badge badge-inline badge-danger">
                                Unpaid
                            </span>

                        @endif

                    </div>

                </div>

                <div class="col-md-6">

                    <div class="border rounded p-4 text-center">

                        <small class="text-muted d-block mb-2">
                            Delivery Status
                        </small>

                        @if($order->delivery_status == 'pending')

                            <span class="badge badge-inline badge-secondary">
                                Pending
                            </span>

                        @elseif($order->delivery_status == 'confirmed')

                            <span class="badge badge-inline badge-primary">
                                Confirmed
                            </span>

                        @elseif($order->delivery_status == 'on_the_way')

                            <span class="badge badge-inline badge-warning">
                                On The Way
                            </span>

                        @elseif($order->delivery_status == 'delivered')

                            <span class="badge badge-inline badge-success">
                                Delivered
                            </span>

                        @endif

                    </div>

                </div>

            </div>

        </div>

    </div>

    @if($payment)

    <hr>

    <div class="border rounded p-3 mb-4">

        <div class="d-flex justify-content-between align-items-center">

            <div>

                <h5 class="mb-1">
                    Payment Information
                </h5>

                <small class="text-muted">
                    Submitted payment details
                </small>

            </div>

            <button type="button"
                    class="btn btn-primary btn-sm"
                    data-toggle="modal"
                    data-target="#paymentProofModal">

                <i class="las la-eye"></i>
                View Payment Details

            </button>

        </div>

    </div>

    @endif

    <div class="table-responsive">

        <table class="table table-bordered table-hover">

            <thead class="thead-light">

                <tr>

                    <th width="60">#</th>

                    <th>
                        Product
                    </th>

                    <th width="150">
                        Unit Price
                    </th>

                    <th width="100">
                        Qty
                    </th>

                    <th width="150" class="text-right">
                        Total
                    </th>

                </tr>

            </thead>

            <tbody>

                @foreach($order->orderDetails as $detail)

                <tr>

                    <td>
                        {{ $loop->iteration }}
                    </td>

                    <td>
                        {{ optional($detail->product)->getTranslation('name') }}
                    </td>

                    <td>
                        ₹ {{ number_format(optional($detail->product)->seller_price ?? 0,2) }}
                    </td>

                    <td>
                        {{ $detail->quantity }}
                    </td>

                    <td class="text-right">

                        ₹ {{ number_format($detail->price,2) }}

                    </td>

                </tr>

                @endforeach

            </tbody>

        </table>

    </div>

    <div class="row justify-content-end">

        <div class="col-md-4">

            <div class="border rounded p-3">

                <table class="table table-sm mb-0">

                    <tr>

                        <td>
                            Grand Total
                        </td>

                        <td class="text-right text-success font-weight-bold">

                            ₹ {{ number_format($order->grand_total,2) }}

                        </td>

                    </tr>

                </table>

            </div>

        </div>

    </div>

</div>


</div>

@if($payment)

<div class="modal fade"
     id="paymentProofModal"
     tabindex="-1"
     role="dialog">

```
<div class="modal-dialog modal-lg modal-dialog-centered"
     role="document">

    <div class="modal-content">

        <div class="modal-header">

            <h5 class="modal-title">
                Payment Details
            </h5>

            <button type="button"
                    class="close"
                    data-dismiss="modal">

                <span>&times;</span>

            </button>

        </div>

        <div class="modal-body">

            <div class="p-2">

                <table class="table table-sm table-borderless mb-3">

                    <tr>
                        <th width="40%" class="text-muted">Order ID</th>
                        <td>#{{ $order->id }}</td>
                    </tr>

                    <tr>
                        <th class="text-muted">Amount</th>
                        <td>₹ {{ number_format($order->grand_total,2) }}</td>
                    </tr>

                    <tr>
                        <th class="text-muted">Payment Method</th>
                        <td>{{ ucfirst($payment->payment_method) }}</td>
                    </tr>

                    <tr>
                        <th class="text-muted">UTR Number</th>
                        <td>{{ $payment->utr }}</td>
                    </tr>

                    <tr>
                        <th class="text-muted">Payment Date</th>
                        <td>{{ $payment->payment_date }}</td>
                    </tr>

                    <tr>
                        <th class="text-muted">Submitted At</th>
                        <td>{{ $payment->created_at }}</td>
                    </tr>

                    <tr>
                        <th class="text-muted">Status</th>

                        <td>

                            @if($payment->status == 'pending')
                                <span class="badge badge-inline badge-warning">Pending</span>
                            @elseif($payment->status == 'approved')
                                <span class="badge badge-inline badge-success">Approved</span>
                            @else
                                <span class="badge badge-inline badge-danger">Rejected</span>
                            @endif

                        </td>

                    </tr>

                </table>

                @if($payment->note)

                <div class="mb-3">

                    <label class="text-muted">
                        Note
                    </label>

                    <div class="border rounded p-2 bg-light">

                        {{ $payment->note }}

                    </div>

                </div>

                @endif

                @if($payment->screenshot)

                <div class="mb-3">

                    <label class="text-muted d-block mb-1">
                        Payment Proof
                    </label>

                    <div class="border rounded p-2 text-center bg-light">

                        <img src="{{ asset('public/'.$payment->screenshot) }}"
                             class="img-fluid rounded"
                             style="max-height:350px;cursor:pointer;"
                             onclick="window.open(this.src)">

                    </div>

                </div>

                @endif

            </div>

        </div>

        <div class="modal-footer">

            <button type="button"
                    class="btn btn-secondary"
                    data-dismiss="modal">

                Close

            </button>

        </div>

    </div>

</div>
```

</div>

@endif

@endsection
