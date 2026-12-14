@extends('layouts.sidebar')

@section('title', 'Registration Requests - CMS Admin')

@section('content')
  <!-- PAGE HEADER -->
  <div class="mb-4">
    <div class="d-flex justify-content-between align-items-center">
      <div>
        <h2 class="text-white mb-2">Registration Requests</h2>
        <p class="text-light mb-0">Review, approve or reject new account requests.</p>
      </div>
      <div class="d-flex align-items-center gap-2">
        <span class="badge bg-warning text-dark fs-6">
          <i data-feather="clock" style="width:14px;height:14px;" class="me-1"></i>
          {{ $pendingCount }} Pending
        </span>
        <a href="{{ route('admin.registration-requests.history') }}" class="btn btn-sm btn-outline-light">
          <i data-feather="history" style="width:14px;height:14px;" class="me-1"></i> Request History
        </a>
      </div>
    </div>
  </div>

  @if (session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      {{ session('success') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  @endif
  @if (session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      {{ session('error') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  @endif

  <!-- FILTERS -->
  <div class="card-glass mb-4" style="display: inline-block; width: fit-content;">
    <form method="GET" action="{{ route('admin.registration-requests.index') }}">
      <div class="row g-2 align-items-end">
        <div class="col-auto">
          <label class="form-label small mb-1" style="font-size: 0.8rem; color: #000000 !important; font-weight: 500;">Search</label>
          <input type="text" class="form-control" name="search" placeholder="Search..." value="{{ request('search') }}" style="font-size: 0.9rem; width: 200px;">
        </div>
        <div class="col-auto">
          <label class="form-label small mb-1" style="font-size: 0.8rem; color: #000000 !important; font-weight: 500;">Status</label>
          <select class="form-select" name="status" style="font-size: 0.9rem; width: 150px;">
            <option value="" {{ request('status') ? '' : 'selected' }}>All</option>
            <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
            <option value="approved" {{ request('status') == 'approved' ? 'selected' : '' }}>Approved</option>
            <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>Rejected</option>
          </select>
        </div>
        <div class="col-auto">
          <button type="submit" class="btn btn-outline-secondary btn-sm">Filter</button>
          <a href="{{ route('admin.registration-requests.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
      </div>
    </form>
  </div>

  <!-- TABLE -->
  <div class="card-glass">
    <div class="table-responsive">
      <table class="table table-dark table-sm align-middle mb-0">
        <thead>
          <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Username</th>
            <th>Email</th>
            <th>Phone</th>
            <th>CNIC</th>
            <th>Submitted</th>
            <th>Status</th>
            <th class="text-end">Action</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($requests as $registration)
            <tr>
              <td>{{ $registration->id }}</td>
              <td>
                {{ $registration->name }}
                @if(isset($registration->created_via) && $registration->created_via === 'app')
                  <span class="badge bg-info text-dark ms-1" title="Submitted via Mobile App"><i class="bi bi-phone"></i> App</span>
                @endif
              </td>
              <td>{{ $registration->username }}</td>
              <td>{{ $registration->email }}</td>
              <td>{{ $registration->phone }}</td>
              <td>
                @if($registration->cnic_front_path || $registration->cnic_back_path)
                  <span class="badge bg-info">Yes</span>
                @else
                  <span class="badge bg-secondary">No</span>
                @endif
              </td>
              <td>
                {{ $registration->created_at?->copy()->timezone('Asia/Karachi')->format('d M Y, h:i A') }}
                @php
                  $isAging = $registration->status === 'pending' && $registration->created_at && $registration->created_at->diffInDays(now()) >= 3;
                @endphp
                @if ($isAging)
                  <span class="badge bg-danger ms-1" title="Pending for 3+ days">Aging</span>
                @endif
              </td>
              <td>
                @if ($registration->status === 'pending')
                  <span class="badge bg-warning text-dark">Pending</span>
                @elseif ($registration->status === 'approved')
                  <span class="badge bg-success">Approved</span>
                @else
                  <span class="badge bg-danger">Rejected</span>
                @endif
              </td>
              <td class="text-end">
                <a href="{{ route('admin.registration-requests.show', $registration) }}" class="btn btn-sm btn-outline-light">
                  <i data-feather="eye" style="width:14px;height:14px;"></i> Review
                </a>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="9" class="text-center text-muted py-4">No registration requests found.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @if ($requests->hasPages())
      <div class="p-3">
        {{ $requests->links() }}
      </div>
    @endif
  </div>
@endsection
