<?php
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Expires: 0");
header("Pragma: no-cache");
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <link rel="stylesheet" href="/css/style.css">
    <title>SECL Management Systems</title>
    <style>
        body {
            zoom: 0.8;
        }
        
        .system-button {
            display: block;
            width: 100%;
            padding: 20px;
            margin: 15px 0;
            background: rgba(29, 112, 184, 0.85);
            color: white;
            border: none;
            border-radius: 15px;
            font-size: 1.2rem;
            font-weight: bold;
            text-decoration: none;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .system-button:hover {
            background: rgba(29, 112, 184, 1);
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(29, 112, 184, 0.3);
        }
        
        .system-button:active {
            transform: translateY(0);
        }
        
        .system-icon {
            font-size: 2rem;
            margin-bottom: 10px;
            display: block;
        }
        
        .system-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .system-desc {
            font-size: 0.9rem;
            opacity: 0.9;
            font-weight: normal;
        }
        
        .welcome-text {
            text-align: center;
            color: #fff;
        }
        
        /* .welcome-text h2 {
            font-size: 1.8rem;
            font-weight: 600;
            margin-bottom: 10px;
        } */
        
        .welcome-text h2 {
            font-size: 1.4rem;
            opacity: 0.9;
            margin-top: 120px;
        }
    </style>
</head>
<body style="margin: 0; padding: 0; height: 80vh; overflow: hidden; font-family: 'Segoe UI', sans-serif;">
 
<div style="
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: rgba(29, 112, 184, 0.46);
    color: white;
    font-family: 'Segoe UI', sans-serif;
    position: relative;
    z-index: 5;
">
    <img src="/img/logoo.png" alt="Company Logo" style="height: 100px;">
    <h1>MANAGEMENT SYSTEMS FOR COMPLAINT/STOCKS (NETWORK)</h1>
    <div id="dateDisplay" style="margin-right: 20px; font-size: 1.1rem; font-weight: 500; color: rgb(255, 255, 255);"></div>
</div>

<div style="position: fixed; bottom: 30px; right: 30px; z-index: 10;">
    <button id="helpBtn" style="padding: 12px 24px; background: #1d70b8; color: #fff; border: none; border-radius: 8px; font-size: 1rem; cursor: pointer; box-shadow: 0 2px 8px rgba(0,0,0,0.15);">Need help?</button>
    <div id="helpPopup" style="display:none; background: rgba(29,112,184,0.95); color: #ffd700; padding: 18px 28px; border-radius: 12px; margin-top: 10px; font-size: 1.1rem; box-shadow: 0 2px 12px rgba(0,0,0,0.18);">
        <span style="color:#ffd700;">Email: <a href="mailto:negi54131@gmail.com" style="color:#ffd700;">negi54131@gmail.com</a></span>
    </div>
</div>

<script>
    const dateDisplay = document.getElementById('dateDisplay');
    const now = new Date();
    const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
    dateDisplay.textContent = now.toLocaleDateString('en-IN', options);

    // Help popup logic
    document.getElementById('helpBtn').addEventListener('click', function() {
        var popup = document.getElementById('helpPopup');
        popup.style.display = (popup.style.display === 'none' || popup.style.display === '') ? 'block' : 'none';
    });
</script>

<div style="
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: url('/img/secl_bg.webp') no-repeat center center;
    background-size: cover;
    filter: blur(8px);
    z-index: -1;
"></div>

<div style="
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 100%;
    max-width: 400px;
    padding: 20px;
">
    <div class="welcome-text">
        <h2>Select a Management System To Access</h2>
    </div>

    <div style="display: flex; flex-direction: column; gap: 10px;">
        <a href="/views/complaintlogin.php" class="system-button" onclick="redirectToSystem('cms')">
            <span class="system-icon">📋</span>
            <div class="system-title">Complaint Management System</div>
            <div class="system-desc">Manage and track complaints (Network)</div>
        </a>
        
        <a href="/views/stocklogin.php" class="system-button" onclick="redirectToSystem('sms')">
            <span class="system-icon">📦</span>
            <div class="system-title">Stock Management System</div>
            <div class="system-desc">Manage inventory and stock (Network)</div>
        </a>
    </div>

        <div style="display: flex; flex-direction: column; gap: 10px;">
        <a href="/views/register.php" class="system-button" onclick="redirectToSystem('cms')">
            <span class="system-icon">📋</span>
            <div class="system-title">Register</div>
            <div class="system-desc">Register to either system</div>
        </a>
    
    <div style="text-align: center; margin-top: 30px;">
        <!-- Help line removed as requested -->
    </div>
</div>

<script>
    function redirectToSystem(system) {
        // Optional: You can add loading animation or additional logic here
        console.log('Redirecting to ' + system);
    
        // The actual redirection is handled by the href attribute
        // But you can add additional JavaScript functionality here if needed
    }
    
    // Optional: Add keyboard navigation
    document.addEventListener('keydown', function(e) {
        if (e.key === '1') {
            window.location.href = '/views/login.php';
        } else if (e.key === '2') {
            window.location.href = '/views/stocklogin.php';
        }
    });
    
    // Optional: Add some visual feedback
    document.querySelectorAll('.system-button').forEach(button => {
        button.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-2px) scale(1.02)';
        });
        
        button.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
        });
    });
</script>

</body>
</html>