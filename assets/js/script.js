// Add these functions to your existing JavaScript

// Order form validation
function validateOrderForm() {
    const form = document.querySelector('.order-form');
    const whatsappInput = document.getElementById('whatsapp_number');
    
    form.addEventListener('submit', function(e) {
        // Validate WhatsApp number
        const whatsappRegex = /^[0-9]{10,15}$/;
        if (!whatsappRegex.test(whatsappInput.value.replace(/\D/g, ''))) {
            e.preventDefault();
            alert('Nomor WhatsApp tidak valid. Harap masukkan nomor yang benar (contoh: 628123456789)');
            whatsappInput.focus();
            return false;
        }
        
        // Format WhatsApp number
        whatsappInput.value = whatsappInput.value.replace(/\D/g, '');
        
        return true;
    });
}

// Format WhatsApp number input
function formatWhatsAppInput() {
    const whatsappInput = document.getElementById('whatsapp_number');
    
    whatsappInput.addEventListener('input', function(e) {
        let value = e.target.value.replace(/\D/g, '');
        
        // Add country code if not present
        if (value.startsWith('0')) {
            value = '62' + value.substring(1);
        } else if (!value.startsWith('62')) {
            value = '62' + value;
        }
        
        e.target.value = value;
    });
}

// Initialize order page functions
document.addEventListener('DOMContentLoaded', function() {
    if (document.querySelector('.order-form')) {
        validateOrderForm();
        formatWhatsAppInput();
    }
    
    // Auto-fill plan if coming from index.php
    const urlParams = new URLSearchParams(window.location.search);
    const plan = urlParams.get('plan');
    if (plan) {
        // You can add specific logic for each plan if needed
        console.log('Selected plan:', plan);
    }
});

// WhatsApp integration
function sendWhatsAppOrder(orderData) {
    const message = `Halo RakanashiStudio! Saya ingin order bot WhatsApp:%0A%0A` +
                   `📦 Paket: ${orderData.planName}%0A` +
                   `💰 Harga: Rp ${orderData.price}%0A` +
                   `👤 Nama: ${orderData.customerName}%0A` +
                   `📱 WhatsApp: ${orderData.whatsappNumber}%0A` +
                   `📧 Email: ${orderData.email}%0A` +
                   `🏢 Bisnis: ${orderData.businessType}%0A` +
                   `📝 Kebutuhan: ${orderData.requirements}%0A%0A` +
                   `Saya sudah mengisi form order di website.`;
    
    const whatsappUrl = `https://wa.me/6281234567890?text=${message}`;
    window.open(whatsappUrl, '_blank');
}

// Success page animation
function animateSuccessPage() {
    const successIcon = document.querySelector('.success-icon');
    if (successIcon) {
        successIcon.style.transform = 'scale(0)';
        setTimeout(() => {
            successIcon.style.transition = 'transform 0.6s ease-out';
            successIcon.style.transform = 'scale(1)';
        }, 100);
    }
}

// Call this on success page
if (window.location.pathname.includes('order_success')) {
    animateSuccessPage();
}