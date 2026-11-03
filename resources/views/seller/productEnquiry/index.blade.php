@extends('seller.layouts.app')

@section('panel_content')

<div class="aiz-titlebar mt-2 mb-4">
    <div class="row align-items-center">
        <div class="col-md-6">
            <h1 class="h3">{{ translate('Products Enquiry') }}</h1>
        </div>
    </div>
</div>

<div class="card">

    <div class="card-header row gutters-5">
        <div class="col">
            <h5 class="mb-md-0 h6">
                {{ translate('All Products Enquiry') }}
            </h5>
        </div>
    </div>

    <div class="card-body table-responsive">

        <table class="table aiz-table mb-0">

            <thead>
                <tr>
                    <th>#</th>
                    <th>{{ translate('Product') }}</th>
                    <th>{{ translate('Image') }}</th>
                    <th>{{ translate('Price') }}</th>
                    <th>{{ translate('Stock') }}</th>
                    <th>{{ translate('Remark/Description') }}</th>
                    <th>{{ translate('Date') }}</th>
                    <th>{{ translate('Action') }}</th>
                </tr>
            </thead>

            <tbody>

                @forelse($enquiry as $key => $record)

                <tr>

                    {{-- ID --}}
                    <td>
                        {{ $key + 1 }}
                    </td>

                    {{-- Product --}}
                    <td>
                        {{ $record->product ?? '-' }}
                    </td>

                    {{-- Image --}}
                    <!-- <td>
                                @if($record->image)

                                    <img
                                        src="{{ uploaded_asset($record->image) }}"
                                        class="size-50px img-fit"
                                        onerror="this.onerror=null;this.src='{{ static_asset('assets/img/placeholder.jpg') }}';">

                                @else

                                    -

                                @endif
                            </td> -->
                    {{-- Image --}}
                    <td>
                        @if($record->image)
                        <img
                            src="{{ uploaded_asset($record->image) }}"
                            class="size-50px img-fit enquiry-preview-image"
                            alt="Product Image"
                            style="cursor: pointer;"
                            data-image="{{ uploaded_asset($record->image) }}"
                            onerror="this.onerror=null;this.src='{{ static_asset('assets/img/placeholder.jpg') }}';">
                        @else
                        -
                        @endif
                    </td>

                    {{-- Price --}}
                    <td>
                        {{ $record->price }}
                    </td>

                    {{-- Stock --}}
                    <td>
                        {{ $record->stock ?? 0 }}
                    </td>

                    {{-- Remark --}}
                    <td>
                        <span class="text-truncate-2">
                            {{ $record->remark ?? '-' }}
                        </span>
                    </td>

                    {{-- Date --}}
                    <td>
                        {{ $record->created_at
                                    ? $record->created_at->format('d-m-Y h:i A')
                                    : '-' }}
                    </td>

                    {{-- Action --}}
                    <td>

                        <form
                            action="{{ route('seller.product.enquiry.destroy', $record->id) }}"
                            method="POST"
                            style="display:inline-block;"
                            onsubmit="return confirm('Are you sure you want to delete this enquiry?')">

                            @csrf
                            @method('DELETE')

                            <button type="submit" class="btn btn-sm btn-danger">
                                <i class="las la-trash"></i>
                                {{ translate('Delete') }}
                            </button>

                        </form>

                    </td>

                </tr>

                @empty

                <tr>
                    <td colspan="8" class="text-center">
                        {{ translate('No product enquiry found.') }}
                    </td>
                </tr>

                @endforelse

            </tbody>

        </table>

        <div class="aiz-pagination">
            {{-- Pagination if required --}}
        </div>

    </div>

</div>


{{-- Product Image Modal --}}
<div id="enquiryImageModal"
    style="display:none; position:fixed; z-index:99999; inset:0; background:rgba(0,0,0,0.8); align-items:center; justify-content:center; padding:20px;">

    <div style="position:relative; background:#fff; padding:15px; border-radius:8px; max-width:900px; width:100%; max-height:90vh;">

        <button type="button"
            id="closeEnquiryImageModal"
            aria-label="Close"
            style="position:absolute; top:5px; right:10px; border:0; background:#fff; font-size:30px; cursor:pointer; z-index:2;">
            &times;
        </button>

        <img id="enquiryModalImage"
            src=""
            alt="Product Image Preview"
            style="display:block; max-width:100%; max-height:80vh; width:auto; height:auto; margin:auto; object-fit:contain;">
    </div>
</div>



<script>
    (function() {
        // Open image modal
        document.addEventListener('click', function(event) {
            var image = event.target.closest('.enquiry-preview-image');

            if (image) {
                event.preventDefault();

                var imageUrl = image.getAttribute('data-image');

                if (!imageUrl) {
                    imageUrl = image.src;
                }

                document.getElementById('enquiryModalImage').src = imageUrl;

                var modal = document.getElementById('enquiryImageModal');
                modal.style.display = 'flex';

                return;
            }

            // Close when close button is clicked
            if (event.target.closest('#closeEnquiryImageModal')) {
                closeEnquiryImageModal();
            }

            // Close when clicking the dark background
            if (event.target.id === 'enquiryImageModal') {
                closeEnquiryImageModal();
            }
        });

        // Close with Escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeEnquiryImageModal();
            }
        });

        function closeEnquiryImageModal() {
            var modal = document.getElementById('enquiryImageModal');

            if (modal) {
                modal.style.display = 'none';
                document.getElementById('enquiryModalImage').src = '';
            }
        }
    })();
</script>



@endsection