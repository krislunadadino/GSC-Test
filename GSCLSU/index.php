<?php
session_start();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>La Salle - Select Role</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
            font-weight: 400;
        }

        body {
            background: linear-gradient(135deg, #087830 0%, #3c4142 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            position: relative;
            overflow: hidden;
        }

        /* patterns */
        body::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: 
                radial-gradient(circle at 20% 80%, rgba(174, 209, 101, 0.15) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(103, 208, 170, 0.15) 0%, transparent 50%),
                linear-gradient(45deg, transparent 49%, rgba(78, 198, 106, 0.05) 50%, transparent 51%),
                linear-gradient(-45deg, transparent 49%, rgba(78, 198, 106, 0.05) 50%, transparent 51%);
            background-size: 100% 100%, 100% 100%, 50px 50px, 50px 50px;
            z-index: -1;
        }
        /*lsu logo*/
        .logo img {
            max-width: 120px;
            height: auto;
            display: block;
            margin: 0 auto 15px auto;
        }

        /*floating shape*/
        .floating-shapes {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: -1;
        }

        .shape {
            position: absolute;
            opacity: 0.15; 
            background: #AED14F;
            animation: float 50s infinite linear;
            
            /*star*/
            clip-path: polygon(
                50% 10%, 
                61% 35%, 
                98% 35%, 
                68% 57%, 
                79% 91%, 
                50% 70%, 
                21% 91%, 
                32% 57%, 
                2% 35%, 
                39% 35%
            );
        }

        .shape:nth-child(1) {
            width: 80px;
            height: 80px;
            top: 20%;
            left: 10%;
            animation-delay: 0s;
        }

        .shape:nth-child(2) {
            width: 120px;
            height: 120px;
            top: 60%;
            left: 80%;
            background: #67D0AA;
            animation-delay: -5s;
        }

        .shape:nth-child(3) {
            width: 60px;
            height: 60px;
            top: 80%;
            left: 20%;
            background: #4ec66a;
            animation-delay: -10s;
        }

        .shape:nth-child(4) {
            width: 100px;
            height: 100px;
            top: 10%;
            left: 70%;
            background: #087830;
            animation-delay: -7s;
        }

        @keyframes float {
            0% {
                transform: translateY(0) rotate(0deg) scale(1);
            }
            50% {
                transform: translateY(-20px) rotate(180deg) scale(0.9);
            }
            100% {
                transform: translateY(0) rotate(360deg) scale(1);
            }
        }

        .container {
            width: 100%;
            max-width: 450px;
            background-color: white;
            border-radius: 15px;
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2);
            overflow: hidden;
            animation: fadeIn 0.8s ease-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        header {
            background-color: #087830;
            color: white;
            padding: 25px;
            text-align: center;
        }

        .index-sentence {
            color: #c8e96dff;
            font-size: 1.8rem;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .index-subtitle {
            color: white;
            font-size: 1rem;
            opacity: 0.9;
            margin-bottom: 5px;
        }

        .selection-panel {
            padding: 30px;
            text-align: center;
        }
        /* container for each button role*/
        .role-button-container {
            display: flex;
            gap: 20px;
            margin-top: 20px;
            justify-content: center;
        }
        
        .role-btn {
            flex: 1 1 0; 
            padding: 8px 10px; 
            min-height: 85px;
            border-radius: 15px;
            font-size: 0.85rem; 
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            text-decoration: none; /* removes the underline */
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        
        .role-btn i {
            font-size: 1.6rem; 
            margin-bottom: 3px; 
        }

        /* Admin Button */
        .admin-btn {
            background: linear-gradient(135deg, #087830 0%, #4ec66a 100%);
            color: white;
        }
        
        .admin-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(8, 120, 48, 0.3);
        }

        /* User's button */
        .user-btn {
            background: linear-gradient(135deg, #087830 0%, #4ec66a 100%);
            color: white;
        }

        .user-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(174, 209, 79, 0.3);
        }

        .prompt {
            color: #3c4142;
            font-size: 1.1rem;
            font-weight: 500;
            margin-bottom: 10px;
        }

        footer {
            background: linear-gradient(135deg, #3c4142, #1f2121ff);
            color: white;
            text-align: center;
            padding: 15px;
            font-size: 0.9rem;
        }

        @media (max-width: 480px) {
            .container {
                max-width: 350px;
            }
            .role-button-container {
                flex-direction: column; 
                gap: 15px;
            }
            .role-btn {
                padding: 12px;
                min-height: 85px; 
            }
            .role-btn i {
                 font-size: 1.6rem;
            }
        }
    </style>
</head>
<body>
    <div class="floating-shapes">
        <div class="shape"></div>
        <div class="shape"></div>
        <div class="shape"></div>
        <div class="shape"></div>
    </div>
    
    <div class="container">
        <header>
            <div class="logo">
                <img src="img/LSULogo.png" alt="LSU Logo">
            </div>
            <h1 class="index-sentence">Welcome to GSC HelpDesk!</h1>
            <p class="index-subtitle">Please select your role to proceed with login.</p>
        </header>
        
        <div class="selection-panel">

            <div class="role-button-container">
                
                <a href="admin/admin_login.php" class="role-btn admin-btn">
                    <i class="fas fa-user-shield"></i>
                    Administrator
                </a>
                
                <a href="user/user_login.php" class="role-btn user-btn">
                    <i class="fas fa-user-graduate"></i>
                    User
                </a>
            </div>
        </div>
        
        <footer>
            <p>La Salle University &copy; 2025. All rights reserved.</p>
        </footer>
    </div>
</body>
</html>