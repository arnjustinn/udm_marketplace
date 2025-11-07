/*
 * UDM Marketplace - Admin JavaScript
 *
 * This file contains JS for the admin panel.
 */

console.log("UDM Marketplace Admin script loaded.");

document.addEventListener('DOMContentLoaded', function() {
    
    // --- Sidebar Toggle Logic ---
    const sidebar = document.getElementById('admin-sidebar');
    const toggleBtn = document.getElementById('admin-sidebar-toggle-btn');
    const closeBtn = document.getElementById('admin-sidebar-close-btn');
    const backdrop = document.getElementById('admin-sidebar-backdrop');

    if (sidebar && toggleBtn && closeBtn && backdrop) {
        
        function openSidebar() {
            sidebar.classList.add('is-open');
            backdrop.classList.add('is-open');
        }

        function closeSidebar() {
            sidebar.classList.remove('is-open');
            backdrop.classList.remove('is-open');
        }
        
        toggleBtn.addEventListener('click', openSidebar);
        closeBtn.addEventListener('click', closeSidebar);
        backdrop.addEventListener('click', closeSidebar);
    }
    // --- End Sidebar Logic ---


    // Example: Add active class to sidebar link based on current page
    const currentLocation = window.location.href;
    const sidebarLinks = document.querySelectorAll('#admin-sidebar .sidebar-nav a');
    
    sidebarLinks.forEach(link => {
        if (link.href === currentLocation) {
            link.parentElement.classList.add('active');
            link.style.backgroundColor = '#34495e'; // Example active style
            link.style.borderLeftColor = 'var(--primary-color)';
        }
    });

});