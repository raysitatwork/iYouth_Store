@extends('frontend.layouts.app')


@section('content')


<style>
    /* Full-screen loading overlay */
    #orderLoadingOverlay {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.55);
        backdrop-filter: blur(5px);
        -webkit-backdrop-filter: blur(5px);
        z-index: 99999;
        display: none;
        align-items: center;
        justify-content: center;
        opacity: 0;
        transition: opacity 0.3s ease;
    }

    #orderLoadingOverlay.active {
        display: flex;
        opacity: 1;
    }

    .order-loading-card {
        width: min(90%, 340px);
        padding: 32px 24px;
        text-align: center;
        background: #fff;
        border-radius: 20px;
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
        animation: orderCardIn 0.45s cubic-bezier(.2, .8, .2, 1);
    }

    .order-loader {
        position: relative;
        width: 76px;
        height: 76px;
        margin: 0 auto 22px;
    }

    .order-loader-ring {
        position: absolute;
        inset: 0;
        border: 4px solid #e5e7eb;
        border-top-color: #2563eb;
        border-right-color: #60a5fa;
        border-radius: 50%;
        animation: orderRotate 1s linear infinite;
    }

    .order-loader-inner {
        position: absolute;
        inset: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        background: #eff6ff;
        color: #2563eb;
        font-size: 27px;
        animation: orderPulse 1.4s ease-in-out infinite;
    }

    .order-loading-title {
        margin: 0 0 8px;
        font-size: 20px;
        font-weight: 700;
        color: #111827;
    }

    .order-loading-text {
        margin: 0;
        font-size: 14px;
        color: #6b7280;
        line-height: 1.6;
    }

    .order-loading-dots span {
        display: inline-block;
        width: 6px;
        height: 6px;
        margin: 12px 3px 0;
        background: #2563eb;
        border-radius: 50%;
        animation: orderDots 1s infinite ease-in-out;
    }

    .order-loading-dots span:nth-child(2) {
        animation-delay: 0.15s;
    }

    .order-loading-dots span:nth-child(3) {
        animation-delay: 0.3s;
    }

    @keyframes orderRotate {
        to { transform: rotate(360deg); }
    }

    @keyframes orderPulse {
        0%, 100% { transform: scale(0.92); }
        50% { transform: scale(1.08); }
    }

    @keyframes orderDots {
        0%, 60%, 100% {
            transform: translateY(0);
            opacity: 0.4;
        }
        30% {
            transform: translateY(-6px);
            opacity: 1;
        }
    }

    @keyframes orderCardIn {
        from {
            opacity: 0;
            transform: translateY(15px) scale(0.94);
        }
        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }

    /* Animated checkout button */
    #submitOrderBtn {
        transition: all 0.25s ease;
    }

    #submitOrderBtn .order-btn-spinner {
        display: inline-block;
        width: 16px;
        height: 16px;
        margin-right: 9px;
        vertical-align: -3px;
        border: 2px solid rgba(255,255,255,.4);
        border-top-color: #fff;
        border-radius: 50%;
        animation: orderRotate 0.7s linear infinite;
    }

    #submitOrderBtn.is-loading {
        opacity: 0.85;
        cursor: wait;
        transform: scale(0.98);
    }
