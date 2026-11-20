@extends('auth.layouts.authentication')


@section('css')
    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
@endsection

@section('content')

    <div class="aiz-main-wrapper d-flex flex-column justify-content-md-center bg-white">
        <section class="bg-white overflow-hidden">
            <div class="row" >
                <div class="col-xxl-6 col-xl-9 col-lg-10 col-md-7 mx-auto py-lg-4">
                    <div class="card shadow-none rounded-0 border-0">
                        <div class="row no-gutters">
                            <!-- Left Side Image-->
                            <div class="col-lg-6">
    <div class="row justify-content-center">
        <div class="">

            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">

                <!-- Header -->
                <div class="bg-danger text-white text-center p-4">
                    <h3 class="fw-bold mb-2">
                     iYouth परिवार से जुड़ने में आपकी रुचि के लिए धन्यवाद! 
                    </h3>

                    <p class="mb-0">
                        आपका अपना Business Journey यहीं से शुरू होता है
                    </p>
                </div>

                <!-- Content -->
                <div class="card-body p-4 p-md-5">

                    <div class="text-center mb-4">
                        <h4 class="fw-bold">
                            Welcome to the iYouth Family 
                        </h4>
                    </div>

                    <p class="text-muted lh-lg">
                        एक बार जब आप <strong>iYouth Store</strong> के लिए
                        रजिस्ट्रेशन कर लेते हैं, तो आप सिर्फ हमारे स्टोर से नहीं
     जुड़ते, बल्कि <strong>iYouth Family</strong> का हिस्सा बन जाते हैं।
                    </p>

                    <p class="text-muted lh-lg">
                        आपके इस सफर में हम हर कदम पर आपके साथ हैं। स्टोर शुरू करने
                        से लेकर उसे आगे बढ़ाने तक, <strong>Store Setup, ट्रेनिंग,
                        सामान, बिक्री, मार्केटिंग</strong> या किसी भी तरह की परेशानी
                        में iYouth टीम आपका पूरा सहयोग करेगी।
                    </p>

                    <!-- Support Highlight -->
                    <div class="alert alert-light border rounded-4 p-4 mb-4">
                        <div class="d-flex align-items-start">

                            

                            <div>
                                <h5 class="fw-bold mb-2">
                                    हर कदम पर आपका साथ
                                </h5>

                                <p class="mb-0 text-muted">
                                    आप अकेले नहीं हैं, <strong>iYouth Family</strong>
                                    हर कदम पर आपके साथ है। आपकी सफलता और तरक्की ही
                             हमारी सबसे बड़ी खुशी है। 
                                                            </p>
                            </div>

                        </div>
                    </div>


                    <!-- Pricing Section -->
                    <div class="card border-warning rounded-4 mb-4">

                        <div class="card-header bg-warning bg-opacity-10 border-warning py-3">
                            <h5 class="fw-bold mb-0">
                                💰 Pricing की जरूरी जानकारी
                            </h5>
                        </div>

                        <div class="card-body">

                            <p class="mb-3">
                                Website पर दिखाया गया Price
                                <strong>Customer Selling Price</strong> है।
                                इसमें applicable <strong>Store Margin,
                                Delivery/Support तथा Price Negotiation</strong>
                                का provision शामिल है।
                            </p>

                            <p class="mb-0">
                                Store Owner को मिलने वाली
                                <strong>Supply Price अलग होगी</strong> और
                                Product/Category के अनुसार
                                <strong>Margin अलग-अलग हो सकता है।</strong>
                            </p>

                        </div>

                    </div>


                    <!-- Footer Message -->
                    <div class="text-center border-top pt-4">

                        <h4 class="fw-bold mb-2">
                            अपना Store • अपना Business • अपना Future
                        </h4>

                        <p class="text-muted mb-0">
                            iYouth Family के साथ अपने Business की शुरुआत करें ❤️
                        </p>

                    </div>
                    
                    <div class="mt-3">
                        
                          <a class="btn btn-small btn-primary mx-2 mb-2 mb-md-0" href="{{ asset('public/uploads/all/files/iYouth-Store.pdf') }}">
                        About iYouth Store
                        Brochure
                    </a>
                        
                       <a class="btn btn-small btn-primary mx-2" href="{{ asset('public/uploads/all/files/iYouth-Store-FAQ-Short.pdf') }}">
                      FRANCHISE FAQ 
                    </a>
                    </div>

                </div>
            </div>

        </div>
    </div>
                            </div>

                            <!-- Right Side -->
                            <div class="col-lg-6 p-4 p-lg-5 d-flex flex-column justify-content-center border "
                                style="height: auto;">
                                <!-- Site Icon -->
                              <div class=" mb-3 mx-auto mx-lg-0" style="height:80px; width:80px">
                                <img src="{{ uploaded_asset(get_setting('site_icon')) }}" alt="{{ translate('Site Icon')}}" class=" h-100">
                            </div>

                                <!-- Titles -->
                                <div class="text-center text-lg-left">
                                    <h1 class="fs-20 fs-md-24 fw-700 text-primary" style="text-transform: uppercase;">
                                        {{ translate('Register your shop') }}</h1>

                                    <p>
                                        <span class="text-danger">*</span> Fields are required. Please fill all the required
                                        fields to register your shop. <br>
                                    </p>
                                </div>
                                <!-- Register form -->
                                <div class="pt-3 pt-lg-4">
                                    <div class="">
                                        <form id="reg-form" class="form-default" role="form"
                                            action="{{ route('shops.store') }}" method="POST">
                                            @csrf


                                            <div class="fs-15 fw-600 pb-2">{{ translate('Personal Info') }}</div>

                                            <input type="hidden" name="user_type" value="seller">
                                            <!-- Name -->
                                            <div class="form-group">
                                                <label for="name"
                                                    class="fs-12 fw-700 text-soft-dark">{{ translate('Your Name') }} <span
                                                        class="text-danger">*</span> </label>
                                                <input type="text"
                                                    class="form-control rounded-0{{ $errors->has('name') ? ' is-invalid' : '' }}"
                                                    value="{{ old('name') }}" placeholder="{{ translate('Full Name') }}"
                                                    name="name" required>
                                                @if ($errors->has('name'))
                                                    <span class="invalid-feedback" role="alert">
                                                        <strong>{{ $errors->first('name') }}</strong>
                                                    </span>
                                                @endif
                                            </div>

                                            <div class="form-group">
                                                <label>{{ translate('Your Email') }} <span
                                                        class="text-danger">*</span></label>
                                                <input type="email"
                                                    class="form-control rounded-0{{ $errors->has('email') ? ' is-invalid' : '' }}"
                                                    value="{{ $email ?? old('email') }}"
                                                    placeholder="{{ translate('Email') }}" name="email" required
                                                    {{ $email ? 'readonly' : '' }}>
                                                @if ($errors->has('email'))
                                                    <span class="invalid-feedback" role="alert">
                                                        <strong>{{ $errors->first('email') }}</strong>
                                                    </span>
                                                @endif
                                            </div>

                                            <div class="form-group">
                                                <label>{{ translate('Your Phone') }} <span
                                                        class="text-danger">*</span></label>
                                                <input type="tel"
                                                    class="form-control rounded-0{{ $errors->has('phone') ? ' is-invalid' : '' }}"
                                                    value="{{ $phone ?? old('phone') }}"
                                                       minlength="10" maxlength="10" pattern="[0-9]{10}"
                                                    placeholder="{{ translate('Phone') }}" name="phone" required
                                                    {{ $phone ? 'readonly' : '' }}>
                                                @if ($errors->has('phone'))
                                                    <span class="invalid-feedback" role="alert">
                                                        <strong>{{ $errors->first('phone') }}</strong>
                                                    </span>
                                                @endif
                                            </div>

                                            <div class="form-group">
                                                <label class="form-label">Select State <span
                                                        class="text-danger">*</span></label>

                                                <select required class="form-control state" name="state" id="">
                                                    <option selected value="chhattisgarh">Chhattisgarh</option>
                                                </select>
                                                @if ($errors->has('state'))
                                                    <span class="invalid-feedback" role="alert">
                                                        <strong>{{ $errors->first('state') }}</strong>
                                                    </span>
                                                @endif
                                            </div>

                                            <div class="form-group">
                                                <label>Select District <span class="text-danger">*</span></label>
                                                <select class="form-control district-select select2" name="district"
                                                    required>
                                                    <option value="">Select District</option>
                                                    @foreach ($districts as $district)
                                                        <option value="{{ $district->id }}">
                                                            {{ $district->name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>


                                            <div class="form-group">
                                                <label>Select Block <span class="text-danger">*</span></label>
                                                <select class="form-control block-select select2" name="block" required>
                                                    <option value="">Select Block</option>

                                                    @foreach ($blocks as $block)
                                                        <option value="{{ $block->id }}"
                                                            data-district="{{ $block->district_id }}">
                                                            {{ $block->name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <!--<div class="form-group">-->
                                            <!--    <label>Select Sub District <span class="text-danger">*</span></label>-->
                                            <!--    <select class="form-control subdistrict-select select2" name="sub_district"-->
                                            <!--        required>-->
                                            <!--        <option value="">Select Sub District</option>-->

                                            <!--        @foreach ($subDistricts as $sub)-->
                                            <!--            <option value="{{ $sub->id }}"-->
                                            <!--                data-block="{{ $sub->block_id }}">-->
                                            <!--                {{ $sub->name }}-->
                                            <!--            </option>-->
                                            <!--        @endforeach-->
                                            <!--    </select>-->
                                            <!--</div>-->

                                            <div class="form-group">
                                                <label class="form-label">Enter City/Village</label>
                                                <input type="text" class="form-control" name="city"
                                                    value="{{ old('city') }}" placeholder="Enter City/Village">
                                                @if ($errors->has('city'))
                                                    <span class="invalid-feedback" role="alert">
                                                        <strong>{{ $errors->first('city') }}</strong>
                                                    </span>
                                                @endif
                                            </div>

                                            <!--<div class="form-group">-->
                                            <!--    <label for="shop_name"-->
                                            <!--        class="fs-12 fw-700 text-soft-dark">{{ translate('Shop Name') }}</label>-->
                                            <!--    <input type="text"-->
                                            <!--        class="form-control rounded-0{{ $errors->has('shop_name') ? ' is-invalid' : '' }}"-->
                                            <!--        value="{{ old('shop_name') }}"-->
                                            <!--        placeholder="{{ translate('Shop Name') }}" name="shop_name" required>-->
                                            <!--    @if ($errors->has('shop_name'))-->
                                            <!--        <span class="invalid-feedback" role="alert">-->
                                            <!--            <strong>{{ $errors->first('shop_name') }}</strong>-->
                                            <!--        </span>-->
                                            <!--    @endif-->
                                            <!--</div>-->

                                            <!-- password -->
                                            <div class="form-group mb-0">
                                                <label for="password"
                                                    class="fs-12 fw-700 text-soft-dark">{{ translate('Password') }} <span
                                                        class="text-danger">*</span></label>
                                                <div class="position-relative">
                                                    <input type="password"
                                                        class="form-control rounded-0{{ $errors->has('password') ? ' is-invalid' : '' }}"
                                                        placeholder="{{ translate('Password') }}" name="password"
                                                        required>
                                                    <i class="password-toggle las la-2x la-eye"></i>
                                                </div>
                                                <div class="text-right mt-1">
                                                    <span
                                                        class="fs-12 fw-400 text-gray-dark">{{ translate('Password must contain at least 6 digits') }}</span>
                                                </div>
                                                @if ($errors->has('password'))
                                                    <span class="invalid-feedback" role="alert">
                                                        <strong>{{ $errors->first('password') }}</strong>
                                                    </span>
                                                @endif
                                            </div>

                                            <!-- password Confirm -->
                                            <div class="form-group">
                                                <label for="password_confirmation"
                                                    class="fs-12 fw-700 text-soft-dark">{{ translate('Confirm Password') }}
                                                    <span class="text-danger">*</span></label>
                                                <div class="position-relative">
                                                    <input type="password" class="form-control rounded-0"
                                                        placeholder="{{ translate('Confirm Password') }}"
                                                        name="password_confirmation" required>
                                                    <i class="password-toggle las la-2x la-eye"></i>
                                                </div>
                                            </div>


                                            {{-- <div class="fs-15 fw-600 py-2">{{ translate('Basic Info') }}</div> --}}

                                            <input type="hidden" name="latitude" id="latitude">
                                            <input type="hidden" name="longitude" id="longitude">
                                            
                                            
                                                <div class="container">
        
                <!--<p class="text-center">OR</p>-->
              
<!--<button type="button" class="btn btn-outline-primary ml-2 mx-auto" data-toggle="modal" data-target="#exampleModal">-->
<!--   Click here to start your iYouth Store-->
<!--</button>-->

<!-- Modal -->
<div class="modal fade" id="exampleModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content text-center p-4">
    
    <div class="modal-body">
        If you want to start your own business and are interested in getting an iYouth Store franchise, please download the files from the link below, study them, and then apply to open a franchise store.
Fill out the application completely and send it to iYouth Pvt. Ltd. .
      </div>
          <div>

          <a class="btn btn-small btn-primary mx-2" href="{{ asset('public/uploads/all/files/image1.jpeg') }}">
              <!--About iYouth Store-->
                            Brochure 1
          </a>
                    <a class="btn btn-small btn-primary mx-2" href="{{ asset('public/uploads/all/files/image2.jpeg') }}">
              <!--About iYouth Store-->
                            Brochure 2
          </a>
          <a class="btn btn-small btn-info mx-2 mt-2 mt-md-0" href="{{ asset('public/uploads/all/files/application_form2.pdf') }}">
              Application Form
          </a>
          
      </div>
    </div>
  </div>
</div>
    </div>
    

<div class="modal fade" id="storeForm" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-center p-4">


<div class="modal-body">
        If you want to start your own business and are interested in getting an iYouth Store franchise, please download the files from the link below, study them, and then apply to open a franchise store.
Fill out the application completely and send it to iYouth Pvt. Ltd. .
      </div>
      
      <div>

          <a class="btn btn-small btn-primary mx-2" href="{{ asset('public/uploads/all/files/image1.jpeg') }}">
              <!--About iYouth Store-->
                            Brochure 1
          </a>
                    <a class="btn btn-small btn-primary mx-2" href="{{ asset('public/uploads/all/files/image2.jpeg') }}">
              <!--About iYouth Store-->
                            Brochure 2
          </a>
          <a class="btn btn-small btn-info mx-2 mt-2 mt-md-0" href="{{ asset('public/uploads/all/files/application_form2.pdf') }}">
              Application Form
          </a>
          
      </div>

        </div>
    </div>
</div>

    


                                            <!-- Recaptcha -->
                                            @if (get_setting('google_recaptcha') == 1 && get_setting('recaptcha_seller_register') == 1)
                                                @if ($errors->has('g-recaptcha-response'))
                                                    <span
                                                        class="border invalid-feedback rounded p-2 mb-3 bg-danger text-white"
                                                        role="alert" style="display: block;">
                                                        <strong>{{ $errors->first('g-recaptcha-response') }}</strong>
                                                    </span>
                                                @endif
                                            @endif

                                            <!-- Submit Button -->
                                            <div class="mb-4 mt-4">
                                                <button type="submit"
                                                    class="btn btn-primary btn-block fw-600 rounded-0">{{ translate('Register Your Shop') }}</button>
                                            </div>
                                        </form>
                                    </div>
                                    <!-- Log In -->
                                    <p class="fs-12 text-gray mb-0">
                                        {{ translate('Already have an account?') }}
                                        <a href="{{ route('seller.login') }}"
                                            class="ml-2 fs-14 fw-700 animate-underline-primary">{{ translate('Log In') }}</a>
                                    </p>
                                    
                                    
                                     <p class="fs-12 text-gray mb-0">
                                        {{ translate('Back to Home Page') }}
                                        <a href="{{ route('home') }}"
                                            class="ml-2 fs-14 fw-700 animate-underline-primary">{{ translate('Click Here') }}</a>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Go Back -->
                    <div class="mt-3 mr-4 mr-md-0">
                        <a href="{{ url()->previous() }}"
                            class="ml-auto fs-14 fw-700 d-flex align-items-center text-primary"
                            style="max-width: fit-content;">
                            <i class="las la-arrow-left fs-20 mr-1"></i>
                            {{ translate('Back to Previous Page') }}
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection

@section('script')
    <script>
        $(document).ready(function() {

            $('.select2').select2({
                placeholder: "Search and select",
                allowClear: true,
                width: '100%'
            });

            // Store original options
            var allBlocks = $('.block-select option').clone();
            var allSubs = $('.subdistrict-select option').clone();

            // When district changes
            $('.district-select').on('change', function() {

                var district_id = $(this).val();

                // Reset block & subdistrict
                $('.block-select').html('<option value="">Select Block</option>');
                $('.subdistrict-select').html('<option value="">Select Sub District</option>');

                // Filter blocks
                var filteredBlocks = allBlocks.filter(function() {
                    return $(this).data('district') == district_id;
                });

                $('.block-select').append(filteredBlocks).trigger('change.select2');
            });

            // When block changes
            $('.block-select').on('change', function() {

                var block_id = $(this).val();

                $('.subdistrict-select').html('<option value="">Select Sub District</option>');

                var filteredSubs = allSubs.filter(function() {
                    return $(this).data('block') == block_id;
                });

                $('.subdistrict-select').append(filteredSubs).trigger('change.select2');
            });

        });
    </script>
    <script>
        $(document).ready(function() {

            function toggleManual(selectId, inputId) {
                $('#' + selectId).change(function() {
                    if ($(this).val() === 'other') {
                        $('#' + inputId).removeClass('d-none');
                        $(this).removeAttr('name');
                        $('#' + inputId).attr('name', selectId.replace('Select', '').toLowerCase());
                    } else {
                        $('#' + inputId).addClass('d-none');
                        $('#' + inputId).removeAttr('name');
                    }
                });
            }

            toggleManual('districtSelect', 'districtManual');
            toggleManual('blockSelect', 'blockManual');
            toggleManual('subSelect', 'subManual');

        });
    </script>
    
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
    
         <script>
$(document).on('click', '.open-modal-btn', function () {
    $('#storeForm').modal('show');
});

             
        document.addEventListener("DOMContentLoaded", function() {


            if (navigator.geolocation) {

                navigator.geolocation.getCurrentPosition(
                    function(position) {

                        document.getElementById("latitude").value =
                            position.coords.latitude;

                        document.getElementById("longitude").value =
                            position.coords.longitude;

                        console.log("Latitude:", position.coords.latitude);
                        console.log("Longitude:", position.coords.longitude);
                    },
                    function(error) {
                        alert("Location access denied or unavailable.");
                    }
                );

            } else {
                alert("Geolocation is not supported by this browser.");
            }

        });
    </script>

    <!-- JS -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    @if (get_setting('google_recaptcha') == 1 && get_setting('recaptcha_seller_register') == 1)
        <script src="https://www.google.com/recaptcha/api.js?render={{ env('CAPTCHA_KEY') }}"></script>
    

        <script type="text/javascript">
            document.getElementById('reg-form').addEventListener('submit', function(e) {
                e.preventDefault();
                grecaptcha.ready(function() {
                    grecaptcha.execute(`{{ env('CAPTCHA_KEY') }}`, {
                        action: 'selller_registration'
                    }).then(function(token) {
                        var input = document.createElement('input');
                        input.setAttribute('type', 'hidden');
                        input.setAttribute('name', 'g-recaptcha-response');
                        input.setAttribute('value', token);
                        e.target.appendChild(input);

                        e.target.submit();
                    });
                });
            });
        </script>
    @endif
@endsection
