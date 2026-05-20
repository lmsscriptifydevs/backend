<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Your Email - GrapeTask</title>
    <style>
        body {
            font-family: 'Plus Jakarta Sans', 'Helvetica Neue', Helvetica, Arial, sans-serif;
            background-color: #030712; /* Premium Dark Background */
            margin: 0;
            padding: 0;
            color: #f9fafb;
            -webkit-font-smoothing: antialiased;
        }
        .wrapper {
            width: 100%;
            background-color: #030712;
            padding: 50px 0;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background-color: #111827; /* Glass Card BG */
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 32px;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5);
        }
        .header {
            background-color: #030712;
            padding: 35px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }
        .header img {
            max-height: 50px; /* logo dimensions */
            width: auto;
            vertical-align: middle;
        }
        .content {
            padding: 50px 40px;
            text-align: center;
        }
        .content h2 {
            color: #ffffff;
            font-size: 26px;
            margin-top: 0;
            font-weight: 800;
            margin-bottom: 15px;
        }
        .content p.main-text {
            color: #9ca3af; /* Text Muted */
            font-size: 17px;
            line-height: 1.7;
            margin-bottom: 35px;
        }
        /* PREMIUM OTP DESIGN */
        .otp-container {
            display: inline-block;
            background-color: rgba(0, 0, 0, 0.4); /* Input BG */
            border: 1.5px dashed rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 20px 25px;
            margin: 0 auto 35px;
        }
        .otp-digit {
            display: inline-block;
            width: 50px;
            height: 60px;
            background-color: #1f2937; /* Digit Box BG */
            color: #f0591f; /* Grape Orange Accent */
            font-size: 44px;
            font-weight: 800;
            line-height: 60px;
            text-align: center;
            margin: 0 5px;
            border-radius: 14px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
        }
        .content p.sub-text {
            color: #6b7280;
            font-size: 14px;
            margin-bottom: 0;
        }
        .footer {
            background-color: #030712;
            padding: 25px;
            text-align: center;
            border-top: 1px solid rgba(255, 255, 255, 0.05);
        }
        .footer p {
            color: #4b5563;
            font-size: 13px;
            margin: 0;
        }
        
        /* Mobile Responsiveness */
        @media only screen and (max-width: 600px) {
            .wrapper { padding: 25px 0 !important; }
            .container {
                width: 90% !important;
                border-radius: 24px !important;
            }
            .header { padding: 25px 15px !important; }
            .header img { max-height: 40px !important; }
            .content { padding: 35px 25px !important; }
            .content h2 { font-size: 22px !important; }
            .content p.main-text { font-size: 15px !important; }
            .otp-container { padding: 15px 20px !important; }
            .otp-digit {
                width: 38px !important;
                height: 48px !important;
                font-size: 34px !important;
                line-height: 48px !important;
                border-radius: 10px !important;
                margin: 0 3px !important;
            }
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="container">
            <div class="header">
                <img src="https://portal.grapetask.co/uploads/logo.png" alt="GrapeTask Logo">
            </div>
            
            <div class="content">
                <h2>Welcome, {{ $user->fname }}! ✨</h2>
                <p class="main-text">To finish setting up your account and get started, please enter this unique 6-digit code on the verification screen.</p>
                
                <div class="otp-container">
                    @php $digits = str_split((string)$token); @endphp
                    @foreach($digits as $digit)
                        <span class="otp-digit">{{ $digit }}</span>
                    @endforeach
                </div>
                
                <p class="sub-text">For your security, this code will expire shortly. If you did not make this request, just ignore this email.</p>
            </div>
            
            <div class="footer">
                <p>&copy; {{ date('Y') }} GrapeTask.co. All rights reserved.</p>
            </div>
        </div>
    </div>
</body>
</html>