    <?php if (!isset($hide_nav) || !$hide_nav): ?>
          </main> <!-- /page-content -->
        </div> <!-- /app-main -->
      </div> <!-- /app-layout -->

      <script>
        // Sidebar Toggle Script
        document.addEventListener('DOMContentLoaded', function() {
          const sidebarToggle = document.getElementById('sidebarToggle');
          const sidebar = document.getElementById('appSidebar');
          if(sidebarToggle && sidebar) {
            sidebarToggle.addEventListener('click', () => {
              sidebar.classList.toggle('show');
            });
          }
        });
      </script>
    <?php else: ?>
      </main> <!-- /container-fluid p-0 -->
    <?php endif; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  </body>
</html>
