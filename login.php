<?php
session_start();
require 'app/config/app.php';
require 'app/core/Medoo.php';
require 'app/models/User.php';

$config = require 'app/config/app.php';
$database = new Medoo($config['database']);
$userModel = new User($database);

$error = '';
$step = 'username'; // username, register, login
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['step']) && $_POST['step'] === 'check_username') {
        $username = trim($_POST['username']);
        if (empty($username)) {
            $error = 'نام کاربری را وارد کنید';
        } else {
            $user = $userModel->getUserByUsername($username);
            if ($user) {
                $step = 'login';
            } else {
                $step = 'register';
            }
        }
    } elseif (isset($_POST['step']) && $_POST['step'] === 'register') {
        $username = trim($_POST['username']);
        $fullName = trim($_POST['full_name']);
        $password = $_POST['password'];
        $confirmPassword = $_POST['confirm_password'];
        
        if (empty($fullName)) {
            $error = 'نام کامل را وارد کنید';
        } elseif (strlen($password) < 6) {
            $error = 'رمز عبور باید حداقل ۶ کاراکتر باشد';
        } elseif ($password !== $confirmPassword) {
            $error = 'تکرار رمز عبور مطابقت ندارد';
        } else {
            $userId = $userModel->createUser($username, $fullName, $password);
            if ($userId) {
                $_SESSION['user_id'] = $userId;
                $_SESSION['username'] = $username;
                header('Location: index.php');
                exit;
            } else {
                $error = 'خطا در ثبت‌نام';
            }
        }
    } elseif (isset($_POST['step']) && $_POST['step'] === 'login') {
        $username = trim($_POST['username']);
        $password = $_POST['password'];
        
        $user = $userModel->authenticateUser($username, $password);
        if ($user) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $userModel->updateUserOnlineStatus($user['id'], true);
            header('Location: index.php');
            exit;
        } else {
            $error = 'رمز عبور اشتباه است';
        }
    }
}

// If already logged in, redirect to chat
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ورود به چت روم</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Vazirmatn', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .login-container {
            background: rgba(255, 255, 255, 0.95);
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            backdrop-filter: blur(10px);
            width: 100%;
            max-width: 400px;
            text-align: center;
        }
        
        .logo {
            font-size: 3rem;
            color: #667eea;
            margin-bottom: 10px;
        }
        
        .title {
            font-size: 1.8rem;
            font-weight: 600;
            color: #333;
            margin-bottom: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
            text-align: right;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #555;
        }
        
        .form-control {
            width: 100%;
            padding: 15px;
            border: 2px solid #e1e5e9;
            border-radius: 12px;
            font-size: 16px;
            font-family: 'Vazirmatn', sans-serif;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.9);
        }
        
        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-family: 'Vazirmatn', sans-serif;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }
        
        .btn:active {
            transform: translateY(0);
        }
        
        .error {
            background: #fee;
            color: #c33;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #fcc;
        }
        
        .step-indicator {
            display: flex;
            justify-content: center;
            margin-bottom: 30px;
        }
        
        .step {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: #e1e5e9;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 5px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .step.active {
            background: #667eea;
            color: white;
        }
        
        .step.completed {
            background: #42b883;
            color: white;
        }
        
        .back-btn {
            background: transparent;
            color: #667eea;
            border: 2px solid #667eea;
            margin-bottom: 10px;
        }
        
        .back-btn:hover {
            background: #667eea;
            color: white;
        }
        
        @media (max-width: 480px) {
            .login-container {
                padding: 30px 20px;
            }
            
            .title {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="logo">
            <i class="fas fa-comments"></i>
        </div>
        <h1 class="title">چت روم مدرن</h1>
        
        <?php if ($step === 'username'): ?>
            <div class="step-indicator">
                <div class="step active">1</div>
                <div class="step">2</div>
            </div>
            
            <?php if ($error): ?>
                <div class="error"><i class="fas fa-exclamation-triangle"></i> <?= $error ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <input type="hidden" name="step" value="check_username">
                <div class="form-group">
                    <label for="username"><i class="fas fa-user"></i> نام کاربری</label>
                    <input type="text" id="username" name="username" class="form-control" 
                           placeholder="نام کاربری خود را وارد کنید" value="<?= htmlspecialchars($username) ?>" required>
                </div>
                <button type="submit" class="btn">
                    <i class="fas fa-arrow-left"></i> ادامه
                </button>
            </form>
            
        <?php elseif ($step === 'register'): ?>
            <div class="step-indicator">
                <div class="step completed">1</div>
                <div class="step active">2</div>
            </div>
            
            <?php if ($error): ?>
                <div class="error"><i class="fas fa-exclamation-triangle"></i> <?= $error ?></div>
            <?php endif; ?>
            
            <p style="margin-bottom: 20px; color: #666;">کاربر جدید هستید. لطفاً اطلاعات خود را وارد کنید:</p>
            
            <form method="POST">
                <input type="hidden" name="step" value="register">
                <input type="hidden" name="username" value="<?= htmlspecialchars($username) ?>">
                
                <div class="form-group">
                    <label for="full_name"><i class="fas fa-id-card"></i> نام کامل</label>
                    <input type="text" id="full_name" name="full_name" class="form-control" 
                           placeholder="نام و نام خانوادگی" required>
                </div>
                
                <div class="form-group">
                    <label for="password"><i class="fas fa-lock"></i> رمز عبور</label>
                    <input type="password" id="password" name="password" class="form-control" 
                           placeholder="رمز عبور (حداقل ۶ کاراکتر)" required>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password"><i class="fas fa-lock"></i> تکرار رمز عبور</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" 
                           placeholder="تکرار رمز عبور" required>
                </div>
                
                <button type="button" class="btn back-btn" onclick="location.reload()">
                    <i class="fas fa-arrow-right"></i> بازگشت
                </button>
                <button type="submit" class="btn">
                    <i class="fas fa-user-plus"></i> ثبت‌نام و ورود
                </button>
            </form>
            
        <?php elseif ($step === 'login'): ?>
            <div class="step-indicator">
                <div class="step completed">1</div>
                <div class="step active">2</div>
            </div>
            
            <?php if ($error): ?>
                <div class="error"><i class="fas fa-exclamation-triangle"></i> <?= $error ?></div>
            <?php endif; ?>
            
            <p style="margin-bottom: 20px; color: #666;">خوش آمدید! رمز عبور خود را وارد کنید:</p>
            
            <form method="POST">
                <input type="hidden" name="step" value="login">
                <input type="hidden" name="username" value="<?= htmlspecialchars($username) ?>">
                
                <div class="form-group">
                    <label for="password"><i class="fas fa-lock"></i> رمز عبور</label>
                    <input type="password" id="password" name="password" class="form-control" 
                           placeholder="رمز عبور خود را وارد کنید" required>
                </div>
                
                <button type="button" class="btn back-btn" onclick="location.href = 'login.php'">
                    <i class="fas fa-arrow-right"></i> بازگشت
                </button>
                <button type="submit" class="btn">
                    <i class="fas fa-sign-in-alt"></i> ورود به چت
                </button>
            </form>
        <?php endif; ?>
    </div>
    
    <script>
        // Auto-focus on first input
        document.querySelector('input').focus();
        
        // Enter key submission
        document.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                document.querySelector('form').submit();
            }
        });
    </script>
</body>
</html>
