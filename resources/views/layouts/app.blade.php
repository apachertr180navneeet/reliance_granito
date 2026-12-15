<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Reliance Granito | Export Documentation Management System (EDMS)' }}</title>
    
    <!-- Google Fonts: Plus Jakarta Sans & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Bootstrap 5.3.3 & Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Centralized EDMS Application Stylesheet -->
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v={{ time() }}">
    
    @stack('styles')
</head>
<body class="@yield('body-class')">
    <div class="app-container">
        <!-- Sidebar Navigation Drawer -->
        <aside class="app-sidebar" id="appSidebar">
            <div class="brand-section">
                <div class="brand-logo-icon">RG</div>
                <div class="brand-info">
                    <h1>Reliance Granito</h1>
                    <span>Export EDMS Enterprise</span>
                </div>
                <button type="button" class="btn-close ms-auto d-lg-none sidebar-close-btn" id="sidebarCloseBtn" aria-label="Close Sidebar"></button>
            </div>

            <nav class="sidebar-nav">
                <div class="nav-category">Main Operations</div>
                <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <i class="bi bi-speedometer2"></i>
                    <span>Dashboard & Tower</span>
                </a>
                <a href="{{ route('consignees.index') }}" class="nav-link {{ request()->routeIs('consignees.*') || request()->routeIs('consigners.*') ? 'active' : '' }}">
                    <i class="bi bi-building-up text-primary"></i>
                    <span>Consignees</span>
                    <span class="d-none">Consigners (Consignor)</span>
                </a>
                <a href="{{ route('pdf-editor.index') }}" class="nav-link {{ request()->routeIs('pdf-editor.*') ? 'active' : '' }}">
                    <i class="bi bi-file-earmark-diff text-primary"></i>
                    <span>PDF Visual Editor</span>
                </a>
                <a href="{{ route('invoices.index') }}" class="nav-link {{ request()->routeIs('invoices.*') && !request()->routeIs('invoices.settings') ? 'active' : '' }}">
                    <i class="bi bi-receipt-cutoff text-primary"></i>
                    <span>Commercial Invoices</span>
                </a>
                <a href="{{ route('invoices.settings') }}" class="nav-link {{ request()->routeIs('invoices.settings') ? 'active' : '' }}">
                    <i class="bi bi-sliders text-primary"></i>
                    <span>Invoice Settings</span>
                </a>
                <a href="{{ route('logout') }}" class="nav-link text-danger nav-link-signout">
                    <i class="bi bi-box-arrow-right text-danger"></i>
                    <span>Sign Out / Lock</span>
                </a>
            </nav>

            <div class="sidebar-footer">
                <div class="morbi-facility-status">
                    <div class="d-flex align-items-center gap-2">
                        <div class="status-dot-pulse"></div>
                        <div>
                            <div class="facility-status-title">Jodhpur Export Facility</div>
                            <div class="facility-status-sub">IEC: ABEFR3842G Verified</div>
                        </div>
                    </div>
                    <span class="facility-status-badge">Active</span>
                </div>
            </div>
        </aside>
        
        <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

        <!-- Main Workspace Area -->
        <div class="main-wrapper">
            <!-- Top Navigation Bar -->
            <header class="top-navbar">
                <div class="d-flex align-items-center gap-3">
                    <button class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Toggle Navigation">
                        <i class="bi bi-list fs-4"></i>
                    </button>
                    <div class="d-none d-md-flex align-items-center gap-2 top-facility-meta">
                        <i class="bi bi-building-gear text-primary"></i>
                        <span class="top-facility-title">Jodhpur Export Office & Facility</span>
                    </div>
                </div>

                <!-- Right Side: User Profile & Actions -->
                <div class="top-actions ms-auto d-flex align-items-center gap-3">

                    <div class="user-profile-badge" onclick="window.location.href='{{ route('logout') }}'" title="Click to Sign Out">
                        <div class="user-avatar" id="navUserAvatar">{{ auth()->user()->avatar ?? 'RP' }}</div>
                        <div class="user-details d-none d-sm-block">
                            <div class="user-name" id="navUserName">{{ auth()->user()->name ?? 'Rajesh B. Patel' }}</div>
                            <div class="user-role" id="navUserRole">{{ auth()->user()->role_title ?? 'Export Documentation Manager' }}</div>
                        </div>
                        <i class="bi bi-box-arrow-right text-danger ms-1 top-signout-icon" title="Sign Out"></i>
                    </div>
                </div>
            </header>

            <!-- Page Content -->
            @yield('content')

            <!-- Professional Clean Footer -->
            <footer class="app-footer">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 w-100">
                    <div class="d-flex align-items-center gap-2">
                        <span>&copy; {{ date('Y') }} <strong>Reliance Granito Private Limited</strong></span>
                        <span class="d-none d-md-inline">&bull; Export Documentation Management System (EDMS)</span>
                    </div>
                    <div class="text-muted small">
                        <span>Powered by <strong>Laravel 12 & MySQL</strong></span>
                    </div>
                </div>
            </footer>
        </div>
    </div>

    <!-- Global Toast Container for Notifications -->
    <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 11000;">
        <div id="globalToast" class="toast align-items-center text-white bg-dark border-0 shadow-lg" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body d-flex align-items-center gap-2">
                    <i class="bi bi-info-circle-fill text-warning fs-5" id="globalToastIcon"></i>
                    <span id="globalToastMessage">System message</span>
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JavaScript Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        // Setup CSRF header for all fetch requests
        window.csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        // Mobile Sidebar Toggle
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const sidebar = document.getElementById('appSidebar');
        const sidebarBackdrop = document.getElementById('sidebarBackdrop');
        const sidebarCloseBtn = document.getElementById('sidebarCloseBtn');

        function toggleSidebar() {
            sidebar?.classList.toggle('show');
            sidebar?.classList.toggle('open');
            sidebarBackdrop?.classList.toggle('show');
        }

        mobileMenuBtn?.addEventListener('click', toggleSidebar);
        sidebarBackdrop?.addEventListener('click', toggleSidebar);
        sidebarCloseBtn?.addEventListener('click', toggleSidebar);

        // SweetAlert2 Toast Mixin
        window.SwalToast = (typeof Swal !== 'undefined')
            ? Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                showCloseButton: true,
                timer: 3500,
                timerProgressBar: true,
                didOpen: (toast) => {
                    toast.addEventListener('mouseenter', Swal.stopTimer);
                    toast.addEventListener('mouseleave', Swal.resumeTimer);
                }
            })
            : null;

        // Global Toast Notification Helper (SweetAlert2 Toast with Bootstrap fallback)
        window.showToast = function(message, type = 'info') {
            const normalizedType = type === 'danger' ? 'error' : type;
            const iconMap = {
                success: 'success',
                error: 'error',
                warning: 'warning',
                info: 'info',
            };
            const icon = iconMap[normalizedType] || 'info';

            if (window.SwalToast) {
                window.SwalToast.fire({
                    icon: icon,
                    title: message,
                });
                return;
            }

            const toastEl = document.getElementById('globalToast');
            const msgEl = document.getElementById('globalToastMessage');
            const iconEl = document.getElementById('globalToastIcon');
            if (!toastEl || !msgEl) return;

            msgEl.textContent = message;

            if (icon === 'success') {
                iconEl.className = 'bi bi-check-circle-fill text-success fs-5';
            } else if (icon === 'error') {
                iconEl.className = 'bi bi-exclamation-octagon-fill text-danger fs-5';
            } else if (icon === 'warning') {
                iconEl.className = 'bi bi-exclamation-triangle-fill text-warning fs-5';
            } else {
                iconEl.className = 'bi bi-info-circle-fill text-primary fs-5';
            }

            const toast = new bootstrap.Toast(toastEl, { delay: 4000 });
            toast.show();
        };

        // Global SweetAlert2 Confirmation Dialog Helper
        window.confirmAction = async function(options = {}) {
            const title = options.title || 'Are you sure?';
            const text = options.text || '';
            const icon = options.icon || 'warning';
            const confirmButtonText = options.confirmButtonText || 'Yes, proceed';
            const cancelButtonText = options.cancelButtonText || 'Cancel';
            const confirmButtonColor = options.confirmButtonColor || (icon === 'warning' ? '#dc2626' : '#2563eb');

            if (typeof Swal === 'undefined') {
                return window.confirm(text || title);
            }

            const result = await Swal.fire({
                title: title,
                text: text,
                icon: icon,
                showCancelButton: true,
                confirmButtonColor: confirmButtonColor,
                cancelButtonColor: '#64748b',
                confirmButtonText: confirmButtonText,
                cancelButtonText: cancelButtonText,
                reverseButtons: true,
                focusCancel: true,
            });

            return Boolean(result.isConfirmed);
        };

        // Intercept any form with data-confirm attribute and show SweetAlert2 confirmation
        document.addEventListener('submit', function(e) {
            const form = e.target;
            if (!form || !form.matches('form[data-confirm]')) return;
            if (form.dataset.confirmed === 'true') {
                delete form.dataset.confirmed;
                return;
            }

            e.preventDefault();

            window.confirmAction({
                title: form.dataset.confirmTitle || 'Confirm Action',
                text: form.dataset.confirm,
                icon: form.dataset.confirmIcon || 'warning',
                confirmButtonText: form.dataset.confirmButton || 'Yes, delete it',
                cancelButtonText: form.dataset.cancelButton || 'Cancel',
                confirmButtonColor: form.dataset.confirmColor || '#dc2626',
            }).then((confirmed) => {
                if (confirmed) {
                    form.dataset.confirmed = 'true';
                    form.submit();
                }
            });
        });

        @if(session('success'))
            document.addEventListener('DOMContentLoaded', function() {
                showToast(@json(session('success')), 'success');
            });
        @endif
        @if(session('error'))
            document.addEventListener('DOMContentLoaded', function() {
                showToast(@json(session('error')), 'error');
            });
        @endif
        @if(session('warning'))
            document.addEventListener('DOMContentLoaded', function() {
                showToast(@json(session('warning')), 'warning');
            });
        @endif
        @if(session('info'))
            document.addEventListener('DOMContentLoaded', function() {
                showToast(@json(session('info')), 'info');
            });
        @endif
        @if($errors->any())
            document.addEventListener('DOMContentLoaded', function() {
                showToast(@json($errors->first()), 'error');
            });
        @endif
    </script>

    @stack('scripts')
</body>
</html>
