<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | BOXIPAGO</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            color-scheme: light;
            --brand-blue: #10287f;
            --panel-bg: #f7f7f7;
            --frame: #060b17;
            --title: #111111;
            --text: #1a1a1a;
            --muted: #666666;
            --button: #d26100;
            --button-dark: #bb5600;
            --danger: #9f1f00;
            --field-bg: #c8c1c1;
            --field-text: #363636;
            --phi: 1.618;
            --fib-5: 5px;
            --fib-8: 8px;
            --fib-13: 13px;
            --fib-21: 21px;
            --fib-34: 34px;
            --fib-55: 55px;
            --fib-89: 89px;
            --fib-144: 144px;
            --fib-233: 233px;
            --fib-377: 377px;
        }

        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            min-height: 100%;
            font-family: "Poppins", "Segoe UI", sans-serif;
            color: var(--text);
            background:
                radial-gradient(circle at top, rgba(16, 40, 127, 0.08), transparent 42%),
                #eef1f6;
        }

        body {
            min-height: 100dvh;
        }

        .login-page {
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0;
        }

        .login-frame {
            width: 100%;
            min-height: 100dvh;
            display: grid;
            grid-template-columns: minmax(0, 1.618fr) minmax(0, 1fr);
            border: var(--fib-5) solid var(--frame);
            background: #ffffff;
            overflow: hidden;
            box-shadow: 0 var(--fib-21) var(--fib-55) rgba(6, 11, 23, 0.12);
        }

        .brand-side {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: var(--fib-55);
            background: var(--brand-blue);
        }

        .brand-mark {
            margin: 0;
            color: #ffffff;
            font-size: clamp(var(--fib-55), 8vw, var(--fib-89));
            font-weight: 800;
            letter-spacing: -0.05em;
            line-height: 0.89;
            text-align: center;
        }

        .login-side {
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--panel-bg);
        }

        .login-panel {
            width: 100%;
            max-width: var(--fib-377);
            padding: var(--fib-55) var(--fib-34);
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .login-panel h1 {
            margin: 0 0 var(--fib-21);
            color: var(--title);
            font-size: var(--fib-34);
            line-height: 1.15;
            font-weight: 800;
        }

        .form-copy {
            margin: 0 0 var(--fib-21);
            color: var(--muted);
            font-size: var(--fib-13);
            line-height: 1.618;
        }

        .field {
            margin-bottom: var(--fib-21);
        }

        .field:last-of-type {
            margin-bottom: var(--fib-34);
        }

        .field label {
            display: block;
            margin-bottom: var(--fib-8);
            color: var(--title);
            font-size: var(--fib-21);
            font-weight: 700;
        }

        .field input {
            width: 100%;
            border: 1px solid transparent;
            border-radius: var(--fib-34);
            padding: var(--fib-13) var(--fib-21);
            background: var(--field-bg);
            color: var(--field-text);
            font-size: var(--fib-21);
            line-height: 1;
            text-align: center;
            transition: border-color 0.2s ease, box-shadow 0.2s ease, transform 0.2s ease;
        }

        .field input:focus {
            outline: none;
            border-color: var(--brand-blue);
            box-shadow: 0 0 0 var(--fib-5) rgba(16, 40, 127, 0.16);
            transform: translateY(-1px);
        }

        .field input::placeholder {
            color: var(--field-text);
            opacity: 1;
        }

        .error-box {
            margin-bottom: var(--fib-21);
            border: 1px solid rgba(159, 31, 0, 0.18);
            border-radius: var(--fib-21);
            padding: var(--fib-13) var(--fib-21);
            background: rgba(159, 31, 0, 0.07);
            color: var(--danger);
            font-size: var(--fib-13);
            line-height: 1.618;
        }

        .error-text {
            margin-top: var(--fib-8);
            color: var(--danger);
            font-size: var(--fib-13);
            font-weight: 600;
        }

        .submit-button {
            width: 100%;
            border: 0;
            border-radius: var(--fib-34);
            padding: var(--fib-13) var(--fib-21);
            background: linear-gradient(135deg, var(--button) 0%, var(--button-dark) 100%);
            color: #111111;
            font-size: var(--fib-21);
            font-weight: 500;
            cursor: pointer;
            transition: transform 0.2s ease, filter 0.2s ease;
        }

        .submit-button:hover {
            filter: brightness(1.04);
            transform: translateY(-1px);
        }

        @media (max-width: 920px) {
            .login-page {
                padding: 0;
            }

            .login-frame {
                width: 100%;
                min-height: 100dvh;
                grid-template-columns: 1fr;
                border: 0;
                box-shadow: none;
            }

            .brand-side {
                min-height: var(--fib-233);
                padding: var(--fib-34) var(--fib-21);
            }

            .login-side {
                padding: var(--fib-21) 0 var(--fib-34);
            }

            .login-panel {
                max-width: var(--fib-377);
                padding: 0 var(--fib-21);
            }
        }

        @media (max-width: 520px) {
            .brand-mark {
                font-size: clamp(var(--fib-34), 17vw, var(--fib-55));
            }
        }
    </style>
</head>
<body>
    <main class="login-page">
        <div class="login-frame">
            <section class="brand-side" aria-label="Marca BOXIPAGO">
                <h1 class="brand-mark">BoxiPago</h1>
            </section>

            <section class="login-side">
                <div class="login-panel">
                    <h1>Iniciar sesion</h1>
                    <p class="form-copy">Ingresa tus credenciales para acceder al ERP.</p>

                    @if ($errors->any())
                        <div class="error-box">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login.store') }}">
                        @csrf

                        <div class="field">
                            <label for="tcCorreo">Colocar Correo</label>
                            <input
                                id="tcCorreo"
                                type="email"
                                name="tcCorreo"
                                value="{{ old('tcCorreo') }}"
                                placeholder="Correo"
                                autocomplete="email"
                                required
                            >
                            @error('tcCorreo')
                                <div class="error-text">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="field">
                            <label for="tcPassword">Colocar Contrasena</label>
                            <input
                                id="tcPassword"
                                type="password"
                                name="tcPassword"
                                placeholder="Contrasena"
                                autocomplete="current-password"
                                required
                            >
                            @error('tcPassword')
                                <div class="error-text">{{ $message }}</div>
                            @enderror
                        </div>

                        <button class="submit-button" type="submit">Ingresar</button>
                    </form>
                </div>
            </section>
        </div>
    </main>
</body>
</html>
