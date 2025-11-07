/*
 * UDM Marketplace - Main JavaScript
 *
 * This file contains simple client-side interactions.
 */

console.log("UDM Marketplace script loaded.");

document.addEventListener('DOMContentLoaded', function() {
    
    // --- CUSTOM CONFIRM MODAL LOGIC ---
    const confirmModal = document.getElementById('confirmModal');
    const modalMessage = document.getElementById('confirmModalMessage');
    const modalConfirmBtn = document.getElementById('confirmModalConfirm');
    const modalCancelBtn = document.getElementById('confirmModalCancel');
    let confirmCallback = null;

    // Tiyaking may modal sa page bago mag-attach ng listeners
    if (confirmModal && modalMessage && modalConfirmBtn && modalCancelBtn) {
        function showConfirmModal(message, callback) {
            modalMessage.textContent = message;
            confirmCallback = callback;
            confirmModal.style.display = 'flex';
            setTimeout(() => confirmModal.classList.add('is-visible'), 10);
        }

        function hideConfirmModal() {
            confirmModal.classList.remove('is-visible');
            setTimeout(() => {
                confirmModal.style.display = 'none';
                confirmCallback = null;
            }, 200); // Wait for transition
        }

        modalConfirmBtn.addEventListener('click', function() {
            if (typeof confirmCallback === 'function') {
                confirmCallback();
            }
            hideConfirmModal();
        });

        modalCancelBtn.addEventListener('click', hideConfirmModal);
        
        // Isara ang modal kapag nag-click sa labas (sa backdrop)
        confirmModal.addEventListener('click', function(e) {
            if (e.target === confirmModal) {
                hideConfirmModal();
            }
        });

        // Intercept all clicks on links with data-confirm-message
        document.body.addEventListener('click', function(e) {
            const targetLink = e.target.closest('a[data-confirm-message]');
            if (targetLink) {
                e.preventDefault(); // Pigilan ang default link click
                const message = targetLink.getAttribute('data-confirm-message');
                showConfirmModal(message, function() {
                    // Ito ang callback function: ituloy ang link
                    window.location.href = targetLink.href;
                });
            }
        });

        // Intercept all form submissions with data-confirm-message
        document.body.addEventListener('submit', function(e) {
            const targetForm = e.target.closest('form[data-confirm-message]');
            if (targetForm) {
                e.preventDefault(); // Pigilan ang default form submit
                const message = targetForm.getAttribute('data-confirm-message');
                showConfirmModal(message, function() {
                    // Ito ang callback function: isubmit ang form
                    targetForm.submit();
                });
            }
        });
    }
    // --- END CUSTOM CONFIRM MODAL LOGIC ---


    // Add any other simple JS enhancements here
    // For example, a "preview image on upload"
    
    const itemImageInput = document.getElementById('item_image');
    if (itemImageInput) {
        itemImageInput.addEventListener('change', function() {
            const preview = document.querySelector('img[alt="Current Image"]');
            if (preview && this.files && this.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                }
                reader.readAsDataURL(this.files[0]);
            }
        });
    }

    // ADDED: Main navigation toggle for mobile
    const navToggleBtn = document.getElementById('nav-toggle-btn');
    const navLinksMenu = document.getElementById('nav-links-menu');

    if (navToggleBtn && navLinksMenu) {
        navToggleBtn.addEventListener('click', function() {
            navLinksMenu.classList.toggle('is-open');
            navToggleBtn.classList.toggle('is-open');
        });
    }

});