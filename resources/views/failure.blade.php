<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Failed - ePay</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        .container {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            text-align: center;
            max-width: 500px;
        }
        .error-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 1rem;
            background: #ef4444;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2.5rem;
        }
        h1 {
            color: #ef4444;
            margin: 0 0 1rem;
        }
        p {
            color: #6b7280;
            margin: 0.5rem 0;
        }
        .button {
            display: inline-block;
            margin-top: 1.5rem;
            padding: 0.75rem 1.5rem;
            background: #f5576c;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background 0.3s;
        }
        .button:hover {
            background: #e0485c;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="error-icon">✗</div>
        <h1>Payment Failed</h1>
        <p>Your payment could not be processed.</p>
        @if(isset($data['reason']))
            <p><strong>Reason:</strong> {{ $data['reason'] }}</p>
        @endif
        @if(isset($data['invoiceId']))
            <p><strong>Invoice ID:</strong> {{ $data['invoiceId'] }}</p>
        @endif
        <a href="/" class="button">Return to Home</a>
    </div>
</body>
</html>

