<?= $this->extend('Layout/Starter') ?>

<?= $this->section('content') ?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
<style>
    body {
      background: linear-gradient(135deg, #ff9966, #ff5e62, #6441A5);
      background-size: 400% 400%;
      animation: gradient 15s ease infinite;
      min-height: 100vh;
    }
    
    @keyframes gradient {
      0% { background-position: 0% 50%; }
      50% { background-position: 100% 50%; }
      100% { background-position: 0% 50%; }
    }
    
    .settings-card {
      border: none;
      border-radius: 20px;
      overflow: hidden;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
      background: rgba(255, 255, 255, 0.9);
      backdrop-filter: blur(10px);
      -webkit-backdrop-filter: blur(10px);
      transition: all 0.3s ease;
      height: 100%;
    }
    
    .settings-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
    }
    
    .settings-card .card-header {
      background: linear-gradient(45deg, #4e73df, #224abe);
      color: white !important;
      border-bottom: none;
      padding: 20px !important;
      position: relative;
      overflow: hidden;
      text-align: center;
      font-weight: 600;
      font-size: 1.2rem;
    }
    
    .settings-card .card-header::after {
      content: '';
      position: absolute;
      top: -50%;
      left: -50%;
      width: 200%;
      height: 200%;
      background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0) 70%);
      opacity: 0;
      transition: opacity 0.5s;
    }
    
    .settings-card:hover .card-header::after {
      opacity: 1;
    }
    
    .settings-card .card-body {
      padding: 30px;
    }
    
    .form-control {
      border-radius: 50px;
      padding: 12px 20px;
      border: 1px solid rgba(0, 0, 0, 0.1);
      background-color: rgba(255, 255, 255, 0.8);
      transition: all 0.3s ease;
    }
    
    .form-control:focus {
      border-color: #4e73df;
      box-shadow: 0 0 0 0.25rem rgba(78, 115, 223, 0.25);
      transform: translateY(-2px);
    }
    
    .form-label {
      font-weight: 600;
      color: #4e73df;
      margin-bottom: 0.5rem;
      margin-left: 10px;
    }
    
    .btn-submit {
      background: linear-gradient(45deg, #4e73df, #224abe);
      color: white;
      border: none;
      border-radius: 50px;
      padding: 12px 30px;
      font-weight: 600;
      letter-spacing: 0.5px;
      box-shadow: 0 4px 15px rgba(78, 115, 223, 0.3);
      transition: all 0.3s ease;
      width: 100%;
    }
    
    .btn-submit:hover {
      background: linear-gradient(45deg, #224abe, #4e73df);
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(78, 115, 223, 0.4);
    }
    
    .input-group {
      position: relative;
      margin-bottom: 20px;
    }
    
    .input-icon {
      position: absolute;
      right: 15px;
      top: 50%;
      transform: translateY(-50%);
      color: #6c757d;
      cursor: pointer;
      z-index: 10;
      transition: all 0.3s ease;
    }
    
    .input-icon:hover {
      color: #4e73df;
    }
    
    .section-title {
      font-size: 2rem;
      font-weight: 700;
      color: white;
      text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
      margin-bottom: 30px;
      text-align: center;
    }
    
    .settings-icon {
      font-size: 1.5rem;
      margin-right: 10px;
      vertical-align: middle;
    }


    /* Owner-only Telegram connection card */
    .owner-tg-card {
      background: linear-gradient(145deg, rgba(11, 18, 32, 0.98), rgba(6, 11, 22, 0.98)) !important;
      border: 1px solid rgba(47, 128, 237, 0.35) !important;
      box-shadow: 0 18px 45px rgba(0, 0, 0, 0.45), 0 0 35px rgba(47, 128, 237, 0.12) !important;
    }
    .owner-tg-card .card-header {
      background: linear-gradient(135deg, #2F80ED, #0B3B8C) !important;
    }
    .owner-tg-card .card-body { color: #F8FAFC; }
    .owner-tg-card .form-label { color: #7BB8FF; }
    .owner-tg-card .form-control {
      background: rgba(8, 18, 38, 0.95);
      color: #F8FAFC;
      border: 1px solid rgba(47, 128, 237, 0.4);
    }
    .owner-tg-card .form-control::placeholder { color: #5E6675; }
    .owner-tg-card .form-control:focus {
      border-color: #60A5FA;
      box-shadow: 0 0 0 0.2rem rgba(47, 128, 237, 0.2);
    }
    .owner-tg-status {
      background: rgba(47, 128, 237, 0.1);
      border: 1px dashed rgba(47, 128, 237, 0.4);
      border-radius: 14px;
      padding: 14px 18px;
      word-break: break-word;
    }
    .owner-tg-help {
      color: #8C93A3;
      font-size: 0.9rem;
      margin: 14px auto 0;
      max-width: 520px;
    }
    .owner-tg-help li { margin-bottom: 4px; }
</style>

<div class="container py-5 animate__animated animate__fadeIn">
    <h2 class="section-title mb-4"><i class="bi bi-gear-fill settings-icon"></i>Account Settings</h2>
    
    <?= $this->include('Layout/msgStatus') ?>
    
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="settings-card animate__animated animate__fadeInLeft">
                <div class="card-header">
                    <i class="bi bi-lock-fill me-2"></i> Change Password
                </div>
                <div class="card-body">
                    <?= form_open() ?>
                    <input type="hidden" name="password_form" value="1">
                    
                    <div class="mb-4">
                        <label for="current" class="form-label">Current Password</label>
                        <div class="input-group">
                            <input type="password" name="current" id="current" class="form-control" placeholder="Enter your current password">
                            <span class="input-icon toggle-password" data-target="current">
                                <i class="bi bi-eye-slash"></i>
                            </span>
                        </div>
                        <?php if ($validation->hasError('current')) : ?>
                            <small class="text-danger"><?= $validation->getError('current') ?></small>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mb-4">
                        <label for="password" class="form-label">New Password</label>
                        <div class="input-group">
                            <input type="password" name="password" id="password" class="form-control" placeholder="Enter your new password">
                            <span class="input-icon toggle-password" data-target="password">
                                <i class="bi bi-eye-slash"></i>
                            </span>
                        </div>
                        <?php if ($validation->hasError('password')) : ?>
                            <small class="text-danger"><?= $validation->getError('password') ?></small>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mb-4">
                        <label for="password2" class="form-label">Confirm Password</label>
                        <div class="input-group">
                            <input type="password" name="password2" id="password2" class="form-control" placeholder="Confirm your new password">
                            <span class="input-icon toggle-password" data-target="password2">
                                <i class="bi bi-eye-slash"></i>
                            </span>
                        </div>
                        <?php if ($validation->hasError('password2')) : ?>
                            <small class="text-danger"><?= $validation->getError('password2') ?></small>
                        <?php endif; ?>
                    </div>
                    
                    <button type="submit" class="btn btn-submit">
                        <i class="bi bi-check2-circle me-2"></i> Update Password
                    </button>
                    <?= form_close() ?>
                </div>
            </div>
        </div>
        
        <div class="col-lg-6">
            <div class="settings-card animate__animated animate__fadeInRight">
                <div class="card-header">
                    <i class="bi bi-envelope-fill me-2"></i> Update Email
                </div>
                <div class="card-body">
                    <?= form_open() ?>
                    <input type="hidden" name="email_form" value="1">
                    
                    <div class="mb-4">
                        <label for="email" class="form-label">Email Address</label>
                        <div class="input-group">
                            <input type="email" name="email" id="email" class="form-control" placeholder="Enter your email address" value="<?= old('email') ?: ($user->email ?: '') ?>">
                            <span class="input-icon">
                                <i class="bi bi-envelope"></i>
                            </span>
                        </div>
                        <?php if ($validation->hasError('email')) : ?>
                            <small class="text-danger"><?= $validation->getError('email') ?></small>
                        <?php endif; ?>
                    </div>
                    
                    <button type="submit" class="btn btn-submit">
                        <i class="bi bi-check2-circle me-2"></i> Update Email
                    </button>
                    <?= form_close() ?>
                </div>
            </div>
        </div>

        <?php if ((int) $user->level === 1) : ?>
        <div class="col-12" id="telegram">
            <div class="settings-card owner-tg-card animate__animated animate__fadeInUp">
                <div class="card-header">
                    <i class="bi bi-telegram me-2"></i> Telegram Bot (Owner)
                </div>
                <div class="card-body">
                    <p class="text-center mb-3">
                        Bot ko panel se connect karo. Ye card sirf owner role ko dikhta hai.
                    </p>

                    <div class="owner-tg-status mb-4 text-center">
                        <?php if (! empty($tg_link)) : ?>
                            ✅ Connected: <b><?= esc($tg_link->username) ?></b>
                            <br><small>Chat ID: <code><?= esc($tg_link->telegram_id) ?></code></small>
                        <?php else : ?>
                            🔒 Abhi connect nahi hai.<br>
                            <small>Bot kholo → Start dabao → apna Chat ID neeche daalo.</small>
                        <?php endif; ?>
                    </div>

                    <?= form_open() ?>
                    <input type="hidden" name="telegram_chat_form" value="1">

                    <div class="mb-4">
                        <label for="telegram_chat_id" class="form-label">Telegram Chat ID</label>
                        <div class="input-group">
                            <input type="text" inputmode="numeric" name="telegram_chat_id" id="telegram_chat_id"
                                   class="form-control" placeholder="8607810430"
                                   value="<?= old('telegram_chat_id') ?: esc($tg_link->telegram_id ?? '') ?>">
                            <span class="input-icon">
                                <i class="bi bi-telegram"></i>
                            </span>
                        </div>
                        <small class="text-muted d-block mt-2 ms-2">
                            Chat ID bot ke "Aapka Chat ID" message me milti hai.
                        </small>
                    </div>

                    <button type="submit" class="btn btn-submit">
                        <i class="bi bi-link-45deg me-2"></i> Connect Chat ID
                    </button>
                    <?= form_close() ?>

                    <div class="text-center mt-3">
                        <a href="https://t.me/<?= esc($tg_bot) ?>" target="_blank" rel="noopener"
                           class="btn btn-sm btn-outline-info rounded-pill px-3">
                            <i class="bi bi-telegram me-1"></i> Bot kholo
                        </a>
                    </div>

                    <ol class="owner-tg-help">
                        <li>Bot kholo aur <b>Start</b> dabao.</li>
                        <li>Bot jo Chat ID bhejega wo copy karo.</li>
                        <li>Yahan paste karke <b>Connect Chat ID</b> dabao.</li>
                        <li>Uske baad bot ke buttons se referral aur permission chalao.</li>
                    </ol>
                </div>
            </div>
        </div>
        <?php endif; ?>

    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Toggle password visibility
        document.querySelectorAll('.toggle-password').forEach(function(toggle) {
            toggle.addEventListener('click', function() {
                const targetId = this.getAttribute('data-target');
                const input = document.getElementById(targetId);
                const icon = this.querySelector('i');
                
                if (input.type === 'password') {
                    input.type = 'text';
                    icon.classList.remove('bi-eye-slash');
                    icon.classList.add('bi-eye');
                } else {
                    input.type = 'password';
                    icon.classList.remove('bi-eye');
                    icon.classList.add('bi-eye-slash');
                }
            });
        });
    });
</script>
<?= $this->endSection() ?>