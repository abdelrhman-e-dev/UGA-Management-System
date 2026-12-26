@extends('director.layout')

@section('title', 'تعديل بيانات اللاعب | UGA Management System')
@section('description', 'تعديل اسم اللاعب أو رقم هاتف ولي الأمر.')

@push('styles')
    @include('staff.players.partials.styles')
@endpush

@section('body')
    <div class="page">
        <header class="topbar">
            <div>
                <x-brand />
                <h1>تعديل بيانات اللاعب</h1>
                <p class="muted" style="margin: 6px 0 0;">يمكن تعديل اسم اللاعب أو رقم هاتف ولي الأمر فقط.</p>
            </div>
            <div class="topbar-actions">
                @include('director.partials.theme-switcher')
            </div>
        </header>

        <form method="POST" action="{{ route('staff.players.update', $player) }}" class="card staff-form-card">
            @csrf
            @method('PUT')

            <div class="staff-form-grid">
                <div class="staff-field full">
                    <label for="full_name">اسم اللاعب <span class="required-mark" aria-hidden="true">*</span></label>
                    <input
                        id="full_name"
                        name="full_name"
                        type="text"
                        value="{{ old('full_name', $player->full_name) }}"
                        maxlength="255"
                        required
                        autocomplete="off"
                    >
                    @error('full_name')
                        <p class="staff-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="staff-field full">
                    <label for="guardian_phone">هاتف ولي الأمر <span class="required-mark" aria-hidden="true">*</span></label>
                    <input
                        id="guardian_phone"
                        name="guardian_phone"
                        type="tel"
                        value="{{ old('guardian_phone', $player->guardian_phone) }}"
                        maxlength="20"
                        required
                        autocomplete="off"
                    >
                    @error('guardian_phone')
                        <p class="staff-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="staff-form-actions">
                <button type="submit">حفظ التعديلات</button>
                <a class="button-link secondary" href="{{ route('staff.players.index') }}">إلغاء</a>
            </div>
        </form>
    </div>
@endsection
