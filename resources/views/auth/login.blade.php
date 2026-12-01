<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>WorldSkills Event Platform - Sign in</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <style>
        .form-signin { width: 100%; max-width: 330px; padding: 15px; margin: auto; }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <main class="col-md-6 mx-sm-auto px-4">
            <div class="pt-3 pb-2 mb-3 border-bottom text-center">
                <h1 class="h2">WorldSkills Event Platform</h1>
            </div>

            <form class="form-signin" method="POST" action="{{ route('login.post') }}">
                @csrf
                <h1 class="h3 mb-3 font-weight-normal">Please sign in</h1>

                @if ($errors->has('login'))
                    <div class="alert alert-danger">{{ $errors->first('login') }}</div>
                @endif

                <label for="inputEmail" class="sr-only">Email</label>
                <input type="email" id="inputEmail" name="email" value="{{ old('email') }}" class="form-control mb-2" placeholder="Email" autofocus required>

                <label for="inputPassword" class="sr-only">Password</label>
                <input type="password" id="inputPassword" name="password" class="form-control mb-3" placeholder="Password" required>

                <button class="btn btn-lg btn-primary btn-block" id="login" type="submit">Sign in</button>
            </form>
        </main>
    </div>
</div>
</body>
</html>