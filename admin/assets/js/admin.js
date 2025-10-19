// Admin Panel JavaScript

// Toggle sidebar on mobile
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    sidebar.classList.toggle('active');
}

// Close sidebar when clicking outside on mobile
document.addEventListener('click', function(e) {
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.querySelector('.sidebar-toggle');
    
    if (window.innerWidth <= 1024) {
        if (!sidebar.contains(e.target) && !sidebarToggle.contains(e.target)) {
            sidebar.classList.remove('active');
        }
    }
});

// Update badge counts
function updateBadgeCounts() {
    // This would typically fetch data from API
    // For now, we'll use static data or update via PHP
    console.log('Updating badge counts...');
}

// Confirm before deleting
function confirmDelete(message = 'Apakah Anda yakin ingin menghapus?') {
    return confirm(message);
}

// Filter orders by status
function filterOrders(status) {
    window.location.href = `orders.php?status=${status}`;
}

// Format dates
function formatDate(dateString) {
    const options = { 
        year: 'numeric', 
        month: 'short', 
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    };
    return new Date(dateString).toLocaleDateString('id-ID', options);
}

// Format currency
function formatCurrency(amount) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0
    }).format(amount);
}

// Initialize admin panel
document.addEventListener('DOMContentLoaded', function() {
    console.log('RakanashiStudio Admin Panel initialized');
    
    // Update all dates
    document.querySelectorAll('.date-format').forEach(element => {
        if (element.dataset.date) {
            element.textContent = formatDate(element.dataset.date);
        }
    });
    
    // Update all currencies
    document.querySelectorAll('.currency-format').forEach(element => {
        if (element.dataset.amount) {
            element.textContent = formatCurrency(parseInt(element.dataset.amount));
        }
    });
    
    // Add loading states to buttons
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function() {
            const submitBtn = this.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
            }
        });
    });
});

// Export functions for global use
window.admin = {
    toggleSidebar,
    confirmDelete,
    filterOrders,
    formatDate,
    formatCurrency
};