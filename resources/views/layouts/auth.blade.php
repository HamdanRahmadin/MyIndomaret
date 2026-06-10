<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'My Indomaret' }}</title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: radial-gradient(circle at 10% 20%, rgb(0, 95, 172) 0%, rgb(0, 48, 96) 90%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow-x: hidden;
            position: relative;
        }

        /* Decorative glowing circles */
        .glow-circle {
            position: absolute;
            width: 300px;
            height: 300px;
            border-radius: 50%;
            background: rgba(255, 68, 68, 0.15);
            filter: blur(80px);
            z-index: 0;
        }
        .glow-circle-1 {
            top: 10%;
            left: 15%;
        }
        .glow-circle-2 {
            bottom: 15%;
            right: 10%;
            background: rgba(0, 123, 255, 0.2);
            width: 400px;
            height: 400px;
        }

        .auth-container {
            z-index: 1;
            width: 100%;
            max-width: 450px;
            padding: 15px;
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.4);
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
            padding: 40px 30px;
            transition: all 0.3s ease;
        }

        .glass-card:hover {
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.25);
            transform: translateY(-2px);
        }

        .brand-logo {
            text-align: center;
            margin-bottom: 30px;
        }

        .brand-logo img {
            max-height: 50px;
            margin-bottom: 10px;
        }

        .brand-logo h1 {
            font-size: 1.6rem;
            font-weight: 700;
            color: #004b87;
            margin: 0;
            letter-spacing: -0.5px;
        }

        .brand-logo p {
            color: #6c757d;
            font-size: 0.9rem;
            margin-top: 5px;
        }

        .form-control {
            border-radius: 10px;
            padding: 12px 16px;
            border: 1px solid #dee2e6;
            background-color: rgba(255, 255, 255, 0.8);
            font-size: 0.95rem;
            transition: all 0.2s ease;
        }

        .form-control:focus {
            box-shadow: 0 0 0 4px rgba(0, 75, 135, 0.15);
            border-color: #004b87;
            background-color: #fff;
        }

        .btn-primary {
            background-color: #004b87;
            border-color: #004b87;
            border-radius: 10px;
            padding: 12px 20px;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.2s ease;
        }

        .btn-primary:hover, .btn-primary:focus {
            background-color: #003663;
            border-color: #003663;
            box-shadow: 0 5px 15px rgba(0, 75, 135, 0.3);
        }

        .input-group-text {
            border-radius: 10px 0 0 10px;
            background-color: rgba(255, 255, 255, 0.8);
            border-right: none;
            color: #6c757d;
        }

        .input-group .form-control {
            border-radius: 0 10px 10px 0;
            border-left: none;
        }

        .input-group:focus-within .input-group-text {
            border-color: #004b87;
            color: #004b87;
        }
    </style>
    @livewireStyles
</head>
<body>

    <div class="glow-circle glow-circle-1"></div>
    <div class="glow-circle glow-circle-2"></div>

    <div class="auth-container">
        {{ $slot }}
    </div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @livewireScripts
</body>
</html>
