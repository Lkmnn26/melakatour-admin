<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MelakaTour Admin Login</title>
    <style>
        :root{--primary:#1E88E5;--secondary:#42A5F5;--light:#E3F2FD;--orange:#FF7043;--bg:#F5FAFF;--text:#12324A;--white:#FFFFFF;--soft:#F1F5F9;--grey:#64748B;--danger:#EF4444}
        *{box-sizing:border-box}body{margin:0;font-family:Arial,Helvetica,sans-serif;background:linear-gradient(135deg,var(--bg),var(--light));color:var(--text);min-height:100vh;display:grid;place-items:center;padding:24px}
        .login{width:min(430px,100%);background:var(--white);border-radius:8px;box-shadow:0 18px 50px rgba(18,50,74,.12);padding:32px;border:1px solid #dbeafe}
        .brand{display:flex;align-items:center;gap:12px;margin-bottom:26px}.mark{width:46px;height:46px;border-radius:8px;background:var(--primary);color:#fff;display:grid;place-items:center;font-weight:700}.brand h1{font-size:24px;margin:0}.brand p{margin:3px 0 0;color:var(--grey);font-size:14px}
        label{display:block;font-weight:700;margin:16px 0 7px}input{width:100%;border:1px solid #cbd5e1;border-radius:8px;padding:12px 13px;font-size:15px;color:var(--text);background:#fff}input:focus{outline:2px solid var(--light);border-color:var(--primary)}
        button{width:100%;border:0;border-radius:8px;background:var(--primary);color:#fff;padding:13px 16px;font-weight:700;font-size:15px;margin-top:22px;cursor:pointer}button:hover{background:#176fc0}
        .alert{border-radius:8px;padding:12px 14px;margin-bottom:16px;font-size:14px}.error{background:#fef2f2;color:#991b1b}.success{background:#ecfdf5;color:#166534}.hint{margin-top:18px;color:var(--grey);font-size:13px;line-height:1.5}
    </style>
</head>
<body>
    <main class="login">
        <div class="brand">
            <div class="mark">MT</div>
            <div>
                <h1>MelakaTour Admin</h1>
                <p>Smart Bus Tracking Backend</p>
            </div>
        </div>

        @if (session('success'))
            <div class="alert success">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert error">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('admin.login.submit') }}">
            @csrf
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>

            <label for="password">Password</label>
            <input id="password" type="password" name="password" required>

            <button type="submit">Login</button>
        </form>

        <p class="hint">Use a Firebase Auth account that also has <strong>role: admin</strong> under <strong>/users/{uid}</strong>.</p>
    </main>
</body>
</html>
