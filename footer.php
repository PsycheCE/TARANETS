<footer class="border-top py-4 mt-auto">
    <div class="container text-center">
        <div class="site-title mb-1" style="font-size: 1.15rem;">TARANETS</div>
        <div class="text-muted small">&copy; <?php echo date('Y'); ?> PICKLEBALL COURT &amp; OPEN PLAY HUB</div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    var btn = document.getElementById('themeToggleBtn');
    var root = document.documentElement;
    function syncIcon() {
        if (!btn) return;
        btn.innerHTML = root.classList.contains('dark') ? '&#9728;' : '&#9790;';
    }
    syncIcon();
    if (btn) {
        btn.addEventListener('click', function () {
            var next = root.classList.contains('dark') ? 'light' : 'dark';
            root.className = next;
            localStorage.setItem('taranets_theme', next);
            syncIcon();
        });
    }
})();
</script>
</body>
</html>
