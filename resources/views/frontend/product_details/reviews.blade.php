<div class="py-3 reviews-area">
    <ul class="list-group list-group-flush">
        @foreach ($reviews as $key => $review)
            @php
                $customerName = null;
                $customerAvatar = null;
                if ($review->type == 'real') {
                    $customerName = $review->user != null ? $review->user->name : translate('Use is Not Available');
                    $customerAvatar =
                        $review->user != null && !empty($review->user->avatar_original)
                            ? asset('public/' . ltrim($review->user->avatar_original, '/'))
                            : static_asset('assets/img/placeholder.jpg');
                } else {
                    $customerName = $review->custom_reviewer_name;
                    $customerAvatar = uploaded_asset($review->custom_reviewer_image);
                }
                // if ($review->type == 'real') {
                //     $customerName = $review->user != null ? $review->user->name : translate('User is Not Available');

                //     $avatarPath = $review->user->avatar_original ?? null;

                //     $customerAvatar = !empty($avatarPath)
                //         ? asset($avatarPath)
                //         : static_asset('assets/img/placeholder.jpg');
                // } else {
                //     $customerName = $review->custom_reviewer_name;

                //     $customerAvatar = !empty($review->custom_reviewer_image)
                //         ? uploaded_asset($review->custom_reviewer_image)
                //         : static_asset('assets/img/placeholder.jpg');
                // }
            @endphp
            <li class="media list-group-item d-flex px-3 px-md-4 border-0">
                <!-- Review User Image -->

                <span class="avatar avatar-md mr-3">
                    <img src="{{ $customerAvatar }}" alt="{{ $customerName }}"
                        onerror="this.onerror=null;this.src='{{ static_asset('assets/img/placeholder.jpg') }}';">
                </span>

                <div class="media-body text-left">
                    <!-- Review User Name -->
                    <h3 class="fs-15 fw-600 mb-0">{{ $customerName }}
                    </h3>
                    <!-- Review Date -->
                    <div class="opacity-60 mb-1">
                        {{ date('d-m-Y', strtotime($review->created_at)) }}
                    </div>
                    <!-- Review ratting -->
                    <span class="rating rating-mr-2">
                        @for ($i = 0; $i < $review->rating; $i++)
                            <i class="las la-star active"></i>
                        @endfor
                        @for ($i = 0; $i < 5 - $review->rating; $i++)
                            <i class="las la-star"></i>
                        @endfor
                    </span>
                    <!-- Review Comment -->
                    <p class="comment-text mt-2 fs-14">
                        {{ $review->comment }}
                    </p>
                    <!-- Review Images -->
                    {{-- <div class="spotlight-group d-flex flex-wrap">
                        @if ($review->photos != null)
                            @foreach (explode(',', $review->photos) as $photo)
                                <a class=" mr-2 mr-md-3 mb-2 mb-md-3 size-60px size-md-90px border overflow-hidden has-transition hov-scale-img hov-border-primary"
                                    href="javascript:void(0);"
                                    onclick="showReviewImageModal('{{ uploaded_asset($photo) }}', '{{ json_encode(array_map('uploaded_asset', explode(',', $review->photos))) }}')">
                                    <img class="img-fit h-100 lazyload has-transition"
                                        src="{{ static_asset('assets/img/placeholder.jpg') }}"
                                        data-src="{{ uploaded_asset($photo) }}"
                                        onerror="this.onerror=null;this.src='{{ static_asset('assets/img/placeholder.jpg') }}';">
                                </a>
                            @endforeach
                        @endif
                    </div> --}}

                    <!-- Review Images -->
                    <div class="spotlight-group d-flex flex-wrap">
                        @if ($review->photos != null)
                            @php
                                $reviewPhotos = array_filter(array_map('trim', explode(',', $review->photos)));

                                $reviewPhotoUrls = array_map(function ($photo) {
                                    return asset('public/storage/' . ltrim($photo, '/'));
                                }, $reviewPhotos);
                            @endphp

                            @foreach ($reviewPhotos as $index => $photo)
                                @php
                                    $photoUrl = asset('public/storage/' . ltrim($photo, '/'));
                                @endphp

                                <a class="mr-2 mr-md-3 mb-2 mb-md-3 size-60px size-md-90px border overflow-hidden has-transition hov-scale-img hov-border-primary"
                                    href="{{ $photoUrl }}"
                                    onclick="showReviewImageModal(
                    {{ json_encode($photoUrl) }}
{{ json_encode(array_values($reviewPhotoUrls)) }}
                ); return false;">

                                    <img src="{{ $photoUrl }}" class="img-fit h-100 has-transition"
                                        style="width: 100%; height: 100%; object-fit: cover;" alt="Review Image"
                                        onerror="this.onerror=null; this.src='{{ static_asset('assets/img/placeholder.jpg') }}';">
                                </a>
                            @endforeach
                        @endif
                    </div>
                    <!-- Variation -->
                    @php
                        $OrderDetail = get_order_details_by_review($review);
                    @endphp
                    @if ($OrderDetail && $OrderDetail->variation)
                        <small class="text-secondary fs-12">{{ translate('Variation :') }}
                            {{ $OrderDetail->variation }}</small>
                    @endif
                </div>
            </li>
        @endforeach
    </ul>

    @if (count($reviews) <= 0)
        <div class="text-center fs-18 opacity-70">
            {{ translate('There have been no reviews for this product yet.') }}
        </div>
    @endif

    <!-- Pagination -->
    <div class="aiz-pagination product-reviews-pagination py-2 px-4 d-flex justify-content-end">
        {{ $reviews->links() }}
    </div>
</div>

<div class="modal fade" id="reviewImageModal" tabindex="-1" role="dialog" aria-labelledby="reviewImageModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered" role="document">
        <div class="modal-content ">
            <div class="modal-body">
                <div style="position: relative;">
                    <img id="modalReviewImage" src="" class="img-fluid"
                        style="max-height: 40vh; width:100%; object-fit: contain;" alt="Review Image">

                    <button class="shadow-lg btn btn-circle btn-icon" id="prevImageBtn"
                        style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%);">
                        <i class="las la-arrow-left"></i>
                    </button>
                    <button class="shadow-lg btn btn-circle btn-icon" id="nextImageBtn"
                        style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%);">
                        <i class="las la-arrow-right"></i>
                    </button>
                    <button type="button" class="shadow-lg btn btn-circle btn-icon" data-dismiss="modal"
                        style="position: absolute; top:-15px; right: -15px;">x</button>
                </div>
            </div>
        </div>
    </div>
</div>
