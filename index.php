<?php 
session_start();
// 1. ACTIVE SESSION CHECK
// If the user_id is set, the system knows they are logged in
if (isset($_SESSION['userID'])) {
    // Normalize role to lowercase to prevent redirection loops
    $role = strtolower($_SESSION['role']); 
    
    if ($role === 'admin') {
        header("Location: admin_dashboard.php");
    } else {
        // Redirects students to their specific dashboard file
        header("Location: dashboard.php");
    }
    exit(); // Always exit after a header redirect
}

// 2. ERROR FEEDBACK LOGIC
if (isset($_GET['error'])): ?>
    <div class="error-msg" style="text-align:center; padding:10px; background:#ffebee; position: fixed; width: 100%; z-index: 1000; color: #d32f2f; border: 1px solid #d32f2f;">
        <?php 
            if($_GET['error'] == 'timeout') echo "Session expired. Please log in again.";
            if($_GET['error'] == 'invalid_credentials') echo "Invalid Registration Number or Password.";
            if($_GET['error'] == 'unauthorized') echo "Access Denied. Please log in first.";
        ?>
    </div>
<?php endif; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <title>College Election System | CES</title>
    <style>
        :root {
            --primary-green: #2e7d32;
            --white: #ffffff;
            --light-gray: #f4f4f4;
            --error-red: #d32f2f;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: var(--white);
            color: var(--primary-green);
            line-height: 1.6;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        header {
            background-color: var(--primary-green);
            color: var(--white);
            padding: 0.5rem 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .header-logo {
            height: 70px;
            width: 70px;
            object-fit: cover;
            border-radius: 50%;
            background-color: #ffffff;
            border: none;
            display: block;
        }

        .logo-text {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--white);
        }

        nav ul {
            list-style: none;
            display: flex;
        }

        nav ul li {
            margin-left: 20px;
        }

        nav ul li a {
            color: var(--white);
            text-decoration: none;
            font-weight: 500;
            cursor: pointer;
        }

        .container {
            flex: 1;
            padding: 2rem 5%;
            max-width: 1200px;
            margin: 0 auto;
            width: 100%;
        }

        .card {
            background: var(--white);
            border: 1px solid var(--primary-green);
            border-radius: 8px;
            padding: 2.5rem;
            margin-top: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
        }

        /* Dashboards need wider cards */
        #student-dashboard .card, #admin-dashboard .card {
            max-width: 1200px;
        }

        h2 {
            margin-bottom: 1.5rem;
            border-bottom: 2px solid var(--primary-green);
            padding-bottom: 0.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
            position: relative;
        }

        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: bold;
        }

        input[type="text"], input[type="email"], input[type="password"], select, textarea {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid var(--primary-green);
            border-radius: 4px;
            color: var(--primary-green);
        }

        /* Password Wrapper for Eye Toggle */
        .password-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .eye-icon {
            position: absolute;
            right: 12px;
            cursor: pointer;
            display: flex;
            align-items: center;
            z-index: 5;
        }

        .btn {
            background-color: var(--primary-green);
            color: var(--white);
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1rem;
            width: 100%;
            font-weight: bold;
            transition: opacity 0.3s;
        }

        .btn:hover { opacity: 0.9; }

        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .candidate-card {
            border: 1px solid var(--primary-green);
            padding: 1rem;
            border-radius: 8px;
            text-align: center;
        }

        footer {
            background-color: var(--primary-green);
            color: var(--white);
            text-align: center;
            padding: 3rem 1rem;
            margin-top: auto;
            font-size: 1.1rem;
        }

        .hidden { display: none; }
        
        .footer-links {
            text-align: center;
            margin-top: 1.5rem;
            font-size: 0.9rem;
        }

        .footer-links a {
            color: var(--primary-green);
            text-decoration: none;
            font-weight: bold;
        }
    </style>
