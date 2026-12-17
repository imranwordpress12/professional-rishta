@extends('layouts.admin')

@section('title', 'Contact Settings')

@section('content')
<h2 class="fw-bold mb-4">Contact Settings</h2>
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body">
        <form method="POST" action="{{ route('admin.settings.update') }}">
            @csrf @method('PUT')
            <div class="mb-3">
                <label class="form-label">Admin WhatsApp Number</label>
                <input type="text" name="admin_whatsapp_number" value="{{ $adminWhatsapp }}" class="form-control" maxlength="20">
            </div>
            <div class="mb-3">
                <label class="form-label">Admin Contact Email</label>
                <input type="email" name="admin_contact_email" value="{{ $adminEmail }}" class="form-control" maxlength="255">
            </div>
            <button type="submit" class="btn btn-brand">Save Contact Settings</button>
        </form>
    </div>
</div>
@endsection