</style>


    <section class="my-4 gry-bg">
        <div class="container">
            <div class="row cols-xs-space cols-sm-space cols-md-space">
                <div class="col-lg-8 mx-auto">
                    <form class="form-default" data-toggle="validator" action="{{ route('payment.checkout') }}" role="form"
                        method="POST" id="checkout-form">
                        @csrf

                        <div class="accordion" id="accordioncCheckoutInfo">

                            <!-- Shipping Info -->
                            <div class="card rounded-0 border shadow-none" style="margin-bottom: 2rem;">
                                <div class="card-header border-bottom-0 py-3 py-xl-4" id="headingShippingInfo"
                                    type="button" data-toggle="collapse" data-target="#collapseShippingInfo"
                                    aria-expanded="true" aria-controls="collapseShippingInfo">
                                    <div class="d-flex align-items-center">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20"
                                            viewBox="0 0 20 20">
                                            <path id="Path_42357" data-name="Path 42357"
                                                d="M58,48A10,10,0,1,0,68,58,10,10,0,0,0,58,48ZM56.457,61.543a.663.663,0,0,1-.423.212.693.693,0,0,1-.428-.216l-2.692-2.692.856-.856,2.269,2.269,6-6.043.841.87Z"
                                                transform="translate(-48 -48)" fill="#9d9da6" />
                                        </svg>
                                        <span class="ml-2 fs-19 fw-700">{{ translate('Shipping Info') }}</span>


                                    </div>
                                    <i class="las la-angle-down fs-18"></i>
                                </div>
                                <div id="collapseShippingInfo" class="collapse show" aria-labelledby="headingShippingInfo"
                                    data-parent="#accordioncCheckoutInfo">
                                    <div class="card-body" id="shipping_info">
                                        @include('frontend.partials.cart.shipping_info', [
                                            'address_id' => $address_id,
                                        ])
                                    </div>
                                </div>
                            </div>

                            <!-- Delivery Info -->
                            <div class="card rounded-0 border shadow-none"
                                style="margin-bottom: 2rem; overflow: visible !important;">
                                <div class="card-header border-bottom-0 py-3 py-xl-4" id="headingDeliveryInfo"
                                    type="button" data-toggle="collapse" data-target="#collapseDeliveryInfo"
                                    aria-expanded="true" aria-controls="collapseDeliveryInfo">
                                    <div class="d-flex align-items-center">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20"
                                            viewBox="0 0 20 20">
                                            <path id="Path_42357" data-name="Path 42357"
                                                d="M58,48A10,10,0,1,0,68,58,10,10,0,0,0,58,48ZM56.457,61.543a.663.663,0,0,1-.423.212.693.693,0,0,1-.428-.216l-2.692-2.692.856-.856,2.269,2.269,6-6.043.841.87Z"
                                                transform="translate(-48 -48)" fill="#9d9da6" />
                                        </svg>
                                        <span class="ml-2 fs-19 fw-700">{{ translate('Delivery Info') }}</span>
                                    </div>
                                    <i class="las la-angle-down fs-18"></i>
                                </div>
                                <div id="collapseDeliveryInfo" class="collapse show" aria-labelledby="headingDeliveryInfo"
                                    data-parent="#accordioncCheckoutInfo">
                                    <div class="card-body" id="delivery_info">
                                        @include('frontend.partials.cart.delivery_info', [
                                            'carts' => $carts,
                                            'carrier_list' => $carrier_list,
                                            'shipping_info' => $shipping_info,
                                        ])
                                    </div>
                                </div>
                            </div>


                            <!-- Payment Info -->
                            <div class="card rounded-0 mb-0 border shadow-none">
                                <div class="card-header border-bottom-0 py-3 py-xl-4" id="headingPaymentInfo" type="button"
                                    data-toggle="collapse" data-target="#collapsePaymentInfo" aria-expanded="true"
                                    aria-controls="collapsePaymentInfo">
                                    <div class="d-flex align-items-center">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20"
                                            viewBox="0 0 20 20">
                                            <path id="Path_42357" data-name="Path 42357"
                                                d="M58,48A10,10,0,1,0,68,58,10,10,0,0,0,58,48ZM56.457,61.543a.663.663,0,0,1-.423.212.693.693,0,0,1-.428-.216l-2.692-2.692.856-.856,2.269,2.269,6-6.043.841.87Z"
                                                transform="translate(-48 -48)" fill="#9d9da6" />
                                        </svg>
                                        <span class="ml-2 fs-19 fw-700">{{ translate('Payment') }}</span>
                                    </div>
                                    <i class="las la-angle-down fs-18"></i>
                                </div>
                                <div id="collapsePaymentInfo" class="collapse show" aria-labelledby="headingPaymentInfo"
                                    data-parent="#accordioncCheckoutInfo">
                                    <div class="card-body" id="payment_info">
                                        @include('frontend.partials.cart.payment_info', [
                                            'carts' => $carts,
                                            'total' => $total,
                                        ])

                                        <!-- Agree Box -->
                                        <div class="pt-2rem fs-14">
                                            <label class="aiz-checkbox">
                                                <input type="checkbox" required id="agree_checkbox"
                                                    onchange="stepCompletionPaymentInfo()">
                                                <span class="aiz-square-check"></span>
                                                <span>{{ translate('I agree to the') }}</span>
                                            </label>
                                            <a href="{{ route('terms') }}"
                                                class="fw-700">{{ translate('terms and conditions') }}</a>,
                                            <a href="{{ route('returnpolicy') }}"
                                                class="fw-700">{{ translate('return policy') }}</a> &
                                            <a href="{{ route('privacypolicy') }}"
                                                class="fw-700">{{ translate('privacy policy') }}</a>
                                        </div>

                                        <div class="row align-items-center pt-3 mb-4">
                                            <!-- Return to shop -->
                                            <div class="col-6">
                                                <a href="{{ route('home') }}" class="btn btn-link fs-14 fw-700 px-0">
                                                    <i class="las la-arrow-left fs-16"></i>
                                                    {{ translate('Return to shop') }}
                                                </a>
                                            </div>
                                            <!-- Complete Ordert -->
                                            <div class="col-md-6 col-12  text-right">
                                                {{-- <button type="button" onclick="submitOrder(this)" id="submitOrderBtn"
                                                    class="btn btn-primary w-100 d-block fs-14 fw-700 rounded-0 px-4">{{ translate('Complete Order') }}</button> --}}
                                                      <button type="button" onclick="submitOrder(this)" id="submitOrderBtn"
                                                    class="btn btn-primary w-100 fs-14 fw-700 rounded-0 px-4">
                                                    <span class="order-btn-text">{{ translate('Complete Order') }}</span>
                                                </button>
                                            </div>
                                        </div>

                                    </div>
                                </div>
                            </div>

                        </div>
                    </form>
                </div>
                <!-- Cart Summary -->
                <div class="col-lg-4 mt-4 mt-lg-0" id="cart_summary">
                    @include('frontend.partials.cart.cart_summary', ['proceed' => 0, 'carts' => $carts])
                </div>
            </div>
        </div>
    </section>



    
