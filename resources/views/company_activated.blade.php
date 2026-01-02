<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Company Activated</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 0;
            padding: 0;
        }
        .container {
            background-color: #ffffff;
            margin: 20px auto;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            max-width: 600px;
        }
        .header {
            text-align: center;
            padding-bottom: 20px;
        }
        .header h1 {
            color: #333333;
        }
        .content {
            font-size: 16px;
            line-height: 1.6;
            color: #333333;
        }
        .content p {
            margin: 10px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Company Activated</h1>
        </div>
        <div class="content">
            <p>Dear {{ $company->name }},</p>
            <p>We are pleased to inform you that your company has been successfully activated.</p>
            <p>Welcome aboard! We are excited to have you as part of our community.</p>
            <p>If you have any questions or need assistance, feel free to contact our support team.</p>
            <p>Best regards,</p>
        </div>
    </div>
</body>
</html>
