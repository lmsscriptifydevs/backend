@extends('admin.main')
@section('content')
    <div class="app-content content ">
        <div class="content-overlay"></div>
        <div class="header-navbar-shadow"></div>
        <div class="content-wrapper container-xxl p-0">
            <div class="content-wrapper-header">
                <div class="content-header row">
                    <div class="content-header-left col-md-9 col-12 mb-2">
                        <div class="row breadcrumbs-top">
                            <div class="col-12">
                                <h2 class="content-header-title float-start mb-0">Call Voice Violations</h2>
                                <div class="breadcrumb-wrapper">
                                    <ol class="breadcrumb">
                                        <li class="breadcrumb-item"><a href="{{ '/' }}">Home</a></li>
                                        <li class="breadcrumb-item active">Call Voice Flags</li>
                                    </ol>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="content-body">
                <section id="call-flags-section">
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header border-bottom p-1">
                                    <h4 class="card-title">Real-Time Voice Call Flagged Violations</h4>
                                </div>
                                <div class="table-responsive">
                                    <table class="table call-flags-table table-hover">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Flag ID</th>
                                                <th>User (Who Spoke)</th>
                                                <th>Violation Category</th>
                                                <th>Flagged Transcript</th>
                                                <th>Conversation ID</th>
                                                <th>Date &amp; Time</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($flags as $flag)
                                                <tr>
                                                    <td><strong>#{{ $flag->id }}</strong></td>
                                                    <td>
                                                        <div class="d-flex flex-column">
                                                            <span class="fw-bolder">{{ $flag->user->fname ?? '' }} {{ $flag->user->lname ?? $flag->user->name ?? 'Unknown User' }}</span>
                                                            <small class="text-muted">{{ $flag->user->email ?? 'No Email' }} ({{ $flag->user->role ?? 'N/A' }})</small>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <span class="badge rounded-pill bg-light-danger text-danger text-uppercase px-2 py-50">
                                                            {{ $flag->violation_type }}
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <div class="bg-light-warning text-warning p-1 rounded font-monospace" style="max-width: 400px; word-wrap: break-word; font-size: 0.9rem;">
                                                            "{{ $flag->transcript }}"
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <span class="text-monospace">ID: {{ $flag->conversation_id ?? 'N/A' }}</span>
                                                    </td>
                                                    <td>
                                                        <span class="text-nowrap">{{ $flag->created_at ? $flag->created_at->timezone(config('app.timezone'))->format('Y-m-d h:i A') : 'N/A' }}</span>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="6" class="text-center py-3">
                                                        <div class="d-flex flex-column align-items-center">
                                                            <i data-feather="shield" class="text-muted mb-1" style="width: 48px; height: 48px;"></i>
                                                            <h5>No Voice Call Violations Flagged Yet</h5>
                                                            <p class="text-muted">All active client/freelancer voice calls are currently compliant.</p>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
    <div class="sidenav-overlay"></div>
    <div class="drag-target"></div>
@endsection
