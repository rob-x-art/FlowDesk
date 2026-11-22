<?php $register = $page === 'register'; ?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $register ? 'Create account' : 'Sign in' ?> · FlowDesk</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Material+Symbols+Outlined" rel="stylesheet">
    <link rel="stylesheet" href="<?= h(asset('css/app.css')) ?>">
</head>

<body>
    <div class="auth-layout">
        <section class="auth-art">
            <div class="brand"><span class="brandmark">F</span>FlowDesk</div>
            <div>
                <div class="eyebrow" style="color:#baf4d1;margin-bottom:20px">WORK SMARTER, TOGETHER</div>
                <h1>Make room for meaningful work.</h1>
                <p>Keep projects, people, and progress in one beautifully simple workspace. Free to start, built for real teams.</p>
            </div><small style="color:#bcf3da">Project management made clear.</small>
        </section>
        <section class="auth-form-wrap">
            <div class="auth-form">
                <div class="eyebrow">FLOWDESK ACCOUNT</div>
                <h1 style="margin:8px 0"><?= $register ? 'Create your workspace' : 'Welcome back' ?></h1>
                <p class="muted" style="font-size:13px"><?= $register ? 'Every account gets its own private workspace.' : 'Sign in to manage your projects and tasks.' ?></p>
                <?php if ($message = get_flash()): ?><div class="notice <?= $message['type'] === 'error' ? 'error' : '' ?>" role="alert"><?= h($message['text']) ?></div><?php endif; ?>
                <form method="post" action="<?= h(path()) ?>"><?= csrf_field() ?><?= return_fields($page) ?><input type="hidden" name="action" value="<?= $register ? 'register' : 'login' ?>">
                    <?php if ($register): ?><div class="field"><label for="name">Your name</label><input class="input" id="name" name="name" required minlength="2" maxlength="100" autocomplete="name" placeholder="Alex Morgan"></div><?php endif; ?>
                    <div class="field"><label for="email">Email address</label><input class="input" type="email" id="email" name="email" required maxlength="254" autocomplete="email" placeholder="you@example.com"></div>
                    <div class="field"><label for="password">Password</label><input class="input" type="password" id="password" name="password" required minlength="10" autocomplete="<?= $register ? 'new-password' : 'current-password' ?>" placeholder="<?= $register ? 'At least 10 characters' : 'Your password' ?>"></div>
                    <?php if ($register): ?><div class="field"><label for="password_confirm">Confirm password</label><input class="input" type="password" id="password_confirm" name="password_confirm" minlength="10" required autocomplete="new-password"></div><?php endif; ?>
                    <button type="submit" class="btn full"><?= $register ? 'Create account' : 'Sign in' ?><span class="material-symbols-outlined">arrow_forward</span></button>
                </form>
                <p style="text-align:center;font-size:13px;margin:22px 0 0" class="muted"><?= $register ? 'Already have an account?' : 'New to FlowDesk?' ?> <a style="color:var(--green);font-weight:800" href="<?= h(path(['page' => $register ? 'login' : 'register'])) ?>"><?= $register ? 'Sign in' : 'Create an account' ?></a></p>
            </div>
        </section>
    </div>
</body>

</html>