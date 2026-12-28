</main>
      <footer class="footer no-print" id="slFooter">
        <span>&copy; <?php echo date('Y'); ?> SUNSET LUXE &middot; Smart Billing &amp; Inventory</span>
        <span>PHP Stage 1 (No Database) &middot; Ready for XAMPP htdocs</span>
      </footer>
    </div>
  </div>
  <script src="js/app.js"></script>
  <script>
    (function () {
      var mobBtn = document.getElementById('mobMenuBtn');
      var sidebar = document.getElementById('slSidebar');
      var overlay = document.getElementById('slOverlay');
      if (mobBtn && sidebar && overlay) {
        mobBtn.onclick = function () { sidebar.classList.add('open'); overlay.classList.add('open'); };
        overlay.onclick = function () { sidebar.classList.remove('open'); overlay.classList.remove('open'); };
      }
      var gs = document.getElementById('globalSearchInput');
      if (gs) {
        gs.addEventListener('keydown', function (e) {
          if (e.key === 'Enter' && gs.value.trim()) {
            window.location.href = 'products.php?q=' + encodeURIComponent(gs.value.trim());
          }
        });
      }
    })();
  </script>
</body>
</html>