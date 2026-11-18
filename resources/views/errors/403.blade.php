<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>No permission - Gezegen</title>
    <link rel="stylesheet" href="{{ asset('css/bootstrap.min.css') }}">
</head>
<body class="bg-light">
    <div class="container py-5" style="max-width: 560px;">
        <div class="card">
            <div class="card-body text-center py-5">
                <div class="display-4 text-muted">403</div>
                <h1 class="h4">No permission</h1>
                <p class="text-muted mb-4">{{ $exception->getMessage() ?: 'Your role does not allow this.' }}</p>
                <a href="{{ url('/admin') }}" class="btn btn-primary">Back to the dashboard</a>
            </div>
        </div>
    </div>
</body>
</html>
