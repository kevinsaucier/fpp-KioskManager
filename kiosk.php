<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">
    <title>Kiosk Manager</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #101418;
            color: #f0f0f0;
            font-family: Arial, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            text-align: center;
            overflow: hidden;
        }

        h1 {
            font-size: clamp(32px, 6vw, 96px);
            margin: 0 0 20px;
        }

        .status {
            color: #6bcf85;
            font-size: clamp(20px, 3vw, 48px);
        }

        .version {
            color: #999;
            margin-top: 24px;
            font-size: 18px;
        }
    </style>
</head>
<body>
    <main>
        <h1>Kiosk Manager</h1>
        <div class="status">Local Display Ready</div>
        <div class="version">Development Build 0.1.0</div>
    </main>
</body>
</html>
