// JavaScript chính cho hệ thống quản lý câu lạc bộ
document.addEventListener("DOMContentLoaded", function() {
    console.log("Hệ thống Quản lý Câu lạc bộ đã sẵn sàng!");
    
    // Xử lý form validation
    const forms = document.querySelectorAll("form");
    forms.forEach(form => {
        form.addEventListener("submit", function(e) {
            const requiredFields = this.querySelectorAll("[required]");
            let valid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    valid = false;
                    field.style.borderColor = "red";
                } else {
                    field.style.borderColor = "";
                }
            });
            
            if (!valid) {
                e.preventDefault();
                alert("Vui lòng điền đầy đủ thông tin bắt buộc!");
                return;
            }
            
            // Chỉ thêm hiệu ứng loading cho button submit
            const submitButton = this.querySelector('button[type="submit"]');
            if (submitButton) {
                submitButton.innerHTML = "⏳ Đang xử lý...";
                submitButton.disabled = true;
                
                // Tự động enable lại sau 5s phòng trường hợp có lỗi
                setTimeout(() => {
                    submitButton.innerHTML = "Đăng Nhập";
                    submitButton.disabled = false;
                }, 5000);
            }
        });
    });
    
    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll(".alert");
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = "0";
            alert.style.transition = "opacity 0.5s ease";
            setTimeout(() => alert.remove(), 500);
        }, 5000);
    });
    
    // Xử lý show/hide form đăng ký
    const showRegisterLink = document.querySelector('a[onclick*="showRegister"]');
    if (showRegisterLink) {
        showRegisterLink.addEventListener('click', function(e) {
            e.preventDefault();
            const registerForm = document.getElementById('registerForm');
            if (registerForm) {
                registerForm.style.display = registerForm.style.display === 'none' ? 'block' : 'none';
            }
        });
    }
});