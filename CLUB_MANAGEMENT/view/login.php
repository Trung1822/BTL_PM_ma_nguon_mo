<?php
require_once "../config.php";
$auth = new Auth();

// Nếu đã đăng nhập thì chuyển hướng luôn
if ($auth->validateSession()) {
    Helper::redirect("dashboard.php");
    exit;
}
?>
<?php include "header.php"; ?>
<div class="login-container">
    <div class="login-form">
        <h2>🔐 Đăng Nhập Hệ Thống</h2>
        <?php
        if (isset($_SESSION["error"])) {
            echo Helper::showMessage("danger", $_SESSION["error"]);
            unset($_SESSION["error"]);
        }
        if (isset($_SESSION["success"])) {
            echo Helper::showMessage("success", $_SESSION["success"]);
            unset($_SESSION["success"]);
        }
        ?>
        <form action="../handle/handle_login.php" method="POST" id="loginForm">
            <div class="form-group">
                <label for="email">📧 Email:</label>
                <input type="email" id="email" name="email" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
            </div>
            <div class="form-group">
                <label for="password">🔒 Mật khẩu:</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary" id="loginBtn">Đăng Nhập</button>
        </form>
        <p>Chưa có tài khoản? <a href="#" id="showRegisterLink">📝 Đăng ký ngay</a></p>
        
        <div id="registerForm" style="display:none; margin-top:20px; padding:20px; border:1px solid #ddd; border-radius:8px;">
            <h3>📝 Đăng Ký Tài Khoản Sinh Viên</h3>
            <form action="../handle/handle_register.php" method="POST" id="registerFormElement">
                <div class="form-group">
                    <label for="reg_student_id">🎓 Mã sinh viên:</label>
                    <input type="text" id="reg_student_id" name="student_id" required>
                </div>
                <div class="form-group">
                    <label for="reg_full_name">👤 Họ và tên:</label>
                    <input type="text" id="reg_full_name" name="full_name" required>
                </div>
                <div class="form-group">
                    <label for="reg_username">👤 Tên đăng nhập:</label>
                    <input type="text" id="reg_username" name="username" required>
                </div>
                <div class="form-group">
                    <label for="reg_email">📧 Email:</label>
                    <input type="email" id="reg_email" name="email" required>
                </div>
                <div class="form-group">
                    <label for="reg_faculty">🏛️ Khoa:</label>
                    <input type="text" id="reg_faculty" name="faculty">
                </div>
                <div class="form-group">
                    <label for="reg_major">📚 Chuyên ngành:</label>
                    <input type="text" id="reg_major" name="major">
                </div>
                <div class="form-group">
                    <label for="reg_password">🔒 Mật khẩu:</label>
                    <input type="password" id="reg_password" name="password" required>
                </div>
                <div class="form-group">
                    <label for="reg_confirm_password">🔒 Xác nhận mật khẩu:</label>
                    <input type="password" id="reg_confirm_password" name="confirm_password" required>
                </div>
                <button type="submit" class="btn btn-success" id="registerBtn">Đăng Ký</button>
            </form>
        </div>
    </div>
</div>
<script>
// Xử lý show/hide form đăng ký
document.getElementById('showRegisterLink').addEventListener('click', function(e) {
    e.preventDefault();
    const registerForm = document.getElementById('registerForm');
    registerForm.style.display = registerForm.style.display === 'none' ? 'block' : 'none';
});

// Reset button state khi quay lại trang
window.addEventListener('pageshow', function(event) {
    const loginBtn = document.getElementById('loginBtn');
    const registerBtn = document.getElementById('registerBtn');
    
    if (loginBtn) {
        loginBtn.innerHTML = 'Đăng Nhập';
        loginBtn.disabled = false;
    }
    if (registerBtn) {
        registerBtn.innerHTML = 'Đăng Ký';
        registerBtn.disabled = false;
    }
});
</script>
<?php include "footer.php"; ?>