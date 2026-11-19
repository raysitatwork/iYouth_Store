<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\ProfileUpdateRequest;
use App\Models\User;

class ProfileUpdateRequestController extends Controller
{
    public function __construct()
    {
        // Staff Permission Check
        $this->middleware('permission:view_profile_update_request')
            ->only(['index', 'details']);

        $this->middleware('permission:approve_profile_update_request')
            ->only('approve');

        $this->middleware('permission:reject_profile_update_request')
            ->only('reject');

        $this->middleware('permission:delete_profile_update_request')
            ->only('delete');
    }

    public function index(Request $request)
    {
        $district_id = $request->district_id ?? null;
        $block_id = $request->block_id ?? null;
        $sub_district_id = $request->sub_district_id ?? null;

        $requests = ProfileUpdateRequest::with('user')
            ->has('user');

        if (
            $district_id != null ||
            $block_id != null ||
            $sub_district_id != null
        ) {

            $user_ids = User::where('user_type', 'seller');

            if ($district_id != null) {
                $user_ids->where('district', $district_id);
            }

            if ($block_id != null) {
                $user_ids->where('block', $block_id);
            }

            if ($sub_district_id != null) {
                $user_ids->where('sub_district', $sub_district_id);
            }

            $requests->whereIn('user_id', $user_ids->pluck('id'));
        }

        $requests = $requests
            ->latest()
            ->paginate(10);

        return view(
            'backend.profile_update.index',
            compact(
                'requests',
                'district_id',
                'block_id',
                'sub_district_id'
            )
        );
    }

    public function details($id)
    {
        $request = ProfileUpdateRequest::with('user')
            ->findOrFail($id);

        return response()->json([
            'request' => $request
        ]);
    }

    public function store(Request $request)
    {
        $pending = ProfileUpdateRequest::where('user_id', Auth::id())
            ->where('status', 'pending')
            ->exists();

        if ($pending) {
            return back()->with(
                'error',
                'Pending request already exists'
            );
        }

        $request->validate([
            'name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'new_password' => 'nullable|string|min:6|same:confirm_password'
        ]);

        $data = [];

        if ($request->filled('name')) {
            $data['name'] = $request->name;
        }

        if ($request->filled('phone')) {
            $data['phone'] = $request->phone;
        }

        if ($request->filled('photo')) {
            $data['avatar_original'] = $request->photo;
        }

        if ($request->filled('new_password')) {
            $data['password'] = bcrypt($request->new_password);
        }

        if (empty($data)) {
            return back()->with(
                'error',
                'Please update at least one field'
            );
        }

        ProfileUpdateRequest::create([
            'user_id' => Auth::id(),
            'requested_data' => $data,
            'status' => 'pending'
        ]);

        return back()->with(
            'success',
            'Profile update request sent to admin'
        );
    }

    public function approve($id)
    {
        $requestData = ProfileUpdateRequest::findOrFail($id);

        // Only pending requests can be approved
        if ($requestData->status !== 'pending') {
            return back()->with(
                'error',
                'This request has already been processed.'
            );
        }

        $user = User::findOrFail($requestData->user_id);

        // Only allow specific profile fields
        $allowedFields = [
            'name',
            'phone',
            'avatar_original',
            'password'
        ];

        // Use only saved request data
        $savedData = $requestData->requested_data ?? [];

        $updateData = array_intersect_key(
            $savedData,
            array_flip($allowedFields)
        );

        if (empty($updateData)) {
            return back()->with(
                'error',
                'No valid profile changes found.'
            );
        }

        DB::transaction(function () use (
            $user,
            $requestData,
            $updateData
        ) {

            $user->update($updateData);

            $requestData->update([
                'status' => 'approved',
                'approved_by' => auth()->id(),
                'approved_at' => now()
            ]);
        });

        return back()->with('success', 'Request Approved');
    }

    public function reject($id)
    {
        $requestData = ProfileUpdateRequest::findOrFail($id);

        // Only pending requests can be rejected
        if ($requestData->status !== 'pending') {
            return back()->with(
                'error',
                'This request has already been processed.'
            );
        }

        $requestData->update([
            'status' => 'rejected',
            'approved_by' => auth()->id(),
            'approved_at' => now()
        ]);

        return back()->with('success', 'Request Rejected');
    }

    public function delete($id)
    {
        $request = ProfileUpdateRequest::findOrFail($id);

        if ($request->status == 'pending') {
            return back()->with(
                'error',
                'Pending request cannot be deleted'
            );
        }

        $request->delete();

        return back()->with(
            'success',
            'Request deleted successfully'
        );
    }
}
