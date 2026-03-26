<?php
// includes/footer.php
$isAuth = isAuthenticated();
?>

<?php if ($isAuth): ?>
        </main><!-- /.main-content -->
    </div><!-- /.admin-layout -->
<?php endif; ?>

<footer style="background-color:#2c1a0e;padding:26px 0;margin-top:<?= $isAuth ? '0' : '60px' ?>;">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
            <p style="color:rgba(255,255,255,0.35);font-size:.78rem;margin:0;font-family:'Lato',Arial,sans-serif;">
                &copy; <?= date('Y') ?> Coffee Experience Assistant &mdash; Universidad de Cundinamarca
            </p>
            <div class="d-flex align-items-center gap-3">
                <span style="color:rgba(255,255,255,0.25);font-size:.75rem;">Ingenieria Electronica &bull; Fusagasuga</span>
                <span style="color:#D4A574;font-size:.8rem;">Hecho con &#9749;</span>
            </div>
        </div>
    </div>
</footer>

<!-- Bootstrap JS: local primero, luego CDN -->
<script>
(function(){
    var s = document.createElement('script');
    s.src = '<?= BASE_PATH ?>/assets/js/bootstrap.bundle.min.js';
    s.onerror = function(){
        var s2 = document.createElement('script');
        s2.src = 'https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js';
        document.body.appendChild(s2);
    };
    document.body.appendChild(s);
})();
</script>
<script src="<?= BASE_PATH ?>/assets/js/main.js"></script>

<?php if ($isAuth): ?>
<script>
// Resaltar link activo en sidebar
document.querySelectorAll('.nav-menu a').forEach(function(a) {
    var path = window.location.pathname;
    var href = a.getAttribute('href') || '';
    if (href && path.indexOf(href.replace(/.*\//, '')) !== -1) {
        a.classList.add('active');
    }
});

// Toggle sidebar movil
var sidebar  = document.getElementById('sidebar');
var toggle   = document.getElementById('sidebarToggle');
var overlay  = document.getElementById('sidebarOverlay');

if (toggle && sidebar) {
    toggle.addEventListener('click', function() {
        sidebar.classList.toggle('open');
        if (overlay) overlay.classList.toggle('active');
    });
}
if (overlay) {
    overlay.addEventListener('click', function() {
        sidebar.classList.remove('open');
        overlay.classList.remove('active');
    });
}
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && sidebar) {
        sidebar.classList.remove('open');
        if (overlay) overlay.classList.remove('active');
    }
});
window.addEventListener('resize', function() {
    if (window.innerWidth > 992 && sidebar) {
        sidebar.classList.remove('open');
        if (overlay) overlay.classList.remove('active');
    }
});
</script>
<?php endif; ?>
</body>
</html>