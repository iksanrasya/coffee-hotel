<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - Coffee Hotel</title>
    <style>
        * {
            box-sizing: border-box
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 20px;
            background: #f6f7f3;
            color: #26372d;
            font-family: Inter, ui-sans-serif, system-ui, sans-serif
        }

        .card {
            width: min(440px, 100%);
            background: white;
            border: 1px solid #e1e7e1;
            border-radius: 18px;
            padding: 30px;
            box-shadow: 0 12px 35px rgba(31, 63, 43, .07)
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 24px;
            font-size: 21px;
            font-weight: 800
        }

        .mark {
            width: 42px;
            height: 42px;
            display: grid;
            place-items: center;
            border-radius: 12px;
            background: #23543a;
            color: white
        }

        h1 {
            margin: 0 0 6px;
            font-size: 26px
        }

        .muted {
            color: #7a867e;
            margin-bottom: 22px
        }

        .field {
            display: grid;
            gap: 7px;
            margin-top: 15px
        }

        input {
            width: 100%;
            padding: 11px 12px;
            border: 1px solid #d8e0da;
            border-radius: 9px;
            font: inherit
        }

        .button {
            width: 100%;
            border: 0;
            border-radius: 9px;
            padding: 12px;
            margin-top: 20px;
            background: #23543a;
            color: white;
            font: inherit;
            font-weight: 700;
            cursor: pointer
        }

        .error {
            margin-top: 7px;
            color: #ad4938;
            font-size: 13px
        }

        .message {
            margin: 12px 0;
            padding: 11px 12px;
            border-radius: 9px;
            background: #fff0ed;
            color: #9d3e2e
        }

        a {
            color: #23543a;
            font-weight: 650
        }

        .foot {
            margin: 20px 0 0;
            text-align: center;
            color: #69786d;
            font-size: 14px
        }
    </style>
</head>

<body>
    <main class="card">
        <div class="brand">
            <div class="mark">CH</div><span>Coffee Hotel</span>
        </div>
        <h1>Masuk ke akun</h1>
        <div class="muted">Gunakan akun pembeli, kasir, atau admin Anda.</div>
        @if ($errors->any())
            <div class="message" role="alert">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ route('login.store') }}">
            @csrf
            <div class="field"><label for="email">Email</label><input id="email" name="email" type="email"
                    value="{{ old('email') }}" autocomplete="username" required autofocus></div>
            <div class="field"><label for="password">Kata sandi</label><input id="password" name="password"
                    type="password" autocomplete="current-password" required></div>
            <label style="display:flex;align-items:center;gap:8px;margin-top:14px;font-size:14px"><input type="checkbox"
                    name="remember" value="1" style="width:auto"> Ingat saya</label>
            <button class="button" type="submit">Masuk</button>
        </form>
        <p class="foot">Belum punya akun pembeli? <a href="{{ route('register') }}">Daftar</a></p>
    </main>
</body>

</html>
