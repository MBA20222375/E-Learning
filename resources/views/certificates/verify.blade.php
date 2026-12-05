<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Certificate verification - {{ $reference }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: #f4f6fa; font-family: "Segoe UI", Tahoma, sans-serif; }
        .card-verify { max-width: 620px; margin: 60px auto; }
    </style>
</head>
<body>
<div class="card-verify">
    <div class="card shadow-sm">
        <div class="card-body p-4 text-center">

            <div class="mb-3 fw-bold fs-5 text-primary">E-Learning</div>
            <h5 class="mb-3">Certificate verification</h5>

            @if($certificate)
                <div class="alert alert-success mb-3">
                    <i class="bi bi-patch-check-fill me-1"></i>
                    This certificate is valid and was issued by the platform.
                </div>

                <table class="table table-sm text-start mt-3 mb-0">
                    <tbody>
                        <tr>
                            <th class="text-muted fw-normal" style="width:40%">Student</th>
                            <td class="fw-semibold">{{ $certificate->student?->name }}</td>
                        </tr>
                        <tr>
                            <th class="text-muted fw-normal">Course</th>
                            <td class="fw-semibold">{{ $certificate->course?->title }}</td>
                        </tr>
                        <tr>
                            <th class="text-muted fw-normal">Final score</th>
                            <td>{{ $certificate->final_score }}%</td>
                        </tr>
                        <tr>
                            <th class="text-muted fw-normal">Issued</th>
                            <td>{{ $certificate->issued_at?->format('Y-m-d') }}</td>
                        </tr>
                        <tr>
                            <th class="text-muted fw-normal">Reference</th>
                            <td><code>{{ $certificate->reference }}</code></td>
                        </tr>
                    </tbody>
                </table>
            @else
                <div class="alert alert-danger mb-3">
                    <i class="bi bi-x-octagon me-1"></i>
                    No certificate matches this reference.
                </div>
                <p class="text-muted small mb-0">
                    Check the reference printed on the certificate:
                    <code>{{ $reference }}</code>
                </p>
            @endif

        </div>
    </div>
    <p class="text-center text-muted small mt-3">Public page, no sign-in needed.</p>
</div>
</body>
</html>
