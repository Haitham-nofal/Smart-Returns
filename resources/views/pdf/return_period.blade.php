<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Return Period Policy</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 30px; color: #333; }
        .header { border-bottom: 2px solid #2563eb; padding-bottom: 10px; margin-bottom: 20px; }
        .title { font-weight: bold; color: #2563eb; font-size: 16px; margin-bottom: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <h2>Return & Refund Period Policy</h2>
        <p>Version: v{{ $policy->version }}</p>
    </div>
    <div class="title">Details:</div>
    <p><strong>Return Days Allowed:</strong> {{ $policy->return_days }} Days</p>
    <p><strong>Refund Days Allowed:</strong> {{ $policy->refund_days }} Days</p>
</body>
</html>
