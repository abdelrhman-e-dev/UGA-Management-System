@extends('director.layout')

@section('title', 'إضافة لاعب | UGA Management System')
@section('description', 'إضافة لاعب جديد إلى دليل اللاعبين.')

@push('styles')
    @include('staff.players.partials.styles')
@endpush

@section('body')
    <div class="page">
        <header class="topbar">
            <div>
                <x-brand />
                <h1>إضافة لاعب</h1>
                <p class="muted" style="margin: 6px 0 0;">أدخل بيانات اللاعب وإسناده إلى الفريق والمجموعة التدريبية.</p>
            </div>
            <div class="topbar-actions">
                @include('director.partials.theme-switcher')
            </div>
        </header>

        <form method="POST" action="{{ route('staff.players.store') }}" class="card staff-form-card">
            @csrf

            <div class="staff-form-grid">
                <div class="staff-field full">
                    <label for="full_name">اسم اللاعب <span class="required-mark" aria-hidden="true">*</span></label>
                    <input
                        id="full_name"
                        name="full_name"
                        type="text"
                        value="{{ old('full_name') }}"
                        maxlength="255"
                        required
                        autocomplete="off"
                    >
                    @error('full_name')
                        <p class="staff-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="staff-field">
                    <label for="phone">هاتف اللاعب</label>
                    <input
                        id="phone"
                        name="phone"
                        type="tel"
                        value="{{ old('phone') }}"
                        maxlength="20"
                        autocomplete="off"
                    >
                    @error('phone')
                        <p class="staff-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="staff-field">
                    <label for="status">الحالة <span class="required-mark" aria-hidden="true">*</span></label>
                    <select id="status" name="status" required>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected(old('status', $defaultStatus) === $status->value)>
                                {{ $status->getLabel() }}
                            </option>
                        @endforeach
                    </select>
                    @error('status')
                        <p class="staff-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="staff-field">
                    <label for="guardian_phone">هاتف ولي الأمر <span class="required-mark" aria-hidden="true">*</span></label>
                    <input
                        id="guardian_phone"
                        name="guardian_phone"
                        type="tel"
                        value="{{ old('guardian_phone') }}"
                        maxlength="20"
                        required
                        autocomplete="off"
                    >
                    @error('guardian_phone')
                        <p class="staff-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="staff-field">
                    <label for="guardian_phone_2">هاتف ولي الأمر 2</label>
                    <input
                        id="guardian_phone_2"
                        name="guardian_phone_2"
                        type="tel"
                        value="{{ old('guardian_phone_2') }}"
                        maxlength="20"
                        autocomplete="off"
                    >
                    @error('guardian_phone_2')
                        <p class="staff-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="staff-field">
                    <label for="team_id">الفريق</label>
                    <select id="team_id" name="team_id">
                        <option value="">بدون فريق</option>
                        @foreach ($teams as $team)
                            <option value="{{ $team->id }}" @selected((string) old('team_id') === (string) $team->id)>
                                {{ $team->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('team_id')
                        <p class="staff-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="staff-field">
                    <label for="training_group_id">المجموعة التدريبية</label>
                    <select id="training_group_id" name="training_group_id">
                        <option value="">بدون مجموعة</option>
                        @foreach ($groups as $group)
                            <option
                                value="{{ $group->id }}"
                                data-team-id="{{ $group->team_id }}"
                                @selected((string) old('training_group_id') === (string) $group->id)
                            >
                                {{ $group->name }}
                            </option>
                        @endforeach
                    </select>
                    <p class="helper">اختر الفريق أولًا ثم اختر المجموعة. عند إسناد مجموعة يتم إنشاء اشتراك الشهر الحالي تلقائياً.</p>
                    @error('training_group_id')
                        <p class="staff-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="staff-form-actions">
                <button type="submit">حفظ اللاعب</button>
                <a class="button-link secondary" href="{{ route('staff.players.index') }}">إلغاء</a>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const teamSelect = document.getElementById('team_id');
            const groupSelect = document.getElementById('training_group_id');

            if (!teamSelect || !groupSelect) {
                return;
            }

            const placeholder = groupSelect.querySelector('option[value=""]');
            const groupOptions = Array.from(groupSelect.querySelectorAll('option[data-team-id]'));

            const syncGroups = () => {
                const teamId = teamSelect.value;
                const currentGroup = groupSelect.value;
                let currentGroupIsValid = false;

                groupSelect.disabled = !teamId;

                if (placeholder) {
                    placeholder.textContent = teamId ? 'بدون مجموعة' : 'اختر الفريق أولاً';
                }

                groupOptions.forEach((option) => {
                    const visible = Boolean(teamId) && option.dataset.teamId === teamId;

                    option.hidden = !visible;
                    option.disabled = !visible;

                    if (visible && option.value === currentGroup) {
                        currentGroupIsValid = true;
                    }
                });

                if (!teamId || !currentGroupIsValid) {
                    groupSelect.value = '';
                }
            };

            teamSelect.addEventListener('change', syncGroups);
            syncGroups();
        })();
    </script>
@endpush
