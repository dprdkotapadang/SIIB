<?php
session_start();
if (isset($_SESSION['login'])) {
    header("Location: index.php?page=dashboard");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SIIB DPRD Kota Padang</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Playfair+Display:ital,wght@0,600;1,600&display=swap" rel="stylesheet">
    <style>
        :root{
            --navy:#071a36;
            --navy-2:#0b2f5f;
            --blue:#1769aa;
            --gold:#e2b84b;
            --white:#fff;
            --muted:#64748b;
        }
        *{box-sizing:border-box}
        html,body{min-height:100%;margin:0}
        body{
            font-family:'Inter',sans-serif;
            background:#071a36;
            overflow-x:hidden;
        }
        .login-bg{
            min-height:100vh;
            position:relative;
            display:flex;
            align-items:center;
            padding:36px 20px;
            overflow:hidden;
            isolation:isolate;
            background:
                radial-gradient(circle at 15% 15%,rgba(34,116,184,.35),transparent 30%),
                linear-gradient(135deg,rgba(5,22,48,.94),rgba(7,42,80,.88)),
                url('https://radarsumbar.com/wp-content/uploads/2024/02/dprd.jpg') center/cover no-repeat;
        }
        /* Watermark logo DPRD pada background */
        .login-bg::before{
            content:"";
            position:absolute;
            inset:0;
            z-index:-1;
            background:
                url('"https://blogger.googleusercontent.com/img/b/R29vZ2xl/AVvXsEie6pCUNuFaMUxhrpWoG_lQN_k5yLdvi_ZvdcjGqqwnJR8cnyRegHQSQdIkgEmqg4uOEDfwM-QvPeoALqvvIEs_0oXdpbEbzt7spuDMu3ypPUADVDXuyDOntIQBqAK9qTyzcD7DDETudrNV/s600/Kota_Padang.png"') center 52%/min(620px,55vw) auto no-repeat;
            opacity:.075;
            filter:grayscale(1) brightness(2);
            pointer-events:none;
        }
        .login-bg::after{
            content:"";
            position:absolute;
            inset:0;
            z-index:-1;
            background:linear-gradient(90deg,rgba(3,15,32,.25),rgba(3,15,32,.05) 45%,rgba(3,15,32,.45));
            pointer-events:none;
        }
        .login-shell{width:min(1240px,100%);margin:auto;position:relative;z-index:2}
        .brand{
            display:flex;align-items:center;gap:16px;margin-bottom:30px;
        }
        .brand-logo{
            width:72px;height:72px;object-fit:contain;padding:7px;
            background:rgba(255,255,255,.97);
            border-radius:18px;
            box-shadow:0 12px 30px rgba(0,0,0,.2);
        }
        .brand h1{
            margin:0;color:#fff;font-size:1rem;font-weight:800;letter-spacing:.04em;
        }
        .brand p{margin:3px 0 0;color:#f3ce70;font-weight:700;letter-spacing:.12em;font-size:.82rem}
        .hero-copy{color:#fff;padding-right:40px}
        .hero-kicker{
            display:inline-flex;align-items:center;gap:8px;
            padding:8px 12px;border:1px solid rgba(255,255,255,.16);
            border-radius:999px;background:rgba(255,255,255,.08);
            color:#dcecff;font-size:.78rem;font-weight:700;letter-spacing:.08em;
            text-transform:uppercase;margin-bottom:18px;
            backdrop-filter:blur(8px);
        }
        .hero-copy h2{
            font-size:clamp(2.2rem,4vw,4rem);line-height:1.08;
            font-weight:800;letter-spacing:-.045em;margin:0 0 18px;
        }
        .hero-copy h2 span{color:#f1c75b}
        .hero-copy .lead{max-width:650px;color:rgba(255,255,255,.78);line-height:1.75;font-size:1rem}
        .vision{
            margin:26px 0 22px;max-width:670px;padding-left:16px;
            border-left:3px solid var(--gold);color:#fff;
        }
        .vision .label{font-size:.72rem;letter-spacing:.16em;font-weight:800;color:#f1c75b}
        .vision p{margin:6px 0 0;color:rgba(255,255,255,.8);line-height:1.65}
        .feature-box{
            height:100%;padding:16px;border-radius:16px;
            border:1px solid rgba(255,255,255,.13);
            background:rgba(255,255,255,.075);
            box-shadow:0 10px 30px rgba(0,0,0,.08);
            backdrop-filter:blur(12px);
            transition:transform .2s ease,background .2s ease;
        }
        .feature-box:hover{transform:translateY(-3px);background:rgba(255,255,255,.11)}
        .feature-icon{
            width:40px;height:40px;border-radius:12px;display:grid;place-items:center;
            background:rgba(74,155,219,.2);color:#8dcbff;margin-bottom:10px;
        }
        .feature-box h6{font-size:.78rem;letter-spacing:.04em}
        .feature-box p{font-size:.72rem;line-height:1.55}
        .login-card{
            width:100%;max-width:455px;margin-left:auto;
            padding:34px;border:1px solid rgba(255,255,255,.55);
            border-radius:26px;background:rgba(255,255,255,.97);
            box-shadow:0 30px 70px rgba(0,0,0,.34);
        }
        .card-logo{
            width:78px;height:78px;object-fit:contain;
            padding:8px;background:#fff;border-radius:20px;
            box-shadow:0 8px 22px rgba(8,38,75,.12);
            border:1px solid #edf2f7;
        }
        .welcome-script{
            font-family:'Playfair Display',serif;font-style:italic;
            color:#c59420;font-size:1.55rem;margin-top:13px;
        }
        .login-title{font-weight:800;color:#0b1f3a;letter-spacing:-.02em}
        .login-subtitle{color:#64748b;font-size:.78rem;font-weight:600;letter-spacing:.08em}
        .info-box{
            background:#eef7ff;border:1px solid #d9ebfb;color:#315777;
            border-radius:12px;padding:10px 12px;font-size:.74rem;
        }
        .form-label{font-size:.78rem;font-weight:700;color:#334155;margin-bottom:7px}
        .input-group-custom .input-group-text{
            background:#f8fafc;border:1px solid #dbe3ec;color:#1769aa;
        }
        .input-group-custom .input-group-text:first-child{border-radius:12px 0 0 12px;border-right:0}
        .input-group-custom .form-control{
            background:#f8fafc;border:1px solid #dbe3ec;border-left:0;
            padding:12px 13px;font-size:.88rem;box-shadow:none;
        }
        .input-group-custom .form-control:focus{
            background:#fff;border-color:#1769aa;
            box-shadow:0 0 0 4px rgba(23,105,170,.1);
        }
        .input-group-custom .password-toggle{
            border-radius:0 12px 12px 0!important;border-left:0!important;cursor:pointer;
        }
        .btn-login-custom{
            border:0;border-radius:12px;padding:13px 16px;
            background:linear-gradient(135deg,#0c4d82,#071f43);
            font-weight:800;letter-spacing:.04em;
            box-shadow:0 10px 22px rgba(7,31,67,.2);
            transition:transform .2s ease,box-shadow .2s ease;
        }
        .btn-login-custom:hover{transform:translateY(-1px);box-shadow:0 14px 28px rgba(7,31,67,.28)}
        .sso-btn{
            border:1px solid #d8e1eb;border-radius:12px;padding:11px;
            color:#334155;background:#fff;font-weight:700;font-size:.82rem;
        }
        .sso-btn:hover{background:#f8fafc;border-color:#bfd0e0}
        .divider-text{
            display:flex;align-items:center;gap:12px;color:#94a3b8;
            font-size:.72rem;font-weight:600;margin:18px 0;
        }
        .divider-text::before,.divider-text::after{content:"";height:1px;background:#e6ebf0;flex:1}
        .footer-note{color:rgba(255,255,255,.48);font-size:.7rem;margin-top:28px}
        .demo-note{font-size:.7rem;color:#94a3b8}
        @media(max-width:991.98px){
            .login-bg{padding:28px 16px}
            .login-bg::before{background-size:420px auto;background-position:center 15%}
            .hero-copy{display:none}
            .login-card{margin:0 auto;max-width:470px}
        }
        @media(max-width:575.98px){
            .login-card{padding:25px 20px;border-radius:20px}
            .brand{justify-content:center;margin-bottom:18px}
            .brand-logo{width:60px;height:60px}
            .brand h1{font-size:.78rem}
            .brand p{font-size:.68rem}
        }
    </style>
</head>
<body>
<div class="login-bg">
    <div class="login-shell">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <div class="hero-copy">
                    <div class="brand">
                        <img class="brand-logo" src="https://blogger.googleusercontent.com/img/b/R29vZ2xl/AVvXsEie6pCUNuFaMUxhrpWoG_lQN_k5yLdvi_ZvdcjGqqwnJR8cnyRegHQSQdIkgEmqg4uOEDfwM-QvPeoALqvvIEs_0oXdpbEbzt7spuDMu3ypPUADVDXuyDOntIQBqAK9qTyzcD7DDETudrNV/s600/Kota_Padang.png">
                        <div>
                            <h1>DEWAN PERWAKILAN RAKYAT DAERAH</h1>
                            <p>KOTA PADANG</p>
                        </div>
                    </div>
                    <div class="hero-kicker"><i class="fa-solid fa-shield-halved"></i> Sistem Informasi Inventaris Barang</div>
                    <h2>Sistem Informasi Inventaris Barang (SIIP)</h2>
                   
                    <div class="vision">
                        <div class="label">VISI</div>
                        <p>“Mewujudkan Sekretariat DPRD yang Profesional, Akuntabel, dan Transparan Dalam Memfasilitasi Tugas dan Fungsi DPRD.”</p>
                    </div>
                    <div class="vision">
                    <div class="label">MISI</div>
                        <p>1.	Meningkatkan kualitas fasilitasi penyelenggaraan rapat </p>
2.	Meningkatkan kualitas pelayanan administrasi dan keuangan </p>
3.	Meningkatkan kualitas produk hukum dan dokumentasi</p>
4.	Meningkatkan kapasitas Sumber Daya Aparatur</p>
5.	Memperkuat fungsi humas dan aspirasi Masyarakat</p></p>
                    </div>

                    <div class="row g-3" style="max-width:680px">
                        <div class="col-6"><div class="feature-box"><div class="feature-icon"><i class="fa-solid fa-boxes-stacked"></i></div><h6 class="fw-bold mb-1">INVENTORI TERPUSAT</h6><p class="text-white-50 mb-0">Data barang tersusun terpusat dan mudah dipantau.</p></div></div>
                        <div class="col-6"><div class="feature-box"><div class="feature-icon"><i class="fa-solid fa-user-shield"></i></div><h6 class="fw-bold mb-1">HAK AKSES</h6><p class="text-white-50 mb-0">Akses atasan dan karyawan dibedakan secara otomatis.</p></div></div>
                        <div class="col-6"><div class="feature-box"><div class="feature-icon"><i class="fa-solid fa-circle-check"></i></div><h6 class="fw-bold mb-1">PERSETUJUAN</h6><p class="text-white-50 mb-0">Pengajuan diproses sesuai alur persetujuan.</p></div></div>
                        <div class="col-6"><div class="feature-box"><div class="feature-icon"><i class="fa-solid fa-chart-line"></i></div><h6 class="fw-bold mb-1">LAPORAN</h6><p class="text-white-50 mb-0">Rekap data siap ditinjau dan diekspor oleh atasan.</p></div></div>
                    </div>
                    <div class="footer-note">&copy; 2026 DPRD Kota Padang / Institut Teknologi Padang. Semua hak dilindungi.</div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="login-card">
                    <div class="text-center mb-4">
                        <img class="card-logo" src="https://blogger.googleusercontent.com/img/b/R29vZ2xl/AVvXsEie6pCUNuFaMUxhrpWoG_lQN_k5yLdvi_ZvdcjGqqwnJR8cnyRegHQSQdIkgEmqg4uOEDfwM-QvPeoALqvvIEs_0oXdpbEbzt7spuDMu3ypPUADVDXuyDOntIQBqAK9qTyzcD7DDETudrNV/s600/Kota_Padang.png">
                        <div class="welcome-script">Selamat Datang</div>
                        <div class="login-subtitle text-uppercase">Sistem Informasi</div>
                        <h3 class="login-title h4 mb-1">INVENTARIS BARANG</h3>
                        <div class="text-muted small fw-semibold">DPRD KOTA PADANG</div>
                    </div>

                    <?php if (isset($_GET['error'])): ?>
                        <div class="alert alert-danger py-2 small text-center mb-3" role="alert">
                            <i class="fa-solid fa-circle-exclamation me-1"></i> Username atau password salah.
                        </div>
                    <?php endif; ?>

                    <div class="info-box mb-4">
                        <i class="fa-solid fa-circle-info me-1"></i>
                        Hak akses ditentukan otomatis berdasarkan akun <strong>Atasan</strong> atau <strong>Karyawan</strong>.
                    </div>

                    <form action="proses_login.php" method="POST" autocomplete="on">
                        <div class="mb-3">
                            <label class="form-label" for="username">Username</label>
                            <div class="input-group input-group-custom">
                                <span class="input-group-text"><i class="fa-regular fa-user"></i></span>
                                <input type="text" class="form-control" id="username" name="username" placeholder="Masukkan username" required autocomplete="username">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="password">Password</label>
                            <div class="input-group input-group-custom">
                                <span class="input-group-text"><i class="fa-solid fa-lock"></i></span>
                                <input type="password" class="form-control" id="password" name="password" placeholder="Masukkan password" required autocomplete="current-password">
                                <button type="button" class="input-group-text password-toggle" onclick="togglePassword()" aria-label="Tampilkan password">
                                    <i class="fa-regular fa-eye" id="toggleIcon"></i>
                                </button>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-4 small">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="remember">
                                <label class="form-check-label text-muted" for="remember">Ingat saya</label>
                            </div>
                            <span class="text-muted">Akses internal</span>
                        </div>

                        <button type="submit" class="btn btn-login-custom w-100 text-white mb-3">
                            MASUK KE SISTEM <i class="fa-solid fa-arrow-right ms-2"></i>
                        </button>
                    </form>

                    <div class="divider-text">AKSES RESMI</div>
                    <button type="button" class="btn sso-btn w-100 d-flex align-items-center justify-content-center gap-2">
                        <i class="fa-solid fa-building-columns text-primary"></i> SSO DPRD KOTA PADANG
                    </button>
                    <div class="text-center mt-3 demo-note">Pastikan username dan password sesuai akun yang diberikan.</div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function togglePassword() {
    const passwordInput = document.getElementById('password');
    const toggleIcon = document.getElementById('toggleIcon');
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        toggleIcon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        passwordInput.type = 'password';
        toggleIcon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}
</script>
</body>
</html>
