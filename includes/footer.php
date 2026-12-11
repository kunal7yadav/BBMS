        </main>
    </div>
</div>

<script>
(function () {
    const sidebar = document.getElementById('app-sidebar');
    const collapseBtn = document.getElementById('sidebar-collapse-btn');
    const mobileMenuBtn = document.getElementById('mobile-menu-btn');
    const backdrop = document.getElementById('sidebar-backdrop');
    const sidebarLabels = document.querySelectorAll('.sidebar-label');
    const pageContent = document.getElementById('page-content');

    document.querySelectorAll('a.nav-transition').forEach(function (link) {
        link.addEventListener('click', function (e) {
            const href = link.getAttribute('href');
            if (!href || href === '#' || link.getAttribute('aria-current') === 'page') return;
            if (pageContent && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                e.preventDefault();
                pageContent.classList.add('page-exit');
                setTimeout(function () {
                    window.location.href = href;
                }, 150);
            }
        });
    });

    if (collapseBtn && sidebar) {
        collapseBtn.addEventListener('click', function () {
            const isCollapsed = sidebar.classList.toggle('w-[72px]');
            sidebar.classList.toggle('w-[260px]', !isCollapsed);
            sidebarLabels.forEach(function (el) {
                el.classList.toggle('hidden', isCollapsed);
            });
        });
    }

    function toggleMobileDrawer(open) {
        if (!sidebar || !backdrop) return;
        sidebar.classList.toggle('-translate-x-full', !open);
        backdrop.classList.toggle('hidden', !open);
    }

    if (mobileMenuBtn) {
        mobileMenuBtn.addEventListener('click', function () {
            toggleMobileDrawer(true);
        });
    }
    if (backdrop) {
        backdrop.addEventListener('click', function () {
            toggleMobileDrawer(false);
        });
    }

    const notifBtn = document.getElementById('notification-btn');
    const notifDropdown = document.getElementById('notification-dropdown');
    if (notifBtn && notifDropdown) {
        notifBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            const isHidden = notifDropdown.classList.toggle('hidden');
            notifBtn.setAttribute('aria-expanded', String(!isHidden));
        });
        document.addEventListener('click', function (e) {
            if (!notifDropdown.classList.contains('hidden') && !notifDropdown.contains(e.target) && !notifBtn.contains(e.target)) {
                notifDropdown.classList.add('hidden');
                notifBtn.setAttribute('aria-expanded', 'false');
            }
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !notifDropdown.classList.contains('hidden')) {
                notifDropdown.classList.add('hidden');
                notifBtn.setAttribute('aria-expanded', 'false');
            }
        });
    }
})();
</script>
</body>
</html>
