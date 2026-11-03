@extends('seller.layouts.app')

@section('panel_content')
    <div class="aiz-titlebar mt-2 mb-4">

        @if (session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger">
                {{ session('error') }}
            </div>
        @endif


        <div class="row align-items-center">
            <div class="col-md-6">
                <h1 class="h3">{{ translate('Product Enquiry') }}</h1>
            </div>
        </div>
    </div>
    {{-- <form action="{{ route('seller.productEnquiry.store') }}" method="POST" enctype="multipart/form-data">
    <input name="_method" type="hidden" value="POST"> --}}
    <form id="profileUpdateForm" action="{{ route('seller.productEnquiry.store') }}" method="POST"
        enctype="multipart/form-data">
        @csrf
        <!-- Basic Info-->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0 h6">{{ translate('If you are looking for any product, please fill out this form with your requirements.') }}</h5>
            </div>
            <div class="card-body">
                <div class="form-group row">
                    <label class="col-md-2 col-form-label" for="product">{{ translate('Product Name') }}</label>
                    <div class="col-md-10">
                        <input type="text" name="product" class="form-control"
                            placeholder="{{ translate('Product Name') }}" required>
                        @error('product')
                            <small class="form-text text-danger">{{ $message }}</small>
                        @enderror
                    </div>
                </div>

                <div class="form-group row">
                    <label class="col-md-2 col-form-label" for="stock">{{ translate('Product Stock') }}</label>
                    <div class="col-md-10">
                        <input type="number" required name="stock" id="stock"
                            class="form-control" placeholder="{{ translate('Stock') }}">
                        @error('stock')
                            <small class="form-text text-danger">{{ $message }}</small>
                        @enderror
                    </div>
                </div>
                <div class="form-group row">
                    <label class="col-md-2 col-form-label">{{ translate('Photo') }}</label>
                    <div class="col-md-10">
                        <div class="input-group" data-toggle="aizuploader" data-type="image">
                            <div class="input-group-prepend">
                                <div class="input-group-text bg-soft-secondary font-weight-medium">
                                    {{ translate('Browse') }}</div>
                            </div>
                            <div class="form-control file-amount">{{ translate('Choose File') }}</div>
                            <input type="hidden" name="photo" value="{{ $user->avatar_original }}"
                                class="selected-files">
                        </div>
                        <div class="file-preview box sm">
                        </div>
                    </div>
                </div>
                <div class="form-group row">
                    <label class="col-md-2 col-form-label" for="price">{{ translate('Product Price') }}</label>
                    <div class="col-md-10">
                        <input type="text" required name="price" id="price" class="form-control"
                            placeholder="{{ translate('Price [100-200]') }}">
                        @error('price')
                            <small class="form-text text-danger">{{ $message }}</small>
                        @enderror
                    </div>
                </div>
                <div class="form-group row">
                    <label class="col-md-2 col-form-label"
                        for="confirm_password">{{ translate('Remark/Description') }}</label>
                    <div class="col-md-10">
                    
                            <textarea class="form-control" name="remark" id="">

                            </textarea>

                
                    </div>
                </div>

            </div>
        </div>


        <div class="form-group mb-0 text-right">
            <button type="submit" class="btn btn-primary">{{ translate('Save') }}</button>
        </div>
    </form>

    <br>

@endsection


