<div class="row gutters-10">

    {{-- Basic Information --}}
    <div class="col-lg-6 mb-3">
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">Basic Information</h6>
            </div>
            <div class="card-body">
                <p>Name:{{ $shop->user->name ?? 'N/A' }}</p>
                <p>Email: {{ $shop->user->email ?? 'N/A' }}</p>
                <p>Phone: {{ $shop->user->phone ?? 'N/A' }}</p>
                <p>Alternate Phone: {{ $shop->user->alternate_phone ?? 'N/A' }}</p>
                <p>WhatsApp: {{ $shop->user->whatsapp_number ?? 'N/A' }}</p>
                <p>Gender: {{ $shop->user->gender ?? 'N/A' }}</p>
                <p>Father/Husband Name: {{ $shop->user->father_husband_name ?? 'N/A' }}</p>
                <p>Date of Birth: {{ $shop->user->dob ?? 'N/A' }}</p>
                <p>Age: {{ $shop->user->age ?? 'N/A' }}</p>
                <p>Aadhaar: {{ $shop->user->aadhaar ?? 'N/A' }}</p>
                <p>PAN: {{ $shop->user->pan ?? 'N/A' }}</p>
                <p>Qualification: {{ $shop->user->qualification ?? 'N/A' }}</p>
                <p>Experience: {{ $shop->user->experience ?? 'N/A' }}</p>
            </div>
        </div>
    </div>

    {{-- Address Information --}}
    {{-- <div class="col-lg-6 mb-3">
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">Address Information</h6>
            </div>
            <div class="card-body">
                <p>Address: {{ $shop->user->address ?? 'N/A' }}</p>
                <p>City: {{ $shop->user->city ?? 'N/A' }}</p>
                <p>Postal Code: {{ $shop->user->postal_code ?? 'N/A' }}</p>
                <p>State: {{ $shop->user->state ?? 'N/A' }}</p>
                <p>District: {{ $shop->user->district ?? 'N/A' }}</p>
                <p>Block: {{ $shop->user->block ?? 'N/A' }}</p>
                <p>Sub District: {{ $shop->user->sub_district ?? 'N/A' }}</p>
            </div>
        </div>
    </div> --}}
    <div class="col-lg-6 mb-3">
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">{{ translate('Address Information') }}</h6>
            </div>

            <div class="card-body">

                @php
                    use App\Models\City;
                    use App\Models\Block;

                    $district = City::where('id', $shop->user->district)->value('name');
                    $block = Block::where('id', $shop->user->block)->value('name');
                @endphp

                {{-- Office Address --}}
                <p>
                    <strong>{{ translate('State') }}:</strong>
                    {{ $shop->user->state ?? 'N/A' }}
                </p>

                <p>
                    <strong>{{ translate('District') }}:</strong>
                    {{ $district ?? 'N/A' }}
                </p>

                <p>
                    <strong>{{ translate('Block') }}:</strong>
                    {{ $block ?? 'N/A' }}
                </p>

                <p>
                    <strong>{{ translate('City') }}:</strong>
                    {{ $shop->user->city ?? 'N/A' }}
                </p>
                
                   <p>
                    <strong>{{ translate('Latitude') }}:</strong>
                    {{ $shop->latitude ?? 'N/A' }}
                </p>
                
                   <p>
                    <strong>{{ translate('Longitude') }}:</strong>
                    {{ $shop->longitude ?? 'N/A' }}
                </p>

                {{-- Default Shipping Address --}}
                @if ($default_shipping_address)
                    <hr>
                    <h6>{{ translate('Default Shipping Address') }}</h6>

                    <p>
                        <strong>{{ translate('Address') }}:</strong>
                        {{ $default_shipping_address->address ?? 'N/A' }}
                    </p>

                    <p>
                        <strong>{{ translate('Area') }}:</strong>
                        {{ optional($default_shipping_address->area)->name ?? 'N/A' }}
                    </p>

                    <p>
                        <strong>{{ translate('City') }}:</strong>
                        {{ optional($default_shipping_address->city)->name ?? 'N/A' }}
                    </p>

                    <p>
                        <strong>{{ translate('State') }}:</strong>
                        {{ optional($default_shipping_address->state)->name ?? 'N/A' }}
                    </p>

                    <p>
                        <strong>{{ translate('Postal Code') }}:</strong>
                        {{ $default_shipping_address->postal_code ?? 'N/A' }}
                    </p>

                    <p>
                        <strong>{{ translate('Country') }}:</strong>
                        {{ optional($default_shipping_address->country)->name ?? 'N/A' }}
                    </p>
                @endif

                {{-- Other Addresses --}}
                @if ($addresses && count($addresses))
                    <hr>
                    <h6>{{ translate('Other Addresses') }}</h6>

                    @foreach ($addresses as $address)
                        <div class="mb-3">
                            <p>
                                <strong>{{ translate('Address') }}:</strong>
                                {{ $address->address ?? 'N/A' }}
                            </p>

                            <p>
                                <strong>{{ translate('Area') }}:</strong>
                                {{ optional($address->area)->name ?? 'N/A' }}
                            </p>

                            <p>
                                <strong>{{ translate('City') }}:</strong>
                                {{ optional($address->city)->name ?? 'N/A' }}
                            </p>

                            <p>
                                <strong>{{ translate('State') }}:</strong>
                                {{ optional($address->state)->name ?? 'N/A' }}
                            </p>

                            <p>
                                <strong>{{ translate('Postal Code') }}:</strong>
                                {{ $address->postal_code ?? 'N/A' }}
                            </p>

                            <p>
                                <strong>{{ translate('Country') }}:</strong>
                                {{ optional($address->country)->name ?? 'N/A' }}
                            </p>
                        </div>
                    @endforeach
                @endif

            </div>
        </div>
    </div>

    {{-- Shop Information --}}
    <div class="col-lg-6 mb-3">
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">Shop Information</h6>
            </div>
            <div class="card-body">
                <p>Shop Name: {{ $shop->name ?? 'N/A' }}</p>
                <p>Shop ID: {{ $shop->shop_id ?? 'N/A' }}</p>
                <p>Shop Address: {{ $shop->address ?? 'N/A' }}</p>
                <p>Shop Size: {{ $shop->shop_size ?? 'N/A' }}</p>
                <p>Rent Type: {{ $shop->rent_type ?? 'N/A' }}</p>
                <p>Monthly Rent: {{ $shop->monthly_rent ?? 'N/A' }}</p>
                <p>Latitude: {{ $shop->latitude ?? 'N/A' }}</p>
                <p>Longitude: {{ $shop->longitude ?? 'N/A' }}</p>
            </div>
        </div>
    </div>

    {{-- Bank Information --}}
    <div class="col-lg-6 mb-3">
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">Bank Information</h6>
            </div>
            <div class="card-body">
                <p>Account Holder: {{ $shop->bank_acc_name ?? 'N/A' }}</p>
                <p>Bank Name: {{ $shop->bank_name ?? 'N/A' }}</p>
                <p>Account Number: {{ $shop->bank_acc_no ?? 'N/A' }}</p>
                <p>IFSC/Routing Number: {{ $shop->bank_routing_no ?? 'N/A' }}</p>
            </div>
        </div>
    </div>

    {{-- Payment Information --}}
    <div class="col-lg-6 mb-3">
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">Payment Information</h6>
            </div>
            <div class="card-body">
                <p>Security Deposit: {{ $shop->security_deposit ?? 'N/A' }}</p>
                <p>Payment Status: {{ $shop->payment_status ?? 'N/A' }}</p>
                <p>Payment Mode: {{ $shop->payment_mode ?? 'N/A' }}</p>
            </div>
        </div>
    </div>

</div>
