</main> 
</div> 
</div> 

<footer class="footer mt-auto py-4 border-top" style="background-color: #DDF6D2; border-color: #CAE8BD !important;">
    <div class="container-fluid text-center">
        <span class="fw-medium" style="color: #4a6344;">
            © 2026 Portal JN Akademik. 
        </span>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    $(document).ready(function () {
        // Toggle Sidebar untuk Mobile
        $('#sidebarCollapse').on('click', function () {
            $('#sidebar').toggleClass('active');
        });

        const currentLocation = location.pathname.split("/").slice(-1)[0];
        const menuItems = document.querySelectorAll('.nav-link');
        
        menuItems.forEach(item => {
            if (item.getAttribute('href') === currentLocation) {
                item.classList.add('active');
                item.style.backgroundColor = "#B0DB9C";
                item.style.color = "#1a3c15";
                item.style.fontWeight = "600";
                item.style.borderRadius = "8px";
            }
        });

        // Auto-hide alert setelah 3 detik dengan transisi smooth
        setTimeout(function() {
            $(".alert").fadeOut('slow');
        }, 3000);
    });

    function confirmLogout() {
        Swal.fire({
            title: 'Apakah Anda yakin?',
            text: "Sesi Anda akan diakhiri!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#B0DB9C', 
            cancelButtonColor: '#ff7675',
            confirmButtonText: '<span style="color: #1a3c15">Ya, Logout!</span>',
            cancelButtonText: 'Batal',
            background: '#ECFAE5',
            borderRadius: '20px',
            customClass: {
                title: 'text-accent fw-bold',
                popup: 'shadow-lg'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = '../logout.php';
            }
        })
    }

    // Toggle Sidebar Native (Tambahan)
    document.addEventListener("DOMContentLoaded", function() {
        const sidebarCollapse = document.getElementById('sidebarCollapse');
        const sidebar = document.getElementById('sidebar');

        if (sidebarCollapse) {
            sidebarCollapse.addEventListener('click', function() {
                sidebar.classList.toggle('show');
            });
        }
    });
</script>

<script src="../assets/js/main.js"></script>

</body>
</html>