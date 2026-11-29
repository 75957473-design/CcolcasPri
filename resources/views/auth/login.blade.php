<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'CColcas') }} - Acceso</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-page">
    <div class="auth-container">
        {{-- Logo / Brand --}}
        <div class="auth-brand">
            <a href="{{ route('home') }}" class="auth-logo" aria-label="CColcas - Inicio">
                <svg class="auth-logo-icon" viewBox="0 0 40 40" fill="none" aria-hidden="true">
                    <rect width="40" height="40" rx="8" fill="#800020"/>
                    <text x="50%" y="55%" dominant-baseline="middle" text-anchor="middle"
                          font-family="system-ui, sans-serif" font-size="18" font-weight="800" fill="#ffd700">CC</text>
                </svg>
                <span class="auth-logo-text">CColcas</span>
            </a>
            <p class="auth-tagline">Productos de limpieza premium</p>
        </div>

        {{-- Tabs de navegación --}}
        <div class="auth-tabs" role="tablist" aria-label="Opciones de acceso">
            <button
                role="tab"
                id="tab-login"
                class="auth-tab {{ request()->routeIs('login') ? 'active' : '' }}"
                data-tab="login"
                aria-selected="{{ request()->routeIs('login') ? 'true' : 'false' }}"
                aria-controls="panel-login"
                {{ request()->routeIs('register') ? 'tabindex="-1"' : '' }}
                data-cy="tab-login">
                <svg class="tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
                    <polyline points="10 17 15 12 10 7"/>
                    <line x1="15" y1="12" x2="3" y2="12"/>
                </svg>
                Iniciar Sesión
            </button>
            <button
                role="tab"
                id="tab-register"
                class="auth-tab {{ request()->routeIs('register') ? 'active' : '' }}"
                data-tab="register"
                aria-selected="{{ request()->routeIs('register') ? 'true' : 'false' }}"
                aria-controls="panel-register"
                {{ request()->routeIs('login') ? 'tabindex="-1"' : '' }}
                data-cy="tab-register">
                <svg class="tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                    <circle cx="9" cy="7" r="4"/>
                    <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                </svg>
                Crear Cuenta
            </button>
        </div>

        {{-- Indicador deslizante de tab activo --}}
        <div class="auth-tab-indicator" aria-hidden="true"></div>

        {{-- Paneles de contenido --}}
        <div class="auth-panels">
            {{-- Panel Login --}}
            <div
                role="tabpanel"
                id="panel-login"
                class="auth-panel {{ request()->routeIs('login') ? 'active' : '' }}"
                aria-labelledby="tab-login"
                {{ request()->routeIs('register') ? 'hidden' : '' }}>
                <form method="POST" action="{{ route('login.post') }}" class="auth-form" novalidate>
                    @csrf

                    {{-- Email --}}
                    <div class="form-group">
                        <label for="email" class="form-label">Correo electrónico</label>
                        <div class="input-wrapper">
                            <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                                <polyline points="22,6 12,13 2,6"/>
                            </svg>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                class="form-input @error('email') is-invalid @enderror"
                                value="{{ old('email') }}"
                                placeholder="tu@email.com"
                                autocomplete="email"
                                required
                                aria-describedby="{{ $errors->has('email') ? 'email-error' : 'email-hint' }}"
                                data-cy="input-email">
                        </div>
                        @error('email')
                            <span id="email-error" class="form-error" role="alert">{{ $message }}</span>
                        @else
                            <span id="email-hint" class="form-hint">Usaremos este email para tu cuenta</span>
                        @enderror
                    </div>

                    {{-- Password --}}
                    <div class="form-group">
                        <label for="password" class="form-label">Contraseña</label>
                        <div class="input-wrapper">
                            <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                            </svg>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="form-input @error('password') is-invalid @enderror"
                                placeholder="••••••••"
                                autocomplete="current-password"
                                required
                                aria-describedby="{{ $errors->has('password') ? 'password-error' : 'password-hint' }}"
                                data-cy="input-password">
                            <button type="button" class="toggle-password" aria-label="Mostrar/ocultar contraseña" tabindex="-1">
                                <svg class="eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                                <svg class="eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/>
                                    <line x1="1" y1="1" x2="23" y2="23"/>
                                </svg>
                            </button>
                        </div>
                        @error('password')
                            <span id="password-error" class="form-error" role="alert">{{ $message }}</span>
                        @else
                            <span id="password-hint" class="form-hint">Mínimo 8 caracteres</span>
                        @enderror
                    </div>

                    {{-- Remember me --}}
                    <div class="form-group form-row">
                        <label class="checkbox-wrapper">
                            <input type="checkbox" name="remember" id="remember" value="1">
                            <span class="checkmark"></span>
                            Recordarme
                        </label>
                        <a href="#" class="forgot-password">¿Olvidaste tu contraseña?</a>
                    </div>

                    {{-- Submit --}}
                    <button type="submit" class="btn btn-primary btn-block btn-login" data-cy="btn-login">
                        <span class="btn-text">Iniciar Sesión</span>
                        <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
                            <polyline points="10 17 15 12 10 7"/>
                            <line x1="15" y1="12" x2="3" y2="12"/>
                        </svg>
                    </button>
                </form>
            </div>

            {{-- Panel Register --}}
            <div
                role="tabpanel"
                id="panel-register"
                class="auth-panel {{ request()->routeIs('register') ? 'active' : '' }}"
                aria-labelledby="tab-register"
                {{ request()->routeIs('login') ? 'hidden' : '' }}>
                <form method="POST" action="{{ route('register.post') }}" class="auth-form" novalidate>
                    @csrf

                    {{-- Name --}}
                    <div class="form-group">
                        <label for="name" class="form-label">Nombre completo</label>
                        <div class="input-wrapper">
                            <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                <circle cx="12" cy="7" r="4"/>
                            </svg>
                            <input
                                type="text"
                                id="name"
                                name="name"
                                class="form-input @error('name') is-invalid @enderror"
                                value="{{ old('name') }}"
                                placeholder="Juan Pérez"
                                autocomplete="name"
                                required
                                aria-describedby="{{ $errors->has('name') ? 'name-error' : 'name-hint' }}"
                                data-cy="input-name">
                        </div>
                        @error('name')
                            <span id="name-error" class="form-error" role="alert">{{ $message }}</span>
                        @else
                            <span id="name-hint" class="form-hint">Tu nombre completo</span>
                        @enderror
                    </div>

                    {{-- Email --}}
                    <div class="form-group">
                        <label for="email_reg" class="form-label">Correo electrónico</label>
                        <div class="input-wrapper">
                            <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                                <polyline points="22,6 12,13 2,6"/>
                            </svg>
                            <input
                                type="email"
                                id="email_reg"
                                name="email"
                                class="form-input @error('email') is-invalid @enderror"
                                value="{{ old('email') }}"
                                placeholder="tu@email.com"
                                autocomplete="email"
                                required
                                aria-describedby="{{ $errors->has('email') ? 'email-reg-error' : 'email-reg-hint' }}"
                                data-cy="input-email">
                        </div>
                        @error('email')
                            <span id="email-reg-error" class="form-error" role="alert">{{ $message }}</span>
                        @else
                            <span id="email-reg-hint" class="form-hint">Tu email de acceso</span>
                        @enderror
                    </div>

                    {{-- Phone --}}
                    <div class="form-group">
                        <label for="phone" class="form-label">Teléfono (opcional)</label>
                        <div class="input-wrapper">
                            <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                            </svg>
                            <input
                                type="tel"
                                id="phone"
                                name="phone"
                                class="form-input @error('phone') is-invalid @enderror"
                                value="{{ old('phone') }}"
                                placeholder="+51 999 888 777"
                                autocomplete="tel"
                                aria-describedby="{{ $errors->has('phone') ? 'phone-error' : 'phone-hint' }}">
                        </div>
                        @error('phone')
                            <span id="phone-error" class="form-error" role="alert">{{ $message }}</span>
                        @else
                            <span id="phone-hint" class="form-hint">Para notificaciones de pedidos</span>
                        @enderror
                    </div>

                    {{-- Address --}}
                    <div class="form-group">
                        <label for="address" class="form-label">Dirección (opcional)</label>
                        <div class="input-wrapper">
                            <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                                <circle cx="12" cy="10" r="3"/>
                            </svg>
                            <textarea
                                id="address"
                                name="address"
                                class="form-input form-textarea @error('address') is-invalid @enderror"
                                placeholder="Av. Principal 123, Urbanización, Ciudad"
                                autocomplete="street-address"
                                rows="3"
                                aria-describedby="{{ $errors->has('address') ? 'address-error' : 'address-hint' }}">{{ old('address') }}</textarea>
                        </div>
                        @error('address')
                            <span id="address-error" class="form-error" role="alert">{{ $message }}</span>
                        @else
                            <span id="address-hint" class="form-hint">Para envío de pedidos</span>
                        @enderror
                    </div>

                    {{-- Password --}}
                    <div class="form-group">
                        <label for="password_reg" class="form-label">Contraseña</label>
                        <div class="input-wrapper">
                            <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                            </svg>
                            <input
                                type="password"
                                id="password_reg"
                                name="password"
                                class="form-input @error('password') is-invalid @enderror"
                                placeholder="••••••••"
                                autocomplete="new-password"
                                required
                                aria-describedby="{{ $errors->has('password') ? 'password-reg-error' : 'password-reg-hint' }}"
                                data-cy="input-password">
                            <button type="button" class="toggle-password" aria-label="Mostrar/ocultar contraseña" tabindex="-1">
                                <svg class="eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                                <svg class="eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/>
                                    <line x1="1" y1="1" x2="23" y2="23"/>
                                </svg>
                            </button>
                        </div>
                        @error('password')
                            <span id="password-reg-error" class="form-error" role="alert">{{ $message }}</span>
                        @else
                            <span id="password-reg-hint" class="form-hint">Mínimo 8 caracteres</span>
                        @enderror
                    </div>

                    {{-- Confirm Password --}}
                    <div class="form-group">
                        <label for="password_confirmation" class="form-label">Confirmar contraseña</label>
                        <div class="input-wrapper">
                            <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                                <path d="M9 12l2 2 4-4"/>
                            </svg>
                            <input
                                type="password"
                                id="password_confirmation"
                                name="password_confirmation"
                                class="form-input @error('password_confirmation') is-invalid @enderror"
                                placeholder="••••••••"
                                autocomplete="new-password"
                                required
                                aria-describedby="{{ $errors->has('password_confirmation') ? 'password-confirm-error' : 'password-confirm-hint' }}"
                                data-cy="input-confirm-password">
                        </div>
                        @error('password_confirmation')
                            <span id="password-confirm-error" class="form-error" role="alert">{{ $message }}</span>
                        @else
                            <span id="password-confirm-hint" class="form-hint">Repite la contraseña</span>
                        @enderror
                    </div>

                    {{-- Submit --}}
                    <button type="submit" class="btn btn-primary btn-block btn-register" data-cy="btn-registrar">
                        <span class="btn-text">Crear Cuenta</span>
                        <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                            <circle cx="9" cy="7" r="4"/>
                            <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                        </svg>
                    </button>
                </form>
            </div>
        </div>

        {{-- Footer auth --}}
        <div class="auth-footer">
            <p>¿No tienes cuenta? <a href="{{ route('register') }}">Regístrate gratis</a></p>
            <p>¿Ya tienes cuenta? <a href="{{ route('login') }}">Inicia sesión</a></p>
        </div>
    </div>

    {{-- Toast container --}}
    <div id="toast-container" class="toast-container" role="region" aria-live="polite" aria-label="Notificaciones"></div>

    @viteReactRefresh
    <script>
        // Inicializar módulos de autenticación
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof AuthManager !== 'undefined') {
                window.authManager = new AuthManager();
                window.authManager.init();
            }
        });
    </script>
</body>
</html>