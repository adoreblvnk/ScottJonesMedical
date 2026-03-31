<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <style>
        @import url('https://api.fontshare.com/v2/css?f[]=cabinet-grotesk@800,500,700,400&f[]=instrument-serif@400&display=swap');
        body {
            font-family: 'Cabinet Grotesk', Arial, sans-serif;
            background-color: #F4F4F0;
            color: #121212;
            padding: 40px 20px;
            margin: 0;
        }
        .container {
            max-width: 500px;
            margin: 0 auto;
            background-color: #ffffff;
            border: 3px solid #121212;
            padding: 40px;
            box-shadow: 8px 8px 0px #121212;
        }
        h1 {
            font-family: 'Cabinet Grotesk', Arial, sans-serif;
            font-size: 28px;
            margin-top: 0;
            text-transform: uppercase;
            letter-spacing: -0.5px;
            border-bottom: 3px solid #121212;
            padding-bottom: 15px;
        }
        p {
            font-family: 'Instrument Serif', Georgia, serif;
            font-size: 20px;
            line-height: 1.6;
        }
        .accent {
            color: #E63946;
        }
        .btn {
            display: inline-block;
            background-color: #E63946;
            color: #ffffff !important;
            text-decoration: none;
            padding: 14px 28px;
            font-weight: bold;
            border: 2px solid #121212;
            box-shadow: 4px 4px 0px #121212;
            margin: 25px 0;
            font-family: 'Cabinet Grotesk', Arial, sans-serif;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 16px;
        }
        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 2px solid #121212;
            font-family: 'Cabinet Grotesk', Arial, sans-serif;
            font-size: 14px;
            color: #121212;
            font-weight: 500;
        }
        .raw-link {
            word-break: break-all;
            font-size: 14px;
            font-family: monospace;
            background: #F4F4F0;
            padding: 10px;
            border: 1px solid #121212;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Scott Jones <span class="accent">Medical</span></h1>
        <p>Hello,</p>
        <p>We received a request to reset the password for your account. Click the button below to choose a new, secure password.</p>
        
        <a href="<?= $reset_link ?>" class="btn">Reset Password</a>
        
        <p>If the button doesn't work, copy and paste this link into your browser:</p>
        <div class="raw-link"><?= $reset_link ?></div>
        
        <p>If you didn't request this, you can safely ignore this email.</p>
        
        <div class="footer">
            &copy; <?= date('Y') ?> Scott Jones Medical Group. All rights reserved.
        </div>
    </div>
</body>
</html>
