@extends('layouts.sidebar')

@section('title', 'Registration Request History - CMS Admin')

@section('content')
  <!-- PAGE HEADER -->
  <div class="mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
      <div>
        <h2 class="text-white mb-2">Registration Request History</h2>
        <p class="text-light mb-0">Reviewed requests. Re-approve a rejected request or reject an approved one.</p>
      </div>
      <div class="d-flex gap-2">
        <span class="badge bg-success fs-6">
          <i data-feather="check" style="width:14px;height:14px;" class="me-1"></i>
          {{ $approvedCount }} Approved
        </span>
        <span class="badge bg-danger fs-6">
          <i data-feather="x" style="width:14px;height:14px;" class="me-1"></i>
          {{ $rejectedCount }} Rejected
        </span>
        <a href="{{ route('admin.registration-requests.index') }}" class="btn btn-sm btn-outline-light">
          <i data-feather="arrow-left" style="width:14px;height:14px;" class="me-1"></i> Pending Requests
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
    <form method="GET" action="{{ route('admin.registration-requests.history') }}">
      <div class="row g-2 align-items-end">
        <div class="col-auto">
          <label class="form-label small mb-1" style="font-size: 0.8rem; color: #000000 !important; font-weight: 500;">Search</label>
          <input type="text" class="form-control" name="search" placeholder="Search..." value="{{ request('search') }}" style="font-size: 0.9rem; width: 200px;">
        </div>
        <div class="col-auto">
          <label class="form-label small mb-1" style="font-size: 0.8rem; color: #000000 !important; font-weight: 500;">Status</label>
          <select class="form-select" name="status" style="font-size: 0.9rem; width: 150px;">
            <option value="" {{ request('status') ? '' : 'selected' }}>All</option>
            <option value="approved" {{ request('status') == 'approved' ? 'selected' : '' }}>Approved</option>
            <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>Rejected</option>
          </select>
        </div>
        <div class="col-auto">
          <button type="submit" class="btn btn-outline-secondary btn-sm">Filter</button>
          <a href="{{ route('admin.registration-requests.history') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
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
            <th>CNIC</th>
            <th>Submitted</th>
            <th>Reviewed</th>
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
              <td>
                @if($registration->cnic_front_path || $registration->cnic_back_path)
                  <span class="badge bg-info">Yes</span>
                @else
                  <span class="badge bg-secondary">No</span>
                @endif
              </td>
              <td>{{ $registration->created_at?->copy()->timezone('Asia/Karachi')->format('d M Y, h:i A') }}</td>
              <td>
                @if ($registration->reviewed_at)
                  {{ $registration->reviewed_at->copy()->timezone('Asia/Karachi')->format('d M Y, h:i A') }}
                  <br>
                  <small class="text-muted">
                    {{ $registration->reviewedBy->name ?? ('User #' . $registration->reviewed_by) }}
                  </small>
                @else
                  <span class="text-muted">-</span>
                @endif
              </td>
              <td>
                @if ($registration->status === 'approved')
                  <span class="badge bg-success">Approved</span>
                @else
                  <span class="badge bg-danger">Rejected</span>
                  @if ($registration->rejection_reason)
                    <br>
                    <small class="text-muted" title="{{ $registration->rejection_reason }}">
                      {{ \Illuminate\Support\Str::limit($registration->rejection_reason, 40) }}
                    </small>
                  @endif
                @endif
              </td>
              <td class="text-end">
                <div class="d-inline-flex gap-1">
                  <a href="{{ route('admin.registration-requests.show', $registration) }}" class="btn btn-sm btn-outline-light">
                    <i data-feather="eye" style="width:14px;height:14px;"></i> View
                  </a>

                  @if ($registration->status === 'rejected')
                    <form method="POST" action="{{ route('admin.registration-requests.approve', $registration) }}"
                          class="d-inline"
                          onsubmit="return confirm('Re-approve this previously rejected request and restore access?');">
                      @csrf
                      <input type="hidden" name="return_to" value="history">
                      <button type="submit" class="btn btn-sm btn-success">
                        <i data-feather="check" style="width:14px;height:14px;"></i> Approve
                      </button>
                    </form>
                  @else
                    <form method="POST" action="{{ route('admin.registration-requests.reject', $registration) }}"
                          class="d-inline" onsubmit="return confirmReject(this);">
                      @csrf
                      <input type="hidden" name="return_to" value="history">
                      <input type="hidden" name="rejection_reason">
                      <button type="submit" class="btn btn-sm btn-danger">
                        <i data-feather="x" style="width:14px;height:14px;"></i> Reject
                      </button>
                    </form>
                  @endif
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="9" class="text-center text-muted py-4">No reviewed registration requests yet.</td>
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

@push('scripts')
<script>
  function confirmReject(form) {
    const reason = prompt('Reason for rejecting this (previously approved) request:');
    if (reason === null) return false;
    const trimmed = reason.trim();
    if (!trimmed) {
      alert('A rejection reason is required.');
      return false;
    }
    form.rejection_reason.value = trimmed;
    return confirm('Rejecting signs this resident out of the app, blocks further sign-in and frees the house for reassignment. Continue?');
  }
</script>
@endpush
