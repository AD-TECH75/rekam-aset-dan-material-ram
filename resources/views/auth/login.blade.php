<!doctype html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="dark">
    <title>Masuk - {{ config('app.name') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: "Poppins", sans-serif;
        }

        body {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background-color: #0a0a0a;
        }

        .wrapper {
            position: relative;
            width: 750px;
            height: 450px;
            background: transparent;
            border: 2px solid #00aaff;
            box-shadow: 0 0 25px #00aaff;
            overflow: hidden;
        }

        .wrapper .form-box {
            position: absolute;
            top: 0;
            width: 50%;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .wrapper .form-box.login {
            left: 0;
            padding: 0 60px 0 40px;
        }

        .form-box h2 {
            font-size: 32px;
            color: white;
            text-align: center;
        }

        .form-subtitle {
            display: none;
            margin-top: 4px;
            font-size: 14px;
            color: #9fd8ff;
            text-align: center;
        }

        .form-box .input-box {
            position: relative;
            width: 100%;
            height: 50px;
            margin: 25px 0;
        }

        .input-box input {
            width: 100%;
            height: 100%;
            background: transparent;
            border: none;
            outline: none;
            border-bottom: 2px solid white;
            padding-right: 23px;
            font-size: 16px;
            color: white;
            font-weight: 500;
            transition: 0.3s;
        }

        .input-box input:focus,
        .input-box input:not(:placeholder-shown) {
            border-bottom-color: #00aaff;
        }

        .input-box label {
            position: absolute;
            top: 50%;
            left: 0;
            transform: translateY(-50%);
            color: white;
            pointer-events: none;
            transition: 0.3s;
        }

        .input-box input:focus~label,
        .input-box input:not(:placeholder-shown)~label {
            top: -5px;
            color: #00aaff;
        }

        .input-box i {
            position: absolute;
            top: 50%;
            right: 0;
            transform: translateY(-50%);
            font-size: 18px;
            color: white;
            transition: 0.3s;
        }

        .input-box input:focus~i,
        .input-box input:not(:placeholder-shown)~i {
            color: #00aaff;
        }

        /* Autofill browser: pertahankan tampilan gelap dan angkat label */
        .input-box input:-webkit-autofill {
            -webkit-text-fill-color: #fff;
            -webkit-box-shadow: 0 0 0 1000px #0a0a0a inset;
            caret-color: #fff;
        }

        .input-box input:-webkit-autofill~label {
            top: -5px;
            color: #00aaff;
        }

        .remember {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: -5px 0 20px;
            font-size: 14px;
            color: white;
            cursor: pointer;
            user-select: none;
        }

        .remember input {
            width: 16px;
            height: 16px;
            accent-color: #00aaff;
            cursor: pointer;
        }

        .btn {
            position: relative;
            width: 100%;
            height: 45px;
            background: transparent;
            border: 2px solid #00aaff;
            outline: none;
            border-radius: 40px;
            cursor: pointer;
            font-size: 16px;
            color: white;
            font-weight: 600;
            z-index: 1;
            overflow: hidden;
        }

        .btn::before {
            content: "";
            position: absolute;
            top: -100%;
            left: 0;
            width: 100%;
            height: 300%;
            background: linear-gradient(#003366, #00aaff, #003366);
            z-index: -1;
            transition: 0.3s;
        }

        .btn:hover::before {
            top: 0;
        }

        .btn:focus-visible {
            box-shadow: 0 0 0 3px rgba(0, 170, 255, 0.45);
        }

        .wrapper .info-text {
            position: absolute;
            top: 0;
            width: 50%;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .wrapper .info-text.login {
            right: 0;
            text-align: right;
            padding: 0 40px 60px 150px;
        }

        .info-text h2 {
            font-size: 36px;
            color: white;
            line-height: 1.3;
            text-transform: uppercase;
        }

        .info-text p {
            font-size: 16px;
            color: white;
        }

        .wrapper .bg-animate {
            position: absolute;
            top: -4px;
            right: 0;
            width: 850px;
            height: 600px;
            background: linear-gradient(45deg, #003366, #0066cc);
            border-bottom: 3px solid #00aaff;
            transform: rotate(10deg) skewY(40deg);
            transform-origin: bottom right;
        }

        .error-msg {
            color: #ff4d4d;
            font-size: 14px;
            text-align: center;
            margin: 12px 0;
            opacity: 0;
            animation: fadeIn 0.3s ease forwards;
        }

        @keyframes fadeIn {
            to {
                opacity: 1;
            }
        }

        /* Layar kecil: satu kolom, panel sambutan disembunyikan */
        @media (max-width: 760px) {
            body {
                padding: 24px 16px;
            }

            .wrapper {
                width: 100%;
                max-width: 420px;
                height: auto;
            }

            .wrapper .form-box.login {
                position: static;
                width: 100%;
                height: auto;
                padding: 40px 28px;
            }

            .wrapper .info-text,
            .wrapper .bg-animate {
                display: none;
            }

            .form-subtitle {
                display: block;
            }
        }
    </style>
</head>

<body>
    <div class="wrapper">
        <span class="bg-animate"></span>

        <div class="form-box login">
            <h2>Masuk</h2>
            <p class="form-subtitle">{{ config('app.name') }}</p>

            <form id="loginForm" action="{{ route('login.store') }}" method="post">
                @csrf

                <div class="input-box">
                    <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder=" "
                        autocomplete="username" autofocus required>
                    <label for="email">Email</label>
                    <i class="bi bi-envelope"></i>
                </div>

                <div class="input-box">
                    <input type="password" id="password" name="password" placeholder=" " autocomplete="current-password"
                        required>
                    <label for="password">Kata sandi</label>
                    <i class="bi bi-lock"></i>
                </div>

                <label class="remember">
                    <input type="checkbox" name="remember" value="1">
                    Ingat saya
                </label>

                <button type="submit" class="btn">Masuk</button>

                @if ($errors->any())
                    <div class="error-msg" role="alert">{{ $errors->first() }}</div>
                @endif
            </form>
        </div>

        <div class="info-text login">
            <h2>Selamat Datang!</h2>
            <p>Masuk untuk mengakses {{ config('app.name') }}.</p>
        </div>
    </div>
</body>

</html>
