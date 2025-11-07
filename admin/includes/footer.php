<!-- Admin page content ends here -->
            </div> <!-- end #admin-page-content -->
            
            <footer id="admin-footer">
                <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?> Admin Panel</p>
            </footer>
        </div> <!-- end #admin-main-content -->
    </div> <!-- end #admin-wrapper -->

    <!-- ==== CUSTOM CONFIRM MODAL (FOR ADMIN) ==== -->
    <div id="confirmModal" class="modal-backdrop" style="display: none;">
        <div class="modal-content">
            <h3 id="confirmModalTitle">Confirmation</h3>
            <p id="confirmModalMessage">Are you sure?</p>
            <div class="modal-actions">
                <button type="button" id="confirmModalCancel" class="btn btn-secondary">Cancel</button>
                <button type="button" id="confirmModalConfirm" class="btn btn-danger">Confirm</button>
            </div>
        </div>
    </div>
    <!-- ==== END CUSTOM CONFIRM MODAL ==== -->

    <!-- Link to the main JavaScript file -->
    <script src="<?php echo BASE_URL; ?>/assets/js/script.js"></script>
    <script src="<?php echo BASE_URL; ?>/assets/js/admin_script.js"></script> <!-- Admin-specific JS -->
</body>
</html>
<?php
// Close the database connection (if it's still open)
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}
?>