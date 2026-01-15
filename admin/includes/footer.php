        </div> <!-- End Page Content Wrapper -->
    </main> <!-- End Main Content -->
</div> <!-- End Admin Wrapper -->

<!-- Admin Main JS -->
<script src="../assets/js/admin-main.js"></script>

<script>
    // Responsive Toggle Button Visibility
    const toggleBtn = document.getElementById('sidebar-toggle');
    if (window.innerWidth <= 992) {
        if(toggleBtn) toggleBtn.style.display = 'block';
    }
    window.addEventListener('resize', () => {
         if (window.innerWidth <= 992) {
            if(toggleBtn) toggleBtn.style.display = 'block';
        } else {
            if(toggleBtn) toggleBtn.style.display = 'none';
        }
    });
</script>

</body>
</html>
