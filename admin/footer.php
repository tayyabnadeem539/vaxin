        </main>

        <!-- Admin Footer -->
        <footer class="admin-footer">
            <div class="d-flex flex-wrap justify-content-between align-items-center w-100 gap-2">
                <div class="admin-footer-copy">
                    &copy; <?= date('Y') ?> <strong>VAXIN</strong> Clinical Healthcare Network &bull; National Immunization Administration Core.
                </div>
                <div class="d-flex align-items-center gap-3">
                    <span class="admin-footer-badge">
                        <i class="bi bi-shield-check text-teal me-1"></i> 256-Bit SSL Encrypted
                    </span>
                    <span class="admin-footer-badge">
                        <i class="bi bi-patch-check-fill text-teal me-1"></i> WHO Standard Compliant
                    </span>
                </div>
            </div>
        </footer>
    </div>
</div>

<!-- Bootstrap 5 Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- Admin Sidebar Mobile Toggle Handler -->
<script>
(function() {
    const toggleBtn = document.getElementById('adminSidebarToggle');
    const sidebar = document.getElementById('adminSidebar');
    const backdrop = document.getElementById('adminBackdrop');

    if (toggleBtn && sidebar && backdrop) {
        function openSidebar() {
            sidebar.classList.add('show');
            backdrop.classList.add('show');
            document.body.classList.add('sidebar-open');
        }

        function closeSidebar() {
            sidebar.classList.remove('show');
            backdrop.classList.remove('show');
            document.body.classList.remove('sidebar-open');
        }

        toggleBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            if (sidebar.classList.contains('show')) {
                closeSidebar();
            } else {
                openSidebar();
            }
        });

        backdrop.addEventListener('click', closeSidebar);

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && sidebar.classList.contains('show')) {
                closeSidebar();
            }
        });
    }
})();
</script>

</body>
</html>
