@extends('layouts.sidebar')

@section('title', 'Feedbacks - CMS Admin')

@section('content')
  <!-- PAGE HEADER -->
  <div class="mb-4">
    <div class="d-flex justify-content-between align-items-center">
      <div>
        <h2 class="text-white mb-2">Complainant Feedbacks</h2>
        <p class="text-light mb-0">Review feedback captured from complainants.</p>
      </div>
      <span class="badge bg-info text-dark fs-6">
        <i data-feather="message-square" style="width:14px;height:14px;" class="me-1"></i>
        {{ $feedbacks->total() }} Total
      </span>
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
    <form method="GET" action="{{ route('admin.feedbacks.index') }}">
      <div class="row g-2 align-items-end">
        <div class="col-auto">
          <label class="form-label small mb-1" style="font-size: 0.8rem; color: #000000 !important; font-weight: 500;">Search</label>
          <input type="text" class="form-control" name="search" placeholder="Complaint / House..." value="{{ request('search') }}" style="font-size: 0.9rem; width: 200px;">
        </div>
        <div class="col-auto">
          <label class="form-label small mb-1" style="font-size: 0.8rem; color: #000000 !important; font-weight: 500;">Rating</label>
          <select class="form-select" name="rating" style="font-size: 0.9rem; width: 150px;">
            <option value="" {{ request('rating') ? '' : 'selected' }}>All</option>
            @foreach (['excellent', 'good', 'satisfied', 'fair', 'poor'] as $rating)
              <option value="{{ $rating }}" {{ request('rating') == $rating ? 'selected' : '' }}>{{ ucfirst($rating) }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-auto">
          <label class="form-label small mb-1" style="font-size: 0.8rem; color: #000000 !important; font-weight: 500;">From</label>
          <input type="date" class="form-control" name="date_from" value="{{ request('date_from') }}" style="font-size: 0.9rem; width: 160px;">
        </div>
        <div class="col-auto">
          <label class="form-label small mb-1" style="font-size: 0.8rem; color: #000000 !important; font-weight: 500;">To</label>
          <input type="date" class="form-control" name="date_to" value="{{ request('date_to') }}" style="font-size: 0.9rem; width: 160px;">
        </div>
        <div class="col-auto">
          <button type="submit" class="btn btn-outline-secondary btn-sm">Filter</button>
          <a href="{{ route('admin.feedbacks.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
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
            <th>Complaint</th>
            <th>House</th>
                                <th>Rating</th>
                                <th>Feedback Date</th>
                                <th>Source</th>
                                <th>Entered By</th>
            <th class="text-end">Action</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($feedbacks as $feedback)
            <tr>
              <td>{{ $feedback->id }}</td>
              <td>
                @if ($feedback->complaint)
                  #{{ str_pad($feedback->complaint->complaint_id ?? $feedback->complaint->id, 4, '0', STR_PAD_LEFT) }}
                  <br><small class="text-muted">{{ Str::limit($feedback->complaint->getTitleDisplayAttribute() ?? '', 40) }}</small>
                @else
                  <span class="text-muted">N/A</span>
                @endif
              </td>
              <td>
                @if ($feedback->house)
                  {{ $feedback->house->house_no ?? $feedback->house->name }}
                @else
                  <span class="text-muted">N/A</span>
                @endif
              </td>
              <td>
                <span class="badge bg-{{ $feedback->rating_badge_color }}">{{ $feedback->overall_rating_display }}</span>
                @if ($feedback->rating_score)
                  <small class="text-muted">({{ $feedback->rating_score }}/5)</small>
                @endif
              </td>
              <td>{{ $feedback->feedback_date?->format('d M Y, h:i A') ?? 'N/A' }}</td>
              <td>
                @if ($feedback->submitted_via === 'app')
                  <span class="badge bg-info text-dark" title="Submitted via Mobile App"><i class="bi bi-phone"></i> App</span>
                @else
                  <span class="badge bg-secondary">Web</span>
                @endif
              </td>
              <td>{{ $feedback->enteredBy->name ?? 'N/A' }}</td>
              <td class="text-end">
                <a href="{{ route('admin.feedback.edit', $feedback) }}" class="btn btn-sm btn-outline-light">
                  <i data-feather="edit-2" style="width:14px;height:14px;"></i> Edit
                </a>
                <form method="POST" action="{{ route('admin.feedback.destroy', $feedback) }}" class="d-inline" onsubmit="return confirm('Delete this feedback?');">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-sm btn-outline-danger">
                    <i data-feather="trash-2" style="width:14px;height:14px;"></i>
                  </button>
                </form>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="8" class="text-center text-muted py-4">No feedback found.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @if ($feedbacks->hasPages())
      <div class="p-3">
        {{ $feedbacks->links() }}
      </div>
    @endif
  </div>
@endsection