<div id="orderLoadingOverlay" role="status"
     aria-live="polite" aria-label="Order processing">
    <div class="order-loading-card">

        <div class="order-loader">
            <div class="order-loader-ring"></div>
            <div class="order-loader-inner">
                <i class="las la-shopping-bag"></i>
            </div>
        </div>

        <h4 class="order-loading-title">Placing Your Order</h4>

        <p class="order-loading-text">
            Please wait while we process your order.
            <br>
            Do not refresh or close this page.
        </p>

        <div class="order-loading-dots">
            <span></span><span></span><span></span>
        </div>

    </div>
</div>

@endsection

@section('modal')
    <!-- Address Modal -->
    @if (Auth::check())
        @include('frontend.partials.address.address_modal')
    @endif
@endsection

@section('script')


    <script type="text/javascript">
        $(document).on('change', 'input[type="radio"]', function() {
            $('#checkoutBtn').hide();
        });

        var carrierCount = 0;
        $(document).ready(function() {
 $('#checkoutBtn').hide();

            $(".online_payment").click(function() {
                $('#manual_payment_description').parent().addClass('d-none');
            });
            toggleManualPaymentData($('input[name=payment_option]:checked').data('id'));
        });

        var minimum_order_amount_check = {{ get_setting('minimum_order_amount_check') == 1 ? 1 : 0 }};
        var minimum_order_amount =
            {{ get_setting('minimum_order_amount_check') == 1 ? get_setting('minimum_order_amount') : 0 }};

        function use_wallet() {
            $('input[name=payment_option]').val('wallet');
            if ($('#agree_checkbox').is(":checked")) {
                ;
                if (minimum_order_amount_check && $('#sub_total').val() < minimum_order_amount) {
                    AIZ.plugins.notify('danger',
                        '{{ translate('You order amount is less then the minimum order amount') }}');
                } else {
                    var allIsOk = false;
                    var isOkShipping = stepCompletionShippingInfo();
                    var isOkDelivery = stepCompletionDeliveryInfo();
                    var isOkPayment = stepCompletionWalletPaymentInfo();
                    if (isOkShipping && isOkDelivery && isOkPayment) {
                        allIsOk = true;
                    } else {
                        AIZ.plugins.notify('danger', '{{ translate('Please fill in all mandatory fields!') }}');
                        $('#checkout-form [required]').each(function(i, el) {
                            if ($(el).val() == '' || $(el).val() == undefined) {
                                var is_trx_id = $('.d-none #trx_id').length;
                                if (($(el).attr('name') != 'trx_id') || is_trx_id == 0) {
                                    $(el).focus();
                                    $(el).scrollIntoView({
                                        behavior: "smooth",
                                        block: "center"
                                    });
                                    return false;
                                }
                            }
                        });
                    }

                    if (allIsOk) {
                        $('#checkout-form').submit();
                    }
                }
            } else {
                AIZ.plugins.notify('danger', '{{ translate('You need to agree with our policies') }}');
            }
        }

        function submitOrder(el) {
            $(el).prop('disabled', true);
            if ($('#agree_checkbox').is(":checked")) {
                if (minimum_order_amount_check && $('#sub_total').val() < minimum_order_amount) {
                    AIZ.plugins.notify('danger',
                        '{{ translate('You order amount is less then the minimum order amount') }}');
                } else {
                    var offline_payment_active = '{{ addon_is_activated('offline_payment') }}';
                    if (offline_payment_active == '1' && $('.offline_payment_option').is(":checked") && $('#trx_id')
                        .val() == '') {
                        AIZ.plugins.notify('danger', '{{ translate('You need to put Transaction id') }}');
                        $(el).prop('disabled', false);
                    } else {
                        var allIsOk = false;
                        var isOkShipping = stepCompletionShippingInfo();
                        var isOkDelivery = stepCompletionDeliveryInfo();
                        var isOkPayment = stepCompletionPaymentInfo();
                        if (isOkShipping && isOkDelivery && isOkPayment) {
                            allIsOk = true;
                        } else {

                            if (isOkShipping == false) {
                                AIZ.plugins.notify('danger',
                                '{{ translate('Please fill in all shipping information!') }}');
                            } else {
                                AIZ.plugins.notify('danger', '{{ translate('Please fill in all mandatory fields!') }}');
                            }
                            // AIZ.plugins.notify('danger', '{{ translate('Please fill in all mandatory fields!') }}');
                            $('#checkout-form [required]').each(function(i, el) {
                                if ($(el).val() == '' || $(el).val() == undefined) {
                                    var is_trx_id = $('.d-none #trx_id').length;
                                    if (($(el).attr('name') != 'trx_id') || is_trx_id == 0) {
                                        $(el).focus();
                                        $(el).scrollIntoView({
                                            behavior: "smooth",
                                            block: "center"
                                        });
                                        return false;
                                    }
                                }
                            });
                        }

                        // if (allIsOk) {
                        //     $('#checkout-form').submit();
                        // }

                        
                        
if (allIsOk) {

    // Prevent duplicate order submission
    if (el.dataset.submitting === 'true') {
        return;
    }

    el.dataset.submitting = 'true';
    $(el).prop('disabled', true).addClass('is-loading');

    // Animated button text
    $(el).html(
        '<span class="order-btn-spinner"></span>' +
        '<span>Placing Order...</span>'
    );

    // Show the full-screen animated loader
    $('#orderLoadingOverlay').css('display', 'flex');

    // Allow the browser to render the animation before submitting
    requestAnimationFrame(function () {
        requestAnimationFrame(function () {
            $('#orderLoadingOverlay').addClass('active');
            $('#checkout-form').submit();
        });
    });

}

                    }
                }
            } else {
                AIZ.plugins.notify('danger', '{{ translate('You need to agree with our policies') }}');
                $(el).prop('disabled', false);
            }
        }

        function toggleManualPaymentData(id) {
            if (typeof id != 'undefined') {
                $('#manual_payment_description').parent().removeClass('d-none');
                $('#manual_payment_description').html($('#manual_payment_info_' + id).html());
            }
        }
        // coupon apply
        $(document).on("click", "#coupon-apply", function() {
            @if (Auth::check())
                @if (Auth::user()->user_type != 'customer')
                    AIZ.plugins.notify('warning',
                        "{{ translate('Please Login as a customer to apply coupon code.') }}");
                    return false;
                @endif

                var data = new FormData($('#apply-coupon-form')[0]);
                $.ajax({
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    method: "POST",
                    url: "{{ route('checkout.apply_coupon_code') }}",
                    data: data,
                    cache: false,
                    contentType: false,
                    processData: false,
                    success: function(data, textStatus, jqXHR) {
                        AIZ.plugins.notify(data.response_message.response, data.response_message
                            .message);
                        $("#cart_summary").html(data.html);
                    }
                });
            @else
                $('#login_modal').modal('show');
            @endif
        });

        // coupon remove
        $(document).on("click", "#coupon-remove", function() {
            @if (Auth::check() && Auth::user()->user_type == 'customer')
                var data = new FormData($('#remove-coupon-form')[0]);
                $.ajax({
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    method: "POST",
                    url: "{{ route('checkout.remove_coupon_code') }}",
                    data: data,
                    cache: false,
                    contentType: false,
                    processData: false,
                    success: function(data, textStatus, jqXHR) {
                        $("#cart_summary").html(data);
                    }
                });
            @endif
        });

        function updateDeliveryAddress(id, city_id = 0, area_id = 0) {
            $('.aiz-refresh').addClass('active');
            $.post('{{ route('checkout.updateDeliveryAddress') }}', {
                _token: AIZ.data.csrf,
                address_id: id,
                city_id: city_id,
                area_id: area_id
            }, function(data) {
                $('#delivery_info').html(data.delivery_info);
                $('#cart_summary').html(data.cart_summary);
                $('.aiz-refresh').removeClass('active');
                carrierCount = data.carrier_count;
                checkCarrerShippingInfo();
            });

            AIZ.plugins.bootstrapSelect("refresh");
        }

        function stepCompletionShippingInfo() {
            var headColor = '#9d9da6';
            var btnDisable = true;
            var allOk = false;
            @if (Auth::check())
                var length = $('input[name="address_id"]:checked').length;
                if (length > 0) {
                    headColor = '#15a405';
                    btnDisable = false;
                    allOk = true;
                }
            @else
                var count = 0;
                var length = $('#shipping_info [required]').length;
                $('#shipping_info [required]').each(function(i, el) {
                    if ($(el).val() != '' && $(el).val() != undefined && $(el).val() != null) {
                        count += 1;
                    }
                });
                if (count == length) {
                    headColor = '#15a405';
                    btnDisable = false;
                    allOk = true;
                }
            @endif

            $('#headingShippingInfo svg *').css('fill', headColor);
            $("#submitOrderBtn").prop('disabled', btnDisable);
            return allOk;
        }

        $('#shipping_info [required]').each(function(i, el) {
            $(el).change(function() {
                if ($(el).attr('name') == 'address_id') {
                    updateDeliveryAddress($(el).val());
                }
                @if (get_setting('shipping_type') == 'area_wise_shipping')
                    if ($(el).attr('name') == 'city_id') {
                        let country_id = $('select[name="country_id"]').length ? $(
                            'select[name="country_id"]').val() : $('input[name="country_id"]').val();
                        let city_id = $(this).val();
                        updateDeliveryAddress(country_id, city_id);
                    }
                @endif
                stepCompletionShippingInfo();
            });
        });

        $('select[name="area_id"].guest-checkout').change(function() {
            let country_id = $('select[name="country_id"]').length ?
                $('select[name="country_id"]').val() :
                $('input[name="country_id"]').val();
            let city_id = $('select[name="city_id"]').val();
            let area_id = $(this).val();

            if (area_id) {
                updateDeliveryAddress(country_id, city_id, area_id);
            } else {
                updateDeliveryAddress(country_id, city_id);
            }

            stepCompletionShippingInfo();
        });

        function stepCompletionDeliveryInfo() {
            var headColor = '#9d9da6';
            var btnDisable = true;
            var allOk = false;
            var content = $('#delivery_info [required]');
            if (content.length > 0) {
                var content_checked = $('#delivery_info [required]:checked');
                if (content_checked.length > 0) {
                    content_checked.each(function(i, el) {
                        allOk = false;
                        if ($(el).val() == 'carrier') {
                            var owner = $(el).attr('data-owner');
                            if ($('input[name=carrier_id_' + owner + ']:checked').length > 0) {
                                allOk = true;
                            }
                        } else if ($(el).val() == 'pickup_point') {
                            var owner = $(el).attr('data-owner');
                            if ($('select[name="pickup_point_id_' + owner + '"]').val() != '') {
                                allOk = true;
                            }
                        } else {
                            allOk = true;
                        }

                        if (allOk == false) {
                            return false;
                        }
                    });

                    if (allOk) {
                        headColor = '#15a405';
                        btnDisable = false;
                    }
                }
            } else {
                allOk = true
                headColor = '#15a405';
                btnDisable = false;
            }

            $('#headingDeliveryInfo svg *').css('fill', headColor);
            $("#submitOrderBtn").prop('disabled', btnDisable);
            return allOk;
        }

        function updateDeliveryInfo(shipping_type, type_id, user_id, country_id = 0, city_id = 0) {
            @if (get_setting('shipping_type') == 'area_wise_shipping' || get_setting('shipping_type') == 'carrier_wise_shipping')
                country_id = $('select[name="country_id"]').val() != null ? $('select[name="country_id"]').val() : 0;
                city_id = $('select[name="city_id"]').val() != null ? $('select[name="city_id"]').val() : 0;
            @endif
            $('.aiz-refresh').addClass('active');
            $.post('{{ route('checkout.updateDeliveryInfo') }}', {
                _token: AIZ.data.csrf,
                shipping_type: shipping_type,
                type_id: type_id,
                user_id: user_id,
                country_id: country_id,
                city_id: city_id
            }, function(data) {
                $('#cart_summary').html(data);
                checkCarrerShippingInfo();
                stepCompletionDeliveryInfo();
                $('.aiz-refresh').removeClass('active');
            });
            AIZ.plugins.bootstrapSelect("refresh");
        }

        function show_pickup_point(el, user_id) {
            var type = $(el).val();
            var target = $(el).data('target');
            var type_id = null;

            if (type == 'home_delivery' || type == 'carrier') {
                if (!$(target).hasClass('d-none')) {
                    $(target).addClass('d-none');
                }
                $('.carrier_id_' + user_id).removeClass('d-none');
            } else {
                $(target).removeClass('d-none');
                $('.carrier_id_' + user_id).addClass('d-none');
            }

            if (type == 'carrier') {
                type_id = $('input[name=carrier_id_' + user_id + ']:checked').val();
            } else if (type == 'pickup_point') {
                type_id = $('select[name=pickup_point_id_' + user_id + ']').val();
            }
            updateDeliveryInfo(type, type_id, user_id);
        }

        function stepCompletionPaymentInfo() {
            var headColor = '#9d9da6';
            var btnDisable = true;
            var payment = false;
            var agree = false;
            var allOk = false;
            var length = $('input[name="payment_option"]:checked').length;
            if (length > 0) {
                if ($('input[name="payment_option"]:checked').hasClass('offline_payment_option')) {
                    if ($('#trx_id').val() != '' && $('#trx_id').val() != undefined && $('#trx_id').val() != null) {
                        payment = true;
                    }
                } else {
                    payment = true;
                }

                if ($('#agree_checkbox').is(":checked")) {
                    agree = true;
                }

                if (payment && agree) {
                    headColor = '#15a405';
                    btnDisable = false;
                    allOk = true;
                }
            }

            $('#headingPaymentInfo svg *').css('fill', headColor);
            $("#submitOrderBtn").prop('disabled', btnDisable);
            return allOk;
        }

        function stepCompletionWalletPaymentInfo() {
            var headColor = '#9d9da6';
            var btnDisable = true;
            var allOk = false;
            if ($('#agree_checkbox').is(":checked")) {
                headColor = '#15a405';
                btnDisable = false;
                allOk = true;
            }

            $('#headingPaymentInfo svg *').css('fill', headColor);
            $("#submitOrderBtn").prop('disabled', btnDisable);
            return allOk;
        }

        $('input[name="payment_option"]').change(function() {
            stepCompletionPaymentInfo();
        });

        function checkCarrerShippingInfo() {
            const shippingType = @json(get_setting('shipping_type'));
            const isDisabled = carrierCount === 0;
            let carrierSelected = false;
            let pickupSelected = false;
            $('.shipping-type-radio').each(function() {
                if ($(this).is(':checked') && $(this).val() === 'carrier') {
                    carrierSelected = true;
                }
            });
            $('.shipping-type-radio').each(function() {
                if ($(this).is(':checked') && $(this).val() === 'pickup_point') {
                    pickupSelected = true;
                }
            });
            if (shippingType == 'carrier_wise_shipping' && carrierSelected) {
                if (carrierCount === 0) {
                    if ((carrierSelected && pickupSelected) || (carrierSelected && !pickupSelected)) {
                        $('#submitOrderBtn').prop('disabled', true);
                        $('#agree_checkbox').prop('checked', false).prop('disabled', true);
                        $('.online_payment, .offline_payment_option').prop('checked', false).prop('disabled', true);
                    }
                } else {
                    $('#agree_checkbox').prop('disabled', false);
                    $('.online_payment, .offline_payment_option').prop('disabled', false);
                }
            } else {
                $('#agree_checkbox').prop('disabled', false);
                $('.online_payment, .offline_payment_option').prop('disabled', false);
            }
        }

        $(document).ready(function() {
            carrierCount = parseInt(document.getElementById('carrierCount')?.value || 0);
            checkCarrerShippingInfo();
            stepCompletionShippingInfo();
            stepCompletionDeliveryInfo();
            stepCompletionPaymentInfo();
        });
    </script>

    @include('frontend.partials.address.address_js')

    @if (get_active_countries()->count() == 1)
        <script>
            $(document).ready(function() {
                @if (get_setting('has_state') == 1)
                    get_states(@json(get_active_countries()[0]->id));
                @else
                    get_city_by_country(@json(get_active_countries()[0]->id));
                @endif
            });
            @if (get_setting('shipping_type') == 'carrier_wise_shipping' && !Auth::check())
                updateDeliveryAddress({{ get_active_countries()[0]->id }});
            @endif
        </script>
    @endif

@endsection
