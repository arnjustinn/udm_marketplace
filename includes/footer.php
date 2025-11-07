<!-- Page content ends here -->
        </main>
        <footer id="footer">
            <div class="container">
                <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.</p>
                <p>BS Information Technology Students, Universidad de Manila</p>
            </div>
        </footer>
    </div> <!-- end #wrapper -->

    <!-- ==== CUSTOM CONFIRM MODAL ==== -->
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
</body>
</html>
<?php
// Close the database connection
if (isset($conn)) {
    $conn->close();
}
?>