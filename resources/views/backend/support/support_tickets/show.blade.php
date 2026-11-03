@extends('backend.layouts.app')

@section('content')

<style>
    .ticket-attachment-image {
        display: block;
        max-width: 100%;
        width: auto;
        height: auto;
        max-height: 400px;
        object-fit: contain;
    }
</style>

<div class="col-lg-10 mx-auto">
    <div class="card">
        <div class="card-header row gutters-5">
            <div class="text-center text-md-left">
                <h5 class="mb-md-0 h5">{{ $ticket->subject }} #{{ $ticket->code }}</h5>
                <div class="mt-2">
                    <span> {{ $ticket->user->name }} </span>
                    <span class="ml-2"> {{ $ticket->created_at }} </span>
                    <span class="badge badge-inline badge-secondary ml-2 text-capitalize">
                        {{ translate(ucfirst($ticket->status)) }}
                    </span>
                </div>
            </div>
        </div>

        <div class="card-body">
            @can('reply_to_support_tickets')
            <form action="{{ route('support_ticket.admin_store') }}" method="post" id="ticket-reply-form"
                enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="ticket_id" value="{{ $ticket->id }}" required>
                <input type="hidden" name="status" value="{{ $ticket->status }}" required>
                <div class="form-group">
                    <textarea class="aiz-text-editor"
                        data-buttons='[["font", ["bold", "underline", "italic"]],["para", ["ul", "ol"]],["view", ["undo","redo"]]]'
                        name="reply" required></textarea>
                </div>
                <!-- <div class="form-group row">
                            <div class="col-md-12">
                                <div class="input-group" data-toggle="aizuploader" data-type="image" data-multiple="true">
                                    <div class="input-group-prepend">
                                        <div class="input-group-text bg-soft-secondary font-weight-medium">
                                            {{ translate('Browse') }}</div>
                                    </div>
                                    <div class="form-control file-amount">{{ translate('Choose File') }}</div>
                                    <input type="hidden" name="attachments" class="selected-files">
                                </div>
                                <div class="file-preview box sm">
                                </div>
                            </div>
                        </div> -->
                <div class="form-group row">
                    <label class="col-md-12 col-form-label">
                        {{ translate('Photo') }}
                    </label>

                    <div class="col-md-12">
                        <input
                            type="file"
                            name="attachments[]"
                            class="form-control"
                            accept="image/jpeg,image/png,image/jpg,image/webp"
                            multiple>

                        <small class="text-muted">
                            {{ translate('You can upload JPG, JPEG, PNG or WEBP images.') }}
                        </small>
                    </div>
                </div>

                <div class="form-group mb-0 text-right">
                    <button type="submit" class="btn btn-sm btn-dark" onclick="submit_reply('pending')">
                        {{ translate('Submit as') }}
                        <strong>
                            <span class="text-capitalize">
                                {{ translate($ticket->status) }}
                            </span>
                        </strong>
                    </button>
                    <button type="submit" class="btn btn-icon btn-sm btn-dark" id="dropdownMenuButton"
                        data-toggle="dropdown" aria-haspopup="true"><i class="las la-angle-down"></i></button>
                    <div class="dropdown-menu" aria-labelledby="dropdownMenuButton">
                        <a class="dropdown-item" href="#"
                            onclick="submit_reply('open')">{{ translate('Submit as') }}
                            <strong>{{ translate('Open') }}</strong></a>
                        <a class="dropdown-item" href="#"
                            onclick="submit_reply('solved')">{{ translate('Submit as') }}
                            <strong>{{ translate('Solved') }}</strong></a>
                    </div>
                </div>
            </form>
            @endcan
            <div class="pad-top">
                <ul class="list-group list-group-flush">
                    @foreach ($ticket->ticketreplies as $ticketreply)
                    <li class="list-group-item px-0">
                        <div class="media">
                            <!-- <a class="media-left" href="#">
                                @if ($ticketreply->user && $ticketreply->user->avatar_original)
                                <span class="avatar avatar-sm mr-3">
                                    <img src="{{ uploaded_asset($ticketreply->user->avatar_original) }}"
                                        height="80" width="80" alt="{{ $ticketreply->user->name }}"
                                        onerror="this.onerror=null;this.src='{{ static_asset('assets/img/avatar-place.png') }}';">
                                </span>
                                @else
                                <span class="avatar avatar-sm mr-3">
                                    <img src="{{ static_asset('assets/img/avatar-place.png') }}"
                                        alt="avatar">
                                </span>
                                @endif

                            </a> -->
                            <a class="media-left" href="#">
                                <span class="avatar avatar-sm mr-3">

                                    @if ($ticketreply->user && !empty($ticketreply->user->avatar_original))

                                    @php
                                    $avatar = $ticketreply->user->avatar_original;

                                    // Check if avatar is stored as a physical file/path
                                    $publicAvatarPath = public_path($avatar);
                                    @endphp

                                    @if (file_exists($publicAvatarPath))

                                    {{-- User avatar: physical public file --}}
                                    <img
                                        src="{{ asset('public/' . $avatar) }}"
                                        height="80"
                                        width="80"
                                        alt="{{ $ticketreply->user->name }}"
                                        onerror="this.onerror=null;this.src='{{ static_asset('assets/img/avatar-place.png') }}';">

                                    @else

                                    {{-- Admin/AIZ avatar: Upload ID --}}
                                    <img
                                        src="{{ uploaded_asset($avatar) }}"
                                        height="80"
                                        width="80"
                                        alt="{{ $ticketreply->user->name }}"
                                        onerror="this.onerror=null;this.src='{{ static_asset('assets/img/avatar-place.png') }}';">

                                    @endif

                                    @else

                                    <img
                                        src="{{ static_asset('assets/img/avatar-place.png') }}"
                                        height="80"
                                        width="80"
                                        alt="{{ $ticketreply->user->name ?? 'User' }}">

                                    @endif

                                </span>
                            </a>
                            <div class="media-body">
                                <div class="">
                                    <span class="text-bold h6">{{ $ticketreply->user->name }}</span>
                                    <p class="text-muted text-sm fs-11">{{ $ticketreply->created_at }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="">
                            @php echo $ticketreply->reply; @endphp

                            <div class="mt-3">

                                @if ($ticketreply->files)

                                @php
                                $rawFiles = $ticketreply->files;
                                $files = json_decode($rawFiles, true);

                                // New format: JSON array
                                if (!is_array($files)) {
                                // Old AIZ format: comma separated Upload IDs
                                $files = array_filter(explode(',', $rawFiles));
                                }
                                @endphp

                                @foreach ($files as $file)

                                @php
                                $file = trim($file);


                                if (is_string($file) && str_starts_with($file, 'uploads/')) {

                                $file_url = asset('public/' . $file);
                                $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));

                                if (in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
                                $is_image = true;
                                } else {
                                $is_image = false;
                                }

                                } else {

                                $file_detail = \App\Models\Upload::where('id', $file)->first();

                                if (!$file_detail) {
                                continue;
                                }

                                $file_url = uploaded_asset($file);
                                $extension = strtolower($file_detail->extension);
                                $is_image = in_array($extension, [
                                'jpg',
                                'jpeg',
                                'png',
                                'webp',
                                'gif'
                                ]);
                                }
                                @endphp


                                @if ($is_image)

                                <div class="mt-3 mb-3">
                                    <a href="{{ $file_url }}" target="_blank">
                                        <!-- <img
                                            src="{{ $file_url }}"
                                            alt="Attachment"
                                            class="img-thumbnail"
                                            style="max-width:400px; max-height:400px; width:auto; height:auto;"> -->
                                        <img
                                            src="{{ $file_url }}"
                                            alt="Attachment"
                                            class="img-thumbnail ticket-attachment-image">

                                    </a>
                                </div>
                                @else

                                <div class="mb-2">
                                    <a
                                        href="{{ $file_url }}"
                                        target="_blank"
                                        download
                                        class="badge badge-lg badge-inline badge-light">
                                        <i class="las la-paperclip mr-2"></i>
                                        Attachment
                                    </a>
                                </div>

                                @endif

                                @endforeach

                                @endif

                            </div>

                        </div>
                    </li>
                    @endforeach
                    <li class="list-group-item px-0">
                        <div class="media">
                            <a class="media-left" href="#">
                                @if ($ticket->user->avatar_original != null)
                                <!--<span class="avatar avatar-sm m-3"><img src="{{ uploaded_asset($ticket->user->avatar_original) }}"></span>-->
                                <span class="avatar avatar-sm m-3"> <img style=""
                                        src="{{ asset('public/' . $ticket->user->avatar_original) }}"
                                        height="80" width="80"
                                        onerror="this.onerror=null;this.src='{{ static_asset('assets/img/avatar-place.png') }}';">
                                </span>
                                @else
                                <span class="avatar avatar-sm m-3"><img
                                        src="{{ static_asset('assets/img/avatar-place.png') }}"></span>
                                @endif
                            </a>
                            <div class="media-body">
                                <div class="comment-header">
                                    <span class="text-bold h6 text-muted">{{ $ticket->user->name }}</span>
                                    <p class="text-muted text-sm fs-11">{{ $ticket->created_at }}</p>
                                </div>
                            </div>
                        </div>
                        {{-- <div>
                            @php echo $ticket->details; @endphp
                            <br>
                            @foreach (explode(',', $ticket->files) as $key => $file)
                                @php $file_detail = \App\Models\Upload::where('id', $file)->first(); @endphp
                                @if ($file_detail != null)
                                    <a href="{{ uploaded_asset($file) }}" download="" class="badge badge-lg badge-inline badge-light mb-1">
                        <i class="las la-download text-muted">{{ $file_detail->file_original_name.'.'.$file_detail->extension }}</i>
                        </a>
                        <br>
                        @endif
                        @endforeach
            </div> --}}
            <div>
                @php echo $ticket->details; @endphp

                @if ($ticket->files)

                @php
                $files = json_decode($ticket->files, true);
                @endphp

                @if (is_array($files))
                @foreach ($files as $file)
                @php
                $file = trim($file);
                $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));

                // File is physically inside public/uploads/...
                $file_url = asset('public/' . $file);
                @endphp

                @if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp']))
                <div class="mt-3 mb-3">
                    <a href="{{ $file_url }}" target="_blank">
                        <!-- <img src="{{ $file_url }}" alt="{{ basename($file) }}"
                            class="img-thumbnail"
                            style="max-width:400px; max-height:400px; width:auto; height:auto;"> -->
                        <img
                            src="{{ $file_url }}"
                            alt="{{ basename($file) }}"
                            class="img-thumbnail ticket-attachment-image">
                    </a>
                </div>
                @else
                <div class="mt-2 mb-2">
                    <a href="{{ $file_url }}" target="_blank" download
                        class="badge badge-lg badge-inline badge-light">
                        <i class="las la-paperclip mr-2"></i>
                        {{ basename($file) }}
                    </a>
                </div>
                @endif
                @endforeach
                @endif

                @endif

            </div>

            </li>
            </ul>
        </div>
    </div>
</div>
</div>

@endsection

@section('script')
<script type="text/javascript">
    function submit_reply(status) {
        $('input[name=status]').val(status);
        if ($('textarea[name=reply]').val().length > 0) {
            $('#ticket-reply-form').submit();
        }
    }
</script>
@endsection