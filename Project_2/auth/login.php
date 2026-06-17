<?php
/**
 * Login Page
 * Cafe POS System
 */

require_once dirname(__DIR__) . '/auth/middleware.php';
guest_only();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = db()->prepare("SELECT id, username, password, full_name, role, is_active FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            if (!$user['is_active']) {
                $error = 'Akun Anda telah dinonaktifkan.';
            } else {
                // Set session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role'];
                
                // Update last login
                $stmt = db()->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                $stmt->execute([$user['id']]);
                
                // Regenerate session ID
                session_regenerate_id(true);
                
                set_flash('success', 'Selamat datang, ' . $user['full_name'] . '!');
                redirect('/dashboard/');
            }
        } else {
            $error = 'Username atau password salah.';
        }
    }
}

$cafeName = 'Kopi Nusantara Cafe';
try { $cafeName = get_setting('cafe_name', 'Kopi Nusantara Cafe'); } catch(Exception $e) {}
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — <?= $cafeName ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-brown: #8B5E3C;
            --dark-brown: #6F4E37;
            --cream-bg: #FAF9F6;
            --white: #FFFFFF;
            --light-beige: #DDB892;
            --text-color: #2C2C2C;
            --secondary-text: #777777;
            --border-color: rgba(139, 94, 60, 0.12);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Poppins', sans-serif;
            background: var(--cream-bg);
            min-height: 100vh;
            display: flex;
            overflow-x: hidden;
        }
        
        .login-wrapper {
            display: flex;
            width: 100%;
            min-height: 100vh;
        }

        /* Left Split: Coffee Illustration / Image */
        .left-panel {
            flex: 1.2;
            background: #F5EFEB;
            background-image: radial-gradient(var(--light-beige) 1px, transparent 0);
            background-size: 24px 24px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 48px;
            position: relative;
            border-right: 1px solid var(--border-color);
        }

        .left-content {
            text-align: center;
            max-width: 480px;
            z-index: 2;
        }

        .left-panel .illustration-container {
            width: 280px;
            height: 280px;
            margin: 0 auto 32px;
            background: var(--white);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 30px rgba(139, 94, 60, 0.08);
            border: 4px solid var(--light-beige);
        }

        .left-content h2 {
            font-weight: 800;
            color: var(--dark-brown);
            margin-bottom: 12px;
            font-size: 1.85rem;
            letter-spacing: -0.5px;
        }

        .left-content p {
            color: var(--secondary-text);
            font-size: 0.95rem;
            line-height: 1.6;
        }

        /* Right Split: Login Form */
        .right-panel {
            flex: 1;
            background: var(--white);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 48px 64px;
        }

        .form-container {
            width: 100%;
            max-width: 400px;
        }

        .brand-section {
            margin-bottom: 32px;
        }

        .brand-logo {
            width: 60px;
            height: 60px;
            background: var(--primary-brown);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
            margin-bottom: 16px;
            box-shadow: 0 6px 15px rgba(139, 94, 60, 0.15);
        }

        .brand-title {
            font-weight: 800;
            font-size: 1.5rem;
            color: var(--text-color);
            margin-bottom: 4px;
        }

        .brand-subtitle {
            color: var(--secondary-text);
            font-size: 0.85rem;
        }

        .form-floating {
            margin-bottom: 16px;
            position: relative;
        }

        .form-floating .form-control {
            background: var(--cream-bg);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            color: var(--text-color);
            height: 54px;
            padding: 12px 16px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .form-floating .form-control:focus {
            background: var(--white);
            border-color: var(--primary-brown);
            box-shadow: 0 0 0 3px rgba(139, 94, 60, 0.12);
        }

        .form-floating label {
            color: var(--secondary-text);
            padding: 16px;
            font-size: 0.85rem;
        }

        .form-floating-pass {
            position: relative;
        }

        .password-toggle {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--secondary-text);
            cursor: pointer;
            z-index: 10;
        }

        .password-toggle:hover {
            color: var(--primary-brown);
        }

        .btn-login {
            width: 100%;
            height: 50px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(135deg, var(--primary-brown), var(--dark-brown));
            color: white;
            font-weight: 600;
            font-size: 0.95rem;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(139, 94, 60, 0.15);
        }

        .btn-login:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(139, 94, 60, 0.25);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        .alert-login {
            background: #FEE2E2;
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: #DC2626;
            border-radius: 10px;
            padding: 12px 16px;
            font-size: 0.82rem;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
        }

        @media (max-width: 991.98px) {
            .left-panel {
                display: none;
            }
            .right-panel {
                padding: 48px 32px;
            }
        }
    </style>
