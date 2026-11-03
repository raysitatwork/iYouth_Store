@extends('seller.layouts.app')
@section('panel_content')
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0 h6">{{ translate('Note Information') }}</h5>
                </div>
                <div class="card-body">
                    <form class="form-horizontal" action="{{ route('seller.note.store') }}" method="POST"
                        enctype="multipart/form-data">
                        @csrf

                        <div class="form-group row">
                            <label class="col-md-3 col-form-label">Subject</label>
                            <div class="col-md-9">
                                <input name="note_type" class="form-control" required="">
                                {{-- <select name="note_type" class="form-control aiz-selectpicker mb-2 mb-md-0" required>
                                    @foreach ($types as $type)
                                        <option value="{{ $type->value }}" class="text-uppercase">
                                            {{ translate($type->name) }}</option>
                                    @endforeach-
                                </select> --}}
                            </div>
                        </div>

                        {{-- <div class="form-group row">
                            <label class="col-md-3 col-form-label">
                                {{ translate('Sellers') }}
                            </label>

                            <div class="col-md-9">
                                <select name="seller_ids[]" class="form-control aiz-selectpicker" multiple
                                    data-live-search="true" title="{{ translate('Select Sellers') }}">

                                    <option value="all">
                                        {{ translate('All Sellers') }}
                                    </option>

                                    @foreach ($sellers as $seller)
                                        <option value="{{ $seller->id }}">
                                            {{ $seller->name }}
                                            @if ($seller->email)
                                                - {{ $seller->email }}
                                            @endif
                                        </option>
                                    @endforeach

                                </select>
                            </div>
                        </div> --}}


                        <!-- Description -->
                        <div class="form-group row">
                            <label class="col-md-3 col-from-label">
                                {{ translate('Description') }}
                                <p class="fs-10">({{ translate('Max 900 Character') }})</p>
                            </label>
                            <div class="col-md-9">
                                <textarea name="description" rows="8" class="form-control">{{ old('description') }}</textarea>
                            </div>
                        </div>

                        <div class="form-group mb-0 text-right">
                            <button type="submit" class="btn btn-primary">{{ translate('Save') }}</button>
                        </div>

                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
