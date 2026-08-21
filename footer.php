        <nav class="bottom-nav" aria-label="Primary">
            <a href="dashboard.php" class="<?= basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : '' ?>"><i class="fa-solid fa-gauge-high"></i>Home</a>
            <a href="students.php" class="<?= basename($_SERVER['PHP_SELF']) === 'students.php' ? 'active' : '' ?>"><i class="fa-solid fa-user-graduate"></i>Students</a>
            <a href="assessment.php" class="<?= basename($_SERVER['PHP_SELF']) === 'assessment.php' ? 'active' : '' ?>"><i class="fa-solid fa-file-pen"></i>Results</a>
            <a href="parent_portal.php" class="<?= basename($_SERVER['PHP_SELF']) === 'parent_portal.php' ? 'active' : '' ?>"><i class="fa-solid fa-user-group"></i>Child</a>
            <button type="button" class="bottom-menu-btn" id="bottomMenu"><i class="fa-solid fa-bars"></i>Menu</button>
        </nav>
    </main>
    <script>
        (function () {
            var dropdown = document.getElementById('menuDropdown');
            if (!dropdown) return;
            var toggles = document.querySelectorAll('[data-menu-toggle]');
            for (var i = 0; i < toggles.length; i++) {
                toggles[i].addEventListener('click', function (e) {
                    e.stopPropagation();
                    var open = dropdown.classList.toggle('open');
                    dropdown.setAttribute('aria-expanded', open ? 'true' : 'false');
                });
            }
            document.addEventListener('click', function (e) {
                if (dropdown.classList.contains('open') &&
                    !dropdown.contains(e.target) &&
                    !(e.target.closest && e.target.closest('[data-menu-toggle]'))) {
                    dropdown.classList.remove('open');
                    dropdown.setAttribute('aria-expanded', 'false');
                }
            });
            var links = dropdown.querySelectorAll('a');
            for (var j = 0; j < links.length; j++) {
                links[j].addEventListener('click', function () {
                    dropdown.classList.remove('open');
                    dropdown.setAttribute('aria-expanded', 'false');
                });
            }
        })();
    </script>
</div>
<footer style="text-align: center; padding: 24px; color: #64748b; font-size: 14px;">
    <hr style="border: none; border-top: 1px solid #e2e8f0; margin-bottom: 16px;">
    Developed by DE-GRAFT QUAYSON
</footer>
</body>
</html>
