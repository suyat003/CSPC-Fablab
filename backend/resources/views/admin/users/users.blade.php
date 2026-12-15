@extends('layout.app')

@section('content')
    @php
        $roleAvatars = [
            'admin'    => ['bg' => '#0e2e45', 'color' => '#ffc508'],
            'staff'    => ['bg' => '#0d6efd', 'color' => '#ffffff'],
            'customer' => ['bg' => '#198754', 'color' => '#ffffff'],
        ];
        $roleBadges = [
            'admin'    => ['bg' => 'rgba(14,46,69,0.12)',   'color' => '#0e2e45', 'icon' => 'bi-shield-lock',   'label' => 'Administrator'],
            'staff'    => ['bg' => 'rgba(13,110,253,0.12)', 'color' => '#0d6efd', 'icon' => 'bi-person-badge',  'label' => 'Staff'],
            'customer' => ['bg' => 'rgba(25,135,84,0.12)',  'color' => '#198754', 'icon' => 'bi-person',        'label' => 'Customer'],
        ];
        $roleActionLabels = [
            'admin'    => 'Administrator',
            'staff'    => 'Staff Member',
            'customer' => 'Customer',
        ];
        // What each role can do, said where a role is given (Add and Change Role).
        $roleHints = [
            'customer' => 'Shops, customizes and orders. Sees only their own orders.',
            'staff'    => 'Production, stock and purchase orders. Cannot approve orders or manage users.',
            'admin'    => 'Everything: approving orders, prices, reports, and this Users page.',
        ];
    @endphp

    <div class="d-flex vh-100" style="background-color: #f8f9fa; overflow: hidden;">
        <!-- Desktop Sidebar -->
        <aside class="d-none d-md-block border-end border-white border-opacity-10 shadow-sm position-fixed top-0 start-0 h-100"
            style="width: 280px; z-index: 1040;">
            @include('admin.partials.sidebar')
        </aside>

        <!-- Spacer for fixed sidebar -->
        <div class="d-none d-md-block sidebar-spacer flex-shrink-0" style="width: 280px;"></div>

        <!-- Mobile Sidebar (Offcanvas) -->
        <div class="offcanvas offcanvas-start border-0" tabindex="-1" id="adminSidebarOffcanvas"
            aria-labelledby="adminSidebarOffcanvasLabel" style="width: 280px; background-color: #0e2e45;">
            <div class="offcanvas-body p-0 overflow-hidden">
                @include('admin.partials.sidebar')
            </div>
        </div>

        <!-- Main Content -->
        <div class="flex-grow-1 d-flex flex-column" style="background-color: #f1f4f8; overflow: hidden;">
            <!-- Top Navbar -->
            <header class="flex-shrink-0 bg-white shadow-sm" style="z-index: 1042;">
                @include('admin.partials.navbar')
            </header>

            <!-- Page Content -->
            <main class="flex-grow-1 p-3 p-md-4" style="overflow-y: auto;">
                <div class="container-fluid">

                    <!-- Filters & Search -->
                    <div class="card border-0 shadow-sm rounded-4 mb-4">
                        <div class="card-body p-3">
                            <form id="userFilterForm" method="GET" action="{{ route('admin.users.index') }}"
                                class="row g-2 align-items-center">
                                <input type="hidden" name="per_page" value="{{ $perPage }}">

                                <!-- Search: inline on desktop; icon-triggered dropdown on mobile. -->
                                <div class="col-auto col-lg dropdown search-dd">
                                    <button type="button"
                                        class="btn btn-light rounded-2 d-lg-none search-toggle"
                                        data-bs-toggle="dropdown" data-bs-auto-close="outside"
                                        aria-expanded="false" title="Search">
                                        <i class="bi bi-search text-primary"></i>
                                    </button>
                                    <div class="dropdown-menu search-menu border-0 shadow p-2 p-lg-0">
                                        <div class="input-group">
                                            <span class="input-group-text bg-white border-end-0 rounded-start-2 ps-3">
                                                <i class="bi bi-search text-muted"></i>
                                            </span>
                                            <input type="text" name="search" value="{{ $search }}"
                                                class="form-control border-start-0 rounded-end-2 ps-0"
                                                placeholder="Search by name, email, or contact number...">
                                        </div>
                                    </div>
                                </div>

                                <!-- Filters: inline on desktop, funnel dropdown on mobile. -->
                                <div class="col-auto dropdown filter-dd">
                                    <button type="button"
                                        class="btn btn-light rounded-2 d-lg-none filter-toggle"
                                        data-bs-toggle="dropdown" data-bs-auto-close="outside"
                                        aria-expanded="false" title="Filters">
                                        <i class="bi bi-funnel text-primary"></i>
                                    </button>
                                    <div class="dropdown-menu filter-menu border-0 shadow p-2 p-lg-0">
                                        <div class="d-flex flex-column flex-lg-row gap-2">
                                            <select name="role" class="form-select rounded-2 w-100"
                                                onchange="document.getElementById('userFilterForm').submit()">
                                                <option value="">All Roles</option>
                                                @foreach(['admin' => 'Admins', 'staff' => 'Staff', 'customer' => 'Customers'] as $value => $label)
                                                    <option value="{{ $value }}" {{ $role === $value ? 'selected' : '' }}>
                                                        {{ $label }}@isset($roleCounts[$value]) ({{ $roleCounts[$value] }})@endisset
                                                    </option>
                                                @endforeach
                                            </select>
                                            <select name="status" class="form-select rounded-2 w-100"
                                                onchange="document.getElementById('userFilterForm').submit()">
                                                <option value="">Any Status</option>
                                                <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Active</option>
                                                <option value="disabled" {{ $status === 'disabled' ? 'selected' : '' }}>Disabled</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-auto d-flex gap-2">
                                    <a href="{{ route('admin.users.index') }}"
                                        class="btn btn-light rounded-2 flex-shrink-0" data-bs-toggle="tooltip"
                                        title="Reset filters">
                                        <i class="bi bi-arrow-clockwise text-primary"></i>
                                    </a>
                                    <button type="submit"
                                        class="btn btn-primary d-flex align-items-center justify-content-center gap-2 rounded-2 px-3"
                                        title="Search">
                                        <i class="bi bi-search small"></i>
                                        <span class="small fw-bold d-none d-lg-inline">Search</span>
                                    </button>
                                    <button type="button"
                                        class="btn btn-primary d-flex align-items-center justify-content-center gap-2 rounded-2 px-3"
                                        data-bs-toggle="modal" data-bs-target="#addUserModal" title="Add a staff or admin">
                                        <i class="bi bi-person-plus small"></i>
                                        <span class="small fw-bold d-none d-lg-inline">Add User</span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Users Table -->
                    <div class="card border-0 shadow-sm rounded-4 overflow-hidden data-table-card">
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead>
                                        <tr class="bg-primary bg-opacity-10">
                                            <th class="ps-4 py-3 text-primary small text-uppercase fw-bold border-0">
                                                Name</th>
                                            <th class="py-3 text-primary small text-uppercase fw-bold border-0">
                                                Role</th>
                                            <th class="py-3 text-primary small text-uppercase fw-bold border-0">
                                                Email</th>
                                            <th class="py-3 text-primary small text-uppercase fw-bold border-0">
                                                Contact</th>
                                            <th class="py-3 text-primary small text-uppercase fw-bold border-0">
                                                Joined</th>
                                            <th
                                                class="text-end pe-4 py-3 text-primary small text-uppercase fw-bold border-0">
                                                Action</th>
                                        </tr>
                                    </thead>
                                    <tbody class="border-top-0">
                                        @forelse($users as $user)
                                            @php
                                                $avatar = $roleAvatars[$user->role] ?? $roleAvatars['customer'];
                                                $badge  = $roleBadges[$user->role] ?? $roleBadges['customer'];
                                                $actionRole = $roleActionLabels[$user->role] ?? ucfirst($user->role);
                                            @endphp
                                            <tr>
                                                <td class="ps-4 py-3">
                                                    <div class="d-flex align-items-center gap-3">
                                                        <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold flex-shrink-0"
                                                            style="width: 40px; height: 40px; background-color: {{ $avatar['bg'] }}; color: {{ $avatar['color'] }};">
                                                            {{ strtoupper(substr($user->fullname, 0, 1)) }}
                                                        </div>
                                                        <div>
                                                            <h6 class="fw-bold text-dark mb-0">
                                                                {{ $user->fullname }}
                                                                @if (auth()->id() == $user->id)
                                                                    <span class="badge rounded-pill text-bg-light border fw-semibold ms-1">You</span>
                                                                @endif
                                                            </h6>
                                                            @if (! \App\Support\PhoneVerification::hasVerifiedChannel($user))
                                                                {{-- Added on this page and waiting for its owner's first
                                                                     Google sign-in, which verifies the email. --}}
                                                                <small class="text-muted"><i class="bi bi-hourglass-split me-1" style="font-size: 0.7rem;"></i>Not signed in yet</small>
                                                            @else
                                                                <small class="text-muted">
                                                                    <i class="bi bi-geo-alt-fill me-1"
                                                                        style="font-size: 0.7rem;"></i>{{ Str::limit($user->address ?? 'No address', 30) }}
                                                                </small>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="d-inline-flex align-items-center gap-1 px-2 py-1 rounded-pill small fw-semibold"
                                                        style="background-color: {{ $badge['bg'] }}; color: {{ $badge['color'] }};">
                                                        <i class="bi {{ $badge['icon'] }}" style="font-size: 0.7rem;"></i>{{ $badge['label'] }}
                                                    </span>
                                                </td>
                                                <td class="text-muted small">{{ $user->email }}</td>
                                                <td class="text-muted font-monospace small">
                                                    {{ $user->contact_number ?: '—' }}
                                                </td>
                                                <td class="text-muted small">
                                                    {{ $user->created_at->format('M d, Y') }}
                                                </td>
                                                <td class="text-end pe-4">
                                                    <div class="d-inline-flex flex-nowrap gap-2 text-nowrap">
                                                    {{-- Nobody changes their own role (Admin\UserController::updateRole). --}}
                                                    @if (auth()->id() != $user->id)
                                                        <button type="button"
                                                            class="btn btn-outline-primary btn-sm table-action-btn px-3 fw-bold shadow-sm"
                                                            data-bs-toggle="modal" data-bs-target="#roleModal"
                                                            data-user-name="{{ $user->fullname }}"
                                                            data-user-email="{{ $user->email }}"
                                                            data-current-role="{{ $user->role }}"
                                                            data-route="{{ route('admin.users.updateRole', $user->id) }}">
                                                            <i class="bi bi-person-gear me-1"></i>Role
                                                        </button>
                                                    @endif
                                                    @if($user->status === 'active')
                                                        <button type="button"
                                                            class="btn btn-outline-danger btn-sm table-action-btn px-3 fw-bold shadow-sm"
                                                            data-bs-toggle="modal" data-bs-target="#statusModal"
                                                            data-user-id="{{ $user->id }}"
                                                            data-user-name="{{ $user->fullname }}"
                                                            data-role="{{ $actionRole }}" data-status="disabled"
                                                            data-route="{{ route('admin.users.updateStatus', $user->id) }}">
                                                            <i class="bi bi-slash-circle me-1"></i>Disable
                                                        </button>
                                                    @else
                                                        <button type="button"
                                                            class="btn btn-outline-success btn-sm table-action-btn px-3 fw-bold shadow-sm"
                                                            data-bs-toggle="modal" data-bs-target="#statusModal"
                                                            data-user-id="{{ $user->id }}"
                                                            data-user-name="{{ $user->fullname }}"
                                                            data-role="{{ $actionRole }}" data-status="active"
                                                            data-route="{{ route('admin.users.updateStatus', $user->id) }}">
                                                            <i class="bi bi-check-circle me-1"></i>Enable
                                                        </button>
                                                    @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="text-center py-5 text-muted">
                                                    <i class="bi bi-people display-6 d-block mb-3 opacity-50"></i>
                                                    No users found.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>

                                <!-- Pagination sits INSIDE .table-responsive, so it
                                     rides the table's single horizontal scrollbar. -->
                                <div class="pagination-bar border-top d-flex justify-content-between align-items-center gap-2 p-3">
                                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                        <label for="perPageSelect" class="text-muted small mb-0">Rows per page:</label>
                                        <select id="perPageSelect" class="form-select form-select-sm rounded-pill w-auto"
                                            data-per-page="per_page">
                                            @foreach([10, 25, 50, 100] as $size)
                                                <option value="{{ $size }}" {{ $perPage == $size ? 'selected' : '' }}>{{ $size }}</option>
                                            @endforeach
                                        </select>
                                        <span class="text-muted small text-nowrap">
                                            Showing {{ $users->firstItem() ?? 0 }} to {{ $users->lastItem() ?? 0 }} of {{ $users->total() }} entries
                                        </span>
                                    </div>
                                    <nav class="flex-shrink-0">
                                        {{ $users->links() }}
                                    </nav>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </main>
        </div>
    </div>

    <!-- Include Status Modal -->
    @include('admin.users.components.modal-status')
    @include('admin.users.components.modal-add-user')
    @include('admin.users.components.modal-role')

    <style>
        /* ============================================
           Add User and Change Role modals (mirror the category modals)
           ============================================ */
        .user-form-modal .modal-content { border-radius: 18px; }
        .user-form-modal-header {
            background: linear-gradient(135deg, #05111a 0%, #0e2e45 100%);
            padding: 18px 24px;
            position: relative;
        }
        .user-form-modal-header::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(255, 197, 8, 0.3), transparent);
        }
        .user-form-eyebrow {
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: rgba(255, 197, 8, 0.85);
        }
        .user-form-eyebrow-divider { color: rgba(255, 255, 255, 0.2); font-weight: 300; }
        .user-form-close-btn {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.08);
            color: rgba(255, 255, 255, 0.85);
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            transition: all 0.2s ease;
        }
        .user-form-close-btn:hover {
            background: rgba(255, 197, 8, 0.12);
            color: #ffc508;
            border-color: rgba(255, 197, 8, 0.3);
        }
        .user-form-input {
            background-color: #f8f9fa !important;
            border: 1px solid transparent !important;
            border-radius: 10px !important;
            transition: all 0.2s ease;
            padding: 0.6rem 0.85rem;
        }
        .user-form-input:focus {
            background-color: #fff !important;
            border-color: #ffc508 !important;
            box-shadow: 0 0 0 3px rgba(255, 197, 8, 0.12) !important;
        }
        /* A role to pick: the whole card is the radio's label. */
        .user-role-option {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 12px 14px;
            border: 1px solid #e3e7ec;
            border-radius: 12px;
            cursor: pointer;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }
        .user-role-option .form-check-input { flex-shrink: 0; margin-top: 0.2rem !important; }
        .user-role-option:hover { border-color: #ffc508; }
        .user-role-option:has(input:checked) {
            border-color: #ffc508;
            background-color: rgba(255, 197, 8, 0.08);
        }
        .user-form-modal-footer {
            background-color: #fff;
            padding: 16px 24px;
            border-top: 1px solid rgba(0, 0, 0, 0.05);
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
        .user-form-btn-cancel {
            background-color: #f1f4f8;
            border: 1px solid #e9ecef;
            color: #6c757d;
            font-weight: 600;
        }
        .user-form-btn-cancel:hover {
            background-color: #e9ecef;
            color: #0e2e45;
        }
        .user-form-btn-save {
            background-color: #0e2e45;
            border: 1px solid #0e2e45;
            color: #fff;
            font-weight: 600;
            transition: all 0.2s ease;
        }
        .user-form-btn-save:hover {
            background-color: #ffc508;
            border-color: #ffc508;
            color: #0e2e45;
        }

        /* ============================================
           User Status Modal Theme (mirrors product delete)
           ============================================ */
        .user-status-modal-dialog { max-width: 420px; }
        .user-status-modal .modal-content { border-radius: 18px; }

        .user-status-modal-header {
            background: linear-gradient(135deg, #05111a 0%, #0e2e45 100%);
            padding: 28px 24px 20px;
            text-align: center;
            position: relative;
        }
        .user-status-modal-header::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, var(--accent-line, rgba(255, 197, 8, 0.3)), transparent);
        }
        .user-status-modal-icon {
            width: 56px;
            height: 56px;
            margin: 0 auto 14px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        .user-status-modal-icon.icon-disable {
            background: rgba(220, 53, 69, 0.15);
            border: 1px solid rgba(220, 53, 69, 0.3);
            color: #ff8088;
        }
        .user-status-modal-icon.icon-enable {
            background: rgba(25, 135, 84, 0.15);
            border: 1px solid rgba(25, 135, 84, 0.3);
            color: #4dd58a;
        }

        .user-status-modal-body { background-color: #fff; }

        .user-status-modal-footer {
            background-color: #fff;
            padding: 16px 24px 24px;
            display: flex;
            justify-content: center;
            gap: 10px;
            border-top: 1px solid rgba(0, 0, 0, 0.05);
        }

        .user-status-cancel-btn {
            background-color: #f1f4f8;
            border: 1px solid #e9ecef;
            color: #6c757d;
            transition: all 0.2s ease;
        }
        .user-status-cancel-btn:hover {
            background-color: #e9ecef;
            color: #0e2e45;
        }

        .user-status-confirm-btn-disable {
            background-color: #dc3545;
            border: 1px solid #dc3545;
            color: #fff;
            transition: all 0.2s ease;
        }
        .user-status-confirm-btn-disable:hover {
            background-color: #b02a37;
            border-color: #b02a37;
            color: #fff;
        }
        .user-status-confirm-btn-enable {
            background-color: #198754;
            border: 1px solid #198754;
            color: #fff;
            transition: all 0.2s ease;
        }
        .user-status-confirm-btn-enable:hover {
            background-color: #146c43;
            border-color: #146c43;
            color: #fff;
        }

        /* ============================================
           Mobile responsiveness ( < lg / 992px )
           See ResponsiveMobileNote.md
           ============================================ */
        @media (min-width: 992px) {
            .search-dd .dropdown-menu.search-menu,
            .filter-dd .dropdown-menu.filter-menu {
                position: static !important;
                display: block !important;
                float: none;
                width: 100%;
                margin: 0;
                padding: 0 !important;
                border: 0 !important;
                box-shadow: none !important;
                background: transparent;
            }
            /* keep the selects at their natural inline width on desktop */
            .filter-dd .filter-menu .form-select { width: auto !important; }
        }
        @media (max-width: 991.98px) {
            .search-dd .dropdown-menu.search-menu {
                width: min(82vw, 360px);
            }
            .filter-dd .dropdown-menu.filter-menu {
                width: min(82vw, 320px);
            }

            /* Edge-to-edge scrollable table; the pagination bar rides the
               table's single horizontal scroll so there's only ever one. */
            .data-table-card {
                margin-left: -0.75rem;
                margin-right: -0.75rem;
                border-radius: 0 !important;
            }
            .data-table-card .table {
                min-width: 900px;
            }
            .pagination-bar {
                flex-wrap: nowrap;
                min-width: 900px;
            }
            .pagination-bar .pagination {
                --bs-pagination-padding-x: 0.5rem;
                --bs-pagination-padding-y: 0.25rem;
                --bs-pagination-font-size: 0.8rem;
                margin-bottom: 0;
            }
            .data-table-card .table th,
            .data-table-card .table td {
                white-space: nowrap;
            }
            .data-table-card .table th:first-child,
            .data-table-card .table td:first-child {
                min-width: 220px;
            }

            /* Smaller modal type + spacing on phones. */
            .modal-title { font-size: 1rem; }
            .modal-body { font-size: 0.85rem; }
            .modal .form-label,
            .modal .form-control,
            .modal .form-select,
            .modal .input-group-text,
            .modal .btn,
            .modal small,
            .modal .small { font-size: 0.8rem; }
            .user-status-modal .modal-dialog {
                margin: 0.5rem;
            }
            .user-status-modal-header {
                padding: 20px 16px 16px;
            }
            .user-status-modal-footer {
                padding: 12px 16px 16px;
            }
        }

        /* Dark mode (partials/dark-theme): the rules above, for a dark page. */
        [data-bs-theme="dark"] .user-form-input { background-color: var(--fl-surface-2) !important; }
        [data-bs-theme="dark"] .user-form-input:focus { background-color: var(--fl-surface) !important; }
        [data-bs-theme="dark"] .user-role-option { border: 1px solid rgba(255, 255, 255, 0.1); }
        [data-bs-theme="dark"] .user-form-modal-footer { background-color: var(--fl-surface); border-top: 1px solid rgba(255, 255, 255, 0.1); }
        [data-bs-theme="dark"] .user-form-btn-cancel { background-color: var(--fl-surface-2); border: 1px solid rgba(255, 255, 255, 0.1); color: var(--fl-text-muted); }
        [data-bs-theme="dark"] .user-form-btn-cancel:hover { background-color: var(--fl-surface-3); color: #95c6e9; }
        [data-bs-theme="dark"] .user-status-modal-icon.icon-disable { border: 1px solid rgba(255, 255, 255, 0.1); }
        [data-bs-theme="dark"] .user-status-modal-icon.icon-enable { border: 1px solid rgba(255, 255, 255, 0.1); }
        [data-bs-theme="dark"] .user-status-modal-body { background-color: var(--fl-surface); }
        [data-bs-theme="dark"] .user-status-modal-footer { background-color: var(--fl-surface); border-top: 1px solid rgba(255, 255, 255, 0.1); }
        [data-bs-theme="dark"] .user-status-cancel-btn { background-color: var(--fl-surface-2); border: 1px solid rgba(255, 255, 255, 0.1); color: var(--fl-text-muted); }
        [data-bs-theme="dark"] .user-status-cancel-btn:hover { background-color: var(--fl-surface-3); color: #95c6e9; }
    </style>
@endsection