</head>
<body>
<div class="login-wrapper">
    <!-- Left panel (Illustration) -->
    <div class="left-panel">
        <div class="left-content">
            <div class="illustration-container">
                <!-- Premium Minimalist Coffee Cup SVG -->
                <svg width="150" height="150" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <!-- Steam lines -->
                    <path d="M35 15C36.5 10 38.5 10 40 5" stroke="#8B5E3C" stroke-width="2.5" stroke-linecap="round"/>
                    <path d="M48 18C49.5 13 51.5 13 53 8" stroke="#8B5E3C" stroke-width="2.5" stroke-linecap="round"/>
                    <path d="M60 17C61.5 12 63.5 12 65 7" stroke="#8B5E3C" stroke-width="2.5" stroke-linecap="round"/>
                    <!-- Cup Body -->
                    <path d="M25 35H75V60C75 68 68 75 60 75H40C32 75 25 68 25 60V35Z" fill="#FAF9F6" stroke="#8B5E3C" stroke-width="3"/>
                    <!-- Cup Handle -->
                    <path d="M75 42.5C82 42.5 85 47.5 85 52.5C85 57.5 82 62.5 75 62.5" stroke="#8B5E3C" stroke-width="3" stroke-linecap="round"/>
                    <!-- Plate/Saucer -->
                    <path d="M15 82.5H85" stroke="#8B5E3C" stroke-width="3.5" stroke-linecap="round"/>
                </svg>
            </div>
            <h2><?= sanitize($cafeName) ?></h2>
            <p>Sistem Point of Sale modern yang dirancang khusus untuk mempermudah operasional bisnis kedai kopi Anda.</p>
        </div>
    </div>

    <!-- Right panel (Login Form) -->
    <div class="right-panel">
        <div class="form-container">
            <div class="brand-section">
                <div class="brand-logo">
                    <i class="fas fa-mug-hot"></i>
                </div>
                <h1 class="brand-title">Selamat Datang</h1>
                <p class="brand-subtitle">Masuk untuk mengelola kasir dan pesanan cafe</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert-login">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?= $error ?></span>
                </div>
            <?php endif; ?>
            
            <?php $flash = get_flash(); if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] === 'danger' ? 'danger' : 'success' ?> py-2 rounded-3" style="font-size:0.82rem;font-weight:500;">
                    <i class="fas fa-<?= $flash['type'] === 'danger' ? 'exclamation-circle' : 'check-circle' ?> me-2"></i>
                    <?= $flash['message'] ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" autocomplete="off">
                <?= csrf_field() ?>
                
                <div class="form-floating">
                    <input type="text" class="form-control" id="username" name="username" placeholder="Username" value="<?= sanitize($username ?? '') ?>" required autofocus>
                    <label for="username"><i class="fas fa-user me-2"></i>Username</label>
                </div>
                
                <div class="form-floating form-floating-pass">
                    <input type="password" class="form-control" id="password" name="password" placeholder="Password" required>
                    <label for="password"><i class="fas fa-lock me-2"></i>Password</label>
                    <button type="button" class="password-toggle" onclick="togglePassword()">
                        <i class="fas fa-eye" id="toggleIcon"></i>
                    </button>
                </div>
                
                <button type="submit" class="btn-login mt-3">
                    <i class="fas fa-sign-in-alt me-2"></i>Masuk
                </button>
            </form>
        </div>
    </div>
</div>

<script>
function togglePassword() {
    const pwd = document.getElementById('password');
    const icon = document.getElementById('toggleIcon');
    if (pwd.type === 'password') {
        pwd.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        pwd.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}
</script>
</body>
</html>
