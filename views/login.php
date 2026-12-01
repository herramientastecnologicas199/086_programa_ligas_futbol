<div class="login-stage">
    <div class="login-pitch" aria-hidden="true">
        <div class="pitch-field">
            <svg class="pitch-svg pitch-svg-landscape" viewBox="0 0 105 68" preserveAspectRatio="none">
                <g fill="none" stroke="rgba(255,255,255,.82)" stroke-width="0.45" vector-effect="non-scaling-stroke">
                    <rect x="1" y="1" width="103" height="66" />
                    <line x1="52.5" y1="1" x2="52.5" y2="67" />
                    <circle cx="52.5" cy="34" r="9.15" />
                    <rect x="1" y="13.84" width="16.5" height="40.32" />
                    <rect x="87.5" y="13.84" width="16.5" height="40.32" />
                    <rect x="1" y="24.84" width="5.5" height="18.32" />
                    <rect x="98.5" y="24.84" width="5.5" height="18.32" />
                    <path d="M 17.5 26.69 A 9.15 9.15 0 0 1 17.5 41.31" />
                    <path d="M 87.5 26.69 A 9.15 9.15 0 0 0 87.5 41.31" />
                    <path d="M 1 2 A 1 1 0 0 0 2 1" />
                    <path d="M 103 1 A 1 1 0 0 0 104 2" />
                    <path d="M 104 66 A 1 1 0 0 0 103 67" />
                    <path d="M 2 67 A 1 1 0 0 0 1 66" />
                    <rect x="0.2" y="30.34" width="0.8" height="7.32" />
                    <rect x="104" y="30.34" width="0.8" height="7.32" />
                </g>
                <g fill="rgba(255,255,255,.82)">
                    <circle cx="52.5" cy="34" r="0.55" />
                    <circle cx="12" cy="34" r="0.55" />
                    <circle cx="93" cy="34" r="0.55" />
                </g>
            </svg>
            <svg class="pitch-svg pitch-svg-portrait" viewBox="0 0 68 105" preserveAspectRatio="none">
                <g fill="none" stroke="rgba(255,255,255,.82)" stroke-width="0.45" vector-effect="non-scaling-stroke">
                    <rect x="1" y="1" width="66" height="103" />
                    <line x1="1" y1="52.5" x2="67" y2="52.5" />
                    <circle cx="34" cy="52.5" r="9.15" />
                    <rect x="13.84" y="1" width="40.32" height="16.5" />
                    <rect x="13.84" y="87.5" width="40.32" height="16.5" />
                    <rect x="24.84" y="1" width="18.32" height="5.5" />
                    <rect x="24.84" y="98.5" width="18.32" height="5.5" />
                    <path d="M 26.69 17.5 A 9.15 9.15 0 0 0 41.31 17.5" />
                    <path d="M 26.69 87.5 A 9.15 9.15 0 0 1 41.31 87.5" />
                    <path d="M 1 2 A 1 1 0 0 0 2 1" />
                    <path d="M 66 1 A 1 1 0 0 1 67 2" />
                    <path d="M 67 103 A 1 1 0 0 1 66 104" />
                    <path d="M 2 104 A 1 1 0 0 1 1 103" />
                    <rect x="30.34" y="0.2" width="7.32" height="0.8" />
                    <rect x="30.34" y="104" width="7.32" height="0.8" />
                </g>
                <g fill="rgba(255,255,255,.82)">
                    <circle cx="34" cy="52.5" r="0.55" />
                    <circle cx="34" cy="12" r="0.55" />
                    <circle cx="34" cy="93" r="0.55" />
                </g>
            </svg>
        </div>
        <span class="pitch-glow"></span>
    </div>
    <section class="login-panel" aria-label="Inicio de sesión">
        <div class="login-panel-inner">
            <div class="login-brand">
                <h1>Gestión de torneos</h1>
            </div>
            <p class="login-lead">Acceso privado para armar el campeonato, las nóminas y los resultados.</p>
            <form class="stack login-form" method="post" action="<?= e(url('/login')) ?>">
                <?= csrf_field() ?>
                <label class="field">
                    <span>Usuario</span>
                    <input name="username" autocomplete="username" required autofocus>
                </label>
                <label class="field">
                    <span>Clave</span>
                    <input name="password" type="password" autocomplete="current-password" required>
                </label>
                <button class="btn btn-primary login-submit" type="submit">Entrar al campo</button>
            </form>
        </div>
    </section>
</div>
