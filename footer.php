</main>

<script>
    // Initialize Lucide icons
    lucide.createIcons();
    
    // Auto-dismiss alerts after 5 seconds if they have an auto-dismiss class
    document.addEventListener('DOMContentLoaded', () => {
        const alerts = document.querySelectorAll('.alert.auto-dismiss');
        alerts.forEach(alert => {
            setTimeout(() => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 200);
            }, 5000);
        });
    });
</script>
</body>
</html>
