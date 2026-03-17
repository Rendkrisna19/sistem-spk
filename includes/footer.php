<?php
// includes/footer.php
?>
    </div> <footer class="bg-white border-t border-gray-200 py-4 px-6 text-center text-sm text-gray-500 z-10 shrink-0 shadow-[0_-4px_6px_-1px_rgba(0,0,0,0.02)]">
        <p>&copy; <?= date('Y'); ?> <strong>Aplikasi SPK Siswa</strong>. Dibuat untuk kebutuhan akademik.</p>
    </footer>

</main> <script>
    const sidebar = document.getElementById('sidebar');
    const mobileMenuBtn = document.getElementById('mobile-menu-btn');
    const sidebarOverlay = document.getElementById('sidebar-overlay');

    // Fungsi buka tutup sidebar
    function toggleSidebar() {
        sidebar.classList.toggle('-translate-x-full');
        sidebarOverlay.classList.toggle('hidden');
    }

    // Event listeners
    mobileMenuBtn.addEventListener('click', toggleSidebar);
    sidebarOverlay.addEventListener('click', toggleSidebar); // Klik luar menu untuk menutup
</script>

</body>
</html>