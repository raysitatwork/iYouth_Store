
@extends('backend.layouts.app')

@section('content')

    <div class="aiz-titlebar text-left mt-2 mb-3">
        <div class="row align-items-center">
            <div class="col-auto">
                <h1 class="h3">
                    {{ translate('Seller Product Enquiry') }}
                </h1>
            </div>
        </div>
    </div>

    <div class="card">

        {{-- HEADER --}}
        <div class="card-header row gutters-5">

            <div class="col">
                <h5 class="mb-md-0 h6">
                    {{ translate('Product Enquiry List') }}
                </h5>
            </div>

        </div>


        {{-- TABLE --}}
        <div class="card-body table-responsive">

            <table class="table aiz-table mb-0">

                <thead>
                    <tr>
                        <th>#</th>
                        <th>{{ translate('Seller') }}</th>
                        <th>{{ translate('Product') }}</th>
                        <th>{{ translate('Image') }}</th>
                        <th>{{ translate('Price') }}</th>
                        <th>{{ translate('Stock') }}</th>
                        <th>{{ translate('Remark/Description') }}</th>
                        <th>{{ translate('Date') }}</th>
                   
                    </tr>
                </thead>

                <tbody>

                    @forelse($enquiry as $key => $record)

                        <tr>
                            {{-- SERIAL NUMBER --}}
                            <td>
                                {{ $key + 1 }}
                            </td>
                            
                               {{-- seller name --}}
                            <td>
                                {{ $record->user->name }}
                            </td>


                            {{-- PRODUCT --}}
                            <td>
                                {{ $record->product ?? '-' }}
                            </td>


                            {{-- IMAGE --}}
                            <td>

                                @if($record->image)

                                    <img
                                        src="{{ uploaded_asset($record->image) }}"
                                        class="size-50px img-fit"
                                        onerror="this.onerror=null;this.src='{{ static_asset('assets/img/placeholder.jpg') }}';">

                                @else

                                    -

                                @endif

                            </td>


                            {{-- PRICE --}}
                            <td>
                                {{ $record->price }}
                            </td>


                            {{-- STOCK --}}
                            <td>
                                {{ $record->stock ?? 0 }}
                            </td>


                            {{-- REMARK --}}
                            <td>
                                <span class="text-truncate-2">
                                    {{ $record->remark ?? '-' }}
                                </span>
                            </td>


                            {{-- DATE --}}
                            <td>
                                {{ $record->created_at
                                    ? $record->created_at->format('d-m-Y h:i A')
                                    : '-' }}
                            </td>


                         

                        </tr>

                    @empty

                        <tr>
                            <td colspan="8" class="text-center py-4">

                                <div class="text-muted">
                                    {{ translate('No product enquiry found.') }}
                                </div>

                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>


            {{-- PAGINATION --}}
            @if(method_exists($enquiry, 'links'))

                <div class="aiz-pagination mt-4">
                    {{ $enquiry->appends(request()->query())->links() }}
                </div>

            @endif

        </div>

    </div>

@endsection
