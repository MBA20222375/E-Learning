@extends('layouts.app')

@section('title', 'My Certificates')

@section('content')
<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0"><i class="bi bi-award text-primary me-2"></i>My Certificates</h4>
        <a href="{{ route('my-courses') }}" class="btn btn-outline-secondary btn-sm">My courses</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            @if($certificates->isEmpty())
                <p class="text-muted mb-0">
                    No certificates yet. Finish a course and pass its final test, and the certificate shows up here.
                </p>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Course</th>
                                <th>Instructor</th>
                                <th>Reference</th>
                                <th>Score</th>
                                <th>Issued</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($certificates as $certificate)
                                <tr>
                                    <td>{{ $certificate->course?->title }}</td>
                                    <td>{{ $certificate->course?->instructor?->name }}</td>
                                    <td><code>{{ $certificate->reference }}</code></td>
                                    <td>{{ $certificate->final_score }}%</td>
                                    <td>{{ $certificate->issued_at?->format('Y-m-d') }}</td>
                                    <td class="text-nowrap">
                                        <a href="{{ route('certificates.download', $certificate->id) }}"
                                           class="btn btn-success btn-sm">
                                            <i class="bi bi-download"></i> PDF
                                        </a>
                                        <a href="{{ route('certificates.verify', $certificate->reference) }}"
                                           class="btn btn-outline-secondary btn-sm" target="_blank">
                                            <i class="bi bi-patch-check"></i> Verify
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

</div>
@endsection
