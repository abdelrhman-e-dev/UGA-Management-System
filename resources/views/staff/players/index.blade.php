@extends('director.layout')

@section('title', 'بيانات اللاعبين | UGA Management System')
@section('description', 'دليل عام لبيانات اللاعبين وحالة سداد اشتراك الشهر الحالي.')

@push('styles')
    <style>
        .staff-filters-grid {
            display: grid;
            grid-template-columns: minmax(0, 2fr) minmax(0, 1fr) auto auto;
            gap: 12px;
            align-items: end;
        }

        .staff-filters label {
            margin: 0 0 6px;
            font-size: 13px;
        }

        .staff-filters input[type="search"],
        .staff-filters select {
            width: 100%;
            min-height: 44px;
            padding: 10px 12px;
            border: 1px solid var(--uga-border);
            border-radius: 8px;
            font: inherit;
            color: var(--uga-text);
            background: var(--uga-surface);
        }

        .staff-filters input[type="search"]:focus,
        .staff-filters select:focus {
            outline: 2px solid var(--uga-focus);
            border-color: var(--uga-primary);
        }

        .staff-checkbox {
            display: flex;
            align-items: center;
            min-height: 44px;
        }

        .staff-toggle {
            display: inline-flex !important;
            align-items: center;
            gap: 8px;
            margin: 0 !important;
            font-size: 13px;
            cursor: pointer;
            white-space: nowrap;
        }

        .staff-toggle input {
            width: 18px;
            height: 18px;
            margin: 0;
            accent-color: var(--uga-primary);
        }

        .staff-filter-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            min-height: 44px;
        }

        .staff-filter-actions button {
            min-height: 44px;
            padding: 10px 18px;
            white-space: nowrap;
        }

        .staff-table-card {
            padding: 0;
            overflow: hidden;
        }

        .staff-table-card td:first-child {
            font-weight: 600;
            white-space: normal;
        }

        .staff-table-card td:nth-child(2) {
            white-space: normal;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        .status-badge.paid {
            color: var(--uga-success);
            background: var(--uga-success-soft);
        }

        .status-badge.unpaid {
            color: var(--uga-danger);
            background: var(--uga-danger-soft);
        }

        .phone-cell {
            direction: ltr;
            text-align: right;
            font-variant-numeric: tabular-nums;
            unicode-bidi: isolate;
        }

        .empty-state {
            padding: 32px 12px !important;
            text-align: center !important;
            color: var(--uga-muted);
        }

        .staff-pagination {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            padding: 14px 18px;
            border-top: 1px solid var(--uga-border);
        }

        .staff-pagination-summary {
            color: var(--uga-muted);
            font-size: 13px;
        }

        .staff-pagination-links {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }

        .staff-pagination-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 36px;
            min-height: 36px;
            padding: 0 10px;
            border: 1px solid var(--uga-border);
            border-radius: 8px;
            background: var(--uga-surface);
            color: var(--uga-text);
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
        }

        a.staff-pagination-link:hover {
            background: var(--uga-primary-soft);
            color: var(--uga-primary);
        }

        .staff-pagination-link.is-active {
            border-color: var(--uga-primary);
            background: var(--uga-primary);
            color: var(--uga-on-primary);
        }

        .staff-pagination-link.is-disabled {
            opacity: 0.45;
            cursor: not-allowed;
        }

        .staff-pagination-ellipsis {
            padding: 0 4px;
            color: var(--uga-muted);
        }

        @media (max-width: 760px) {
            .staff-filters-grid {
                grid-template-columns: 1fr 1fr;
            }

            .staff-search {
                grid-column: 1 / -1;
            }

            .staff-checkbox {
                align-self: end;
            }

            .staff-filter-actions {
                grid-column: 1 / -1;
            }
        }

        @media (max-width: 520px) {
            .staff-filters-grid {
                grid-template-columns: 1fr;
            }

            .staff-search,
            .staff-filter-actions {
                grid-column: auto;
            }

            .staff-pagination {
                justify-content: center;
            }

            .staff-pagination-summary {
                width: 100%;
                text-align: center;
            }
        }

        @media print {
            .staff-table-card {
                border: 0;
            }

            .staff-table-card .table-wrap {
                overflow: visible;
            }

            .staff-table-card table {
                width: 100%;
            }
        }
    </style>
@endpush

@section('body')
    <div class="page">
        <header class="topbar">
            <div>
                <x-brand />
                <h1>بيانات اللاعبين</h1>
                <p class="muted" style="margin: 6px 0 0;">حالة سداد اشتراك {{ $monthLabel }} {{ $year }}.</p>
            </div>
            <div class="topbar-actions">
                @include('director.partials.theme-switcher')
            </div>
        </header>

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

                <div class="staff-checkbox">
                    <label class="staff-toggle" for="unpaid">
                        <input id="unpaid" type="checkbox" name="unpaid" value="1" @checked($filters['unpaid'])>
                        <span>غير مدفوع فقط</span>
                    </label>
                </div>

                <div class="staff-filter-actions">
                    <button type="submit">بحث</button>
                    @if ($filters['q'] !== '' || $filters['team'] !== null || $filters['unpaid'])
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
                            <th scope="col">حالة السداد</th>
                            <th scope="col">هاتف ولي الأمر</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($players as $player)
                            <tr>
                                <td>{{ $player['name'] }}</td>
                                <td>{{ $player['team'] ?? '—' }}</td>
                                <td>
                                    @if ($player['is_paid'])
                                        <span class="status-badge paid">مدفوع</span>
                                    @else
                                        <span class="status-badge unpaid">غير مدفوع</span>
                                    @endif
                                </td>
                                <td class="phone-cell" dir="ltr">{{ $player['guardian_phone'] ?? '—' }}</td>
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
