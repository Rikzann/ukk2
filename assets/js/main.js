// MyBooks - Main JavaScript

// Modal
function openModal(id) {
    document.getElementById(id).classList.add('open');
}
function closeModal(id) {
    document.getElementById(id).classList.remove('open');
}

// Close modal on overlay click
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.classList.remove('open');
    }
});

// Auto-hide alerts
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-10px)';
            alert.style.transition = 'all 0.4s';
            setTimeout(() => alert.remove(), 400);
        }, 3500);
    });
});

// Confirm delete
function confirmDelete(form, msg) {
    if (confirm(msg || 'Apakah Anda yakin ingin menghapus ini?')) {
        form.submit();
    }
}

// Star rating preview
function setupStarRating() {
    const stars = document.querySelectorAll('.star-select label');
    stars.forEach(function(star) {
        star.addEventListener('mouseover', function() {
            const val = this.getAttribute('for').replace('star', '');
            highlightStars(val);
        });
    });
}

function highlightStars(val) {
    const stars = document.querySelectorAll('.star-select label');
    stars.forEach(function(star) {
        const sv = star.getAttribute('for').replace('star', '');
        star.style.color = sv <= val ? '#D4870B' : '#E8D5C0';
    });
}

// Preview image before upload
function previewImage(input, previewId) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const prev = document.getElementById(previewId);
            if (prev) {
                prev.src = e.target.result;
                prev.style.display = 'block';
            }
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// Toggle sidebar on mobile
function toggleSidebar() {
    const sidebar = document.querySelector('.sidebar');
    if (sidebar) sidebar.classList.toggle('open');
}