</head>
<body>

    <header>
        <div class="header-left">
            <img src="images/logo.png" alt="CES Logo" class="header-logo">
            <div class="logo-text">COLLEGE ELECTION SYSTEM</div>
        </div>
        <nav>
            <ul id="main-nav">
                <li><a onclick="showPage('register-page')">Register</a></li>
            </ul>
        </nav>
    </header>

    <div class="container">
        <section id="login-page" class="card">
            <h2>User Login</h2>
            <form id="loginForm" action="login.php" method="POST">
                <div class="form-group">
                    <label>Registration Number*</label>
                    <input type="text" name="regNo" required>
                </div>
                <div class="form-group">
                    <label>Password*</label>
                    <div class="password-wrapper">
                        <input type="password" name="password" id="loginPass" required>
                        <span class="eye-icon" onclick="toggleEye('loginPass', this)">
                            <svg class="eye-open" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="black" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                            <svg class="eye-closed" style="display:none;" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="black" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
                        </span>
                    </div>
                </div>
                
                <button type="submit" class="btn">Access Dashboard</button>
            </form>
            <div class="footer-links">
                <a href="forgot_password.php">Forgot Password?</a>
            </div>
        </section>

        <section id="register-page" class="card hidden">
            <h2>Student Registration</h2>
            <form id="regForm" action="register.php" method="POST">
                <div class="form-group">
                    <label>Full Name*</label>
                    <input type="text" name="fullName" required>
                </div>
                <div class="form-group">
                    <label>Registration Number*</label>
                    <input type="text" name="regNo" required>
                </div>
                <div class="form-group">
                    <label>Institutional Email*</label>
                    <input type="email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label>Security Recovery Word*</label>
                    <input type="text" name="security_answer" placeholder="e.g. Safe Word" required>
                    <small style="color: #666; display: block; margin-top: 5px;">This will be used if you forget your password.</small>
                </div>

                <div class="form-group">
                    <label>Create Password*</label>
                    <div class="password-wrapper">
                        <input type="password" name="password" id="regPass" required>
                        <span class="eye-icon" onclick="toggleEye('regPass', this)">
                            <svg class="eye-open" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="black" stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                            <svg class="eye-closed" style="display:none;" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="black" stroke-width="2">
                                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"></path>
                                <line x1="1" y1="1" x2="23" y2="23"></line>
                            </svg>
                        </span>
                    </div>
                </div>

                <div class="form-group">
                    <label>Confirm Password*</label>
                    <div class="password-wrapper">
                        <input type="password" name="confirm_password" id="confirmPass" required>
                        <span class="eye-icon" onclick="toggleEye('confirmPass', this)">
                            <svg class="eye-open" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="black" stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                            <svg class="eye-closed" style="display:none;" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="black" stroke-width="2">
                                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"></path>
                                <line x1="1" y1="1" x2="23" y2="23"></line>
                            </svg>
                        </span>
                    </div>
                </div>

                <button type="submit" class="btn">Register Account</button>
            </form>
            <div class="footer-links">
                Already have an account? <a onclick="showPage('login-page')">Login here</a>
            </div>
        </section>

        <section id="student-dashboard" class="hidden">...</section>
        <section id="voting-page" class="card hidden">...</section>
        <section id="admin-dashboard" class="hidden">...</section>

    </div>

    <footer>
        <p>&copy; 2026 College Election System (CES). All Rights Reserved.</p>
        <p>Designed by John Ntuara Kiriinya</p>
    </footer>

    <script>
        function showPage(pageId) {
            const sections = ['login-page', 'register-page', 'student-dashboard', 'voting-page', 'admin-dashboard'];
            sections.forEach(id => {
                document.getElementById(id).classList.add('hidden');
            });
            document.getElementById(pageId).classList.remove('hidden');
        }

        function toggleEye(inputId, element) {
            const input = document.getElementById(inputId);
            const eyeOpen = element.querySelector('.eye-open');
            const eyeClosed = element.querySelector('.eye-closed');

            if (input.type === "password") {
                input.type = "text";
                eyeOpen.style.display = "none";
                eyeClosed.style.display = "block";
            } else {
                input.type = "password";
                eyeOpen.style.display = "block";
                eyeClosed.style.display = "none";
            }
        }

       // Function to handle page switching
        function showPage(pageId) {
            const sections = ['login-page', 'register-page', 'student-dashboard', 'voting-page', 'admin-dashboard'];
            sections.forEach(id => {
                const element = document.getElementById(id);
                if (element) element.classList.add('hidden');
            });
            const targetPage = document.getElementById(pageId);
            if (targetPage) targetPage.classList.remove('hidden');
        }

        // RESTORED: Navigation logic
        function updateNav(isLoggedIn) {
            const nav = document.getElementById('main-nav');
            if (isLoggedIn) {
                nav.innerHTML = `
                    <li><a onclick="showPage('student-dashboard')">Dashboard</a></li>
                    <li><a href="logout.php" style="color: #ffcdd2;">Logout</a></li>
                `;
            } else {
                nav.innerHTML = `
                    <li><a onclick="showPage('login-page')">Login</a></li>
                    <li><a onclick="showPage('register-page')">Register</a></li>
                `;
            }
        }


        function confirmVote(candidateName) {
            return confirm(`Are you sure you want to cast your vote for ${candidateName}? This action cannot be undone.`);
        }

        window.onload = function() {
        // Check if PHP session is set (passed from top of index.php)
            const isLoggedIn = <?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>;
            updateNav(isLoggedIn);
        }; 

    </script>
</body>
</html>