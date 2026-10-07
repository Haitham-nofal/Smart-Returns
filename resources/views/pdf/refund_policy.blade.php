<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Refund Policy</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 30px; color: #333; }
        .header { border-bottom: 2px solid #2563eb; padding-bottom: 10px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="header">
        <h2>Refund Policy</h2>
        <p>Version: v{{ $policy->version }}</p>
    </div>
    <p>Refunds are processed within {{ $policy->refund_days }} business days upon receiving the returned item.</p>
</body>
</html>
