<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pronto - OTP Verification</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background-color: #f5f5f5;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 600px;
            margin: 40px auto;
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #ffffff;
            padding: 30px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 28px;
            font-weight: 600;
        }
        .content {
            padding: 40px 30px;
        }
        .greeting {
            font-size: 16px;
            color: #333333;
            margin-bottom: 20px;
            line-height: 1.6;
        }
        .otp-section {
            background-color: #f9f9f9;
            border: 2px dashed #667eea;
            border-radius: 6px;
            padding: 25px;
            margin: 30px 0;
            text-align: center;
        }
        .otp-label {
            font-size: 14px;
            color: #666666;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .otp-code {
            font-size: 36px;
            font-weight: bold;
            color: #667eea;
            letter-spacing: 8px;
            font-family: 'Courier New', monospace;
            margin: 0;
        }
        .info {
            background-color: #e8f4f8;
            border-left: 4px solid #667eea;
            padding: 15px;
            margin: 25px 0;
            border-radius: 4px;
            font-size: 14px;
            color: #555555;
            line-height: 1.6;
        }
        .footer {
            background-color: #f9f9f9;
            padding: 20px 30px;
            text-align: center;
            font-size: 12px;
            color: #999999;
            border-top: 1px solid #eeeeee;
        }
        .footer a {
            color: #667eea;
            text-decoration: none;
        }
        .verify-text {
            color: #333333;
            margin-bottom: 15px;
            font-size: 15px;
            line-height: 1.6;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🧹 Pronto</h1>
            <p style="margin: 5px 0; opacity: 0.9;">Professional Maid Hiring</p>
        </div>

        <div class="content">
            <p class="greeting">Hello,</p>

            <p class="verify-text">
                You requested a one-time password (OTP) to verify your phone number <strong>{{ $phone }}</strong> on Pronto.
                Use the code below to complete your verification:
            </p>

            <div class="otp-section">
                <div class="otp-label">Your OTP Code</div>
                <p class="otp-code">{{ $otp }}</p>
            </div>

            <div class="info">
                <strong>⏱️ Important:</strong> This OTP will expire in <strong>10 minutes</strong>. Do not share this code with anyone.
            </div>

            <p class="verify-text">
                If you didn't request this code, please ignore this email or contact our support team immediately.
            </p>

            <p class="verify-text" style="margin-top: 30px;">
                Best regards,<br>
                <strong>The Pronto Team</strong><br>
                Professional Maid Hiring Platform
            </p>
        </div>

        <div class="footer">
            <p>
                © {{ date('Y') }} Pronto. All rights reserved. | 
                <a href="https://pronto.com/privacy">Privacy Policy</a> | 
                <a href="https://pronto.com/terms">Terms of Service</a>
            </p>
            <p>
                This is an automated email. Please do not reply directly to this message.
            </p>
        </div>
    </div>
</body>
</html>
