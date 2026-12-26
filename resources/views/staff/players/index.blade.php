@extends('director.layout')

@section('title', 'بيانات اللاعبين | UGA Management System')
@section('description', 'دليل عام لبيانات اللاعبين وأرقام أولياء الأمور.')

@push('styles')
    @include('staff.players.partials.styles')
@endpush

@section('body')
    <div class="page">
        <header class="topbar">
            <div>
                <x-brand />
                <h1>بيانات اللاعبين</h1>
                <p class="muted" style="margin: 6px 0 0;">دليل بيانات اللاعبين وأرقام أولياء الأمور.</p>
            </div>
            <div class="topbar-actions">
                <a class="button-link" href="{{ route('staff.players.create') }}">إضافة لاعب</a>
                @include('director.partials.theme-switcher')
            </div>
        </header>

        @if (session('status'))
            <div class="staff-flash" role="status">{{ session('status') }}</div>
        @endif

        <form method="GET" action="{{ route('staff.players.index') }}" class="card filters staff-filters">
            <div class="staff-filters-grid">
                <div class="staff-search">
                    <label for="q">البحث بالاسم أو الفريق</label>
                    <input
                        id="q"
                        name="q"
                        type="search"
                        value="{{ $filters['q'] }}"
                        placeholder="اكتب اسم اللاعب أو الفريق"
                        maxlength="100"
                        autocomplete="off"
                    >
                </div>

                <div>
                    <label for="team">الفريق</label>
                    <select id="team" name="team">
                        <option value="">كل الفرق</option>
                        @foreach ($teams as $team)
                            <option value="{{ $team->id }}" @selected((int) $filters['team'] === (int) $team->id)>
                                {{ $team->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="staff-filter-actions">
                    <button type="submit">بحث</button>
                    @if ($filters['q'] !== '' || $filters['team'] !== null)
                        <a class="reset-link" href="{{ route('staff.players.index') }}">إعادة تعيين</a>
                    @endif
                </div>
            </div>
        </form>

        <div class="card staff-table-card">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">اسم اللاعب</th>
                            <th scope="col">الفريق</th>
                            <th scope="col">هاتف ولي الأمر</th>
                            <th scope="col">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($players as $player)
                            <tr>
                                <td>{{ $player['name'] }}</td>
                                <td>{{ $player['team'] ?? '—' }}</td>
                                <td class="phone-cell" dir="ltr">{{ $player['guardian_phone'] ?? '—' }}</td>
                                <td class="staff-actions-cell">
                                    <a class="button-link secondary small" href="{{ route('staff.players.edit', $player['id']) }}">تعديل</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="empty-state">لا توجد نتائج مطابقة.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $players->links('staff.players.pagination') }}
        </div>
    </div>
@endsection
