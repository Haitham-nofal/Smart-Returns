<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Return Policy</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            text-align: left;
            padding: 30px;
            color: #333;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #2563eb;
            padding-bottom: 15px;
            margin-bottom: 25px;
        }
        .header h2 {
            margin: 0;
            color: #1e293b;
            font-size: 24px;
        }
        .header p {
            margin-top: 5px;
            color: #64748b;
            font-size: 14px;
        }
        .section {
            margin-bottom: 20px;
        }
        .title {
            font-weight: bold;
            color: #2563eb;
            font-size: 16px;
            margin-bottom: 5px;
        }
        .content {
            font-size: 14px;
            line-height: 1.6;
            color: #334155;
        }
    </style>
</head>
<body>

    <div class="header">
        <h2>Return & Refund Policy</h2>
        <p>Version: v{{ $policy->version }}</p>
    </div>

    <div class="section">
        <div class="title">Return & Refund Period:</div>
        <div class="content">
            <p><strong>Return Period:</strong> {{ $policy->return_days }} Days</p>
            <p><strong>Refund Period:</strong> {{ $policy->refund_days }} Days</p>
        </div>
    </div>

    <div class="section">
        <div class="title">Accepted Return Conditions:</div>
        <div class="content">
            <p>{{ is_array($policy->conditions) ? implode(', ', $policy->conditions) : $policy->conditions }}</p>
        </div>
    </div>

    <div class="section">
        <div class="title">Policy Details:</div>
        <div class="content">
            <p>{{ $policy->policy_text_en ?? $policy->policy_text_ar }}</p>
        </div>
    </div>

</body>
</html>
