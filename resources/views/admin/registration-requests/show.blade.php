@extends('layouts.sidebar')

@section('title', 'Review Registration Request - CMS Admin')

@section('content')
  <div class="mb-4 d-flex justify-content-between align-items-center">
    <div>
      <h2 class="text-white mb-2">Review Registration Request</h2>
      <p class="text-light mb-0">Request #{{ $registration->id }} &middot; submitted {{ $registration->created_at?->format('d M Y, h:i A') }}</p>
    </div>
    <a href="{{ route('admin.registration-requests.index') }}" class="btn btn-outline-secondary">
      <i data-feather="arrow-left" class="me-1" style="width:14px;height:14px;"></i> Back to list
    </a>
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

  @if ($errors->any())
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      <ul class="mb-0">
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  @endif

  <div class="row g-4">
    <!-- SUMMARY -->
    <div class="col-lg-4">
      <div class="card-glass mb-4">
        <h5 class="text-white mb-3">Status</h5>
        @if ($registration->status === 'pending')
          <span class="badge bg-warning text-dark fs-6">Pending Approval</span>
        @elseif ($registration->status === 'approved')
          <span class="badge bg-success fs-6">Approved</span>
        @else
          <span class="badge bg-danger fs-6">Rejected</span>
        @endif

        @if ($registration->reviewed_at)
          <p class="text-light small mt-3 mb-0">
            Reviewed by {{ $registration->reviewedBy->name ?? ('User #' . $registration->reviewed_by) }}<br>
            on {{ $registration->reviewed_at->format('d M Y, h:i A') }}
          </p>
        @endif

        @if ($registration->status === 'rejected' && $registration->rejection_reason)
          <div class="alert alert-danger mt-3 mb-0 small">
            <strong>Rejection reason:</strong><br>{{ $registration->rejection_reason }}
          </div>
        @endif
        <div class="d-flex justify-content-between mt-2 pt-2 border-top border-secondary">
          <span class="text-light small">Source</span>
          <span>
            @if(isset($registration->created_via) && $registration->created_via === 'app')
              <span class="badge bg-info text-dark"><i class="bi bi-phone"></i> Mobile App</span>
            @else
              <span class="badge bg-secondary">Admin/Web</span>
            @endif
          </span>
        </div>
      </div>

      <div class="card-glass mb-4">
        <h5 class="text-white mb-3">CNIC Documents</h5>
        <div class="row g-2">
          <div class="col-12">
            <div class="text-light small mb-1">Front Side</div>
            @if($registration->cnic_front_path)
              <a href="{{ $registration->cnic_front_url ?? asset('storage/'.$registration->cnic_front_path) }}" target="_blank">
                <img src="{{ $registration->cnic_front_url ?? asset('storage/'.$registration->cnic_front_path) }}" alt="CNIC Front" class="img-fluid rounded" style="max-height: 200px;">
              </a>
            @else
              <div class="text-muted small">Not uploaded</div>
            @endif
          </div>
          <div class="col-12">
            <div class="text-light small mb-1">Back Side</div>
            @if($registration->cnic_back_path)
              <a href="{{ $registration->cnic_back_url ?? asset('storage/'.$registration->cnic_back_path) }}" target="_blank">
                <img src="{{ $registration->cnic_back_url ?? asset('storage/'.$registration->cnic_back_path) }}" alt="CNIC Back" class="img-fluid rounded" style="max-height: 200px;">
              </a>
            @else
              <div class="text-muted small">Not uploaded</div>
            @endif
          </div>
        </div>
      </div>

      @if ($registration->status !== 'approved')
        <div class="card-glass mb-4">
          <h5 class="text-white mb-3">Approve &amp; Assign</h5>
          <p class="text-light small">
            Enter the official P No, rank and unit, then assign the CMES/GE, GE node,
            complaint office and house number. This creates the resident account.
          </p>
          <form method="POST" action="{{ route('admin.registration-requests.approve', $registration) }}">
            @csrf
            <div class="mb-2">
              <label class="form-label text-light small">P No</label>
              <input type="text" name="p_no" class="form-control" value="{{ old('p_no', $registration->p_no) }}">
            </div>
            <div class="mb-2">
              <label class="form-label text-light small">Rank</label>
              <input type="text" name="rank" class="form-control" value="{{ old('rank', $registration->rank) }}">
            </div>
            <div class="mb-2">
              <label class="form-label text-light small">Unit Name</label>
              <input type="text" name="unit_name" class="form-control" value="{{ old('unit_name', $registration->unit_name) }}">
            </div>
            <div class="mb-2">
              <label class="form-label text-light small">CMES / GE (City)</label>
              <select name="city_id" class="form-select">
                <option value="">Select GE</option>
                @foreach ($cmes as $cme)
                  @foreach ($cme->cities as $city)
                    <option value="{{ $city->id }}" @selected(old('city_id', $registration->city_id) == $city->id)>{{ $cme->name }} &raquo; {{ $city->name }}</option>
                  @endforeach
                @endforeach
              </select>
            </div>
            <div class="mb-2">
              <label class="form-label text-light small">GE Node / Sector</label>
              <select name="sector_id" class="form-select">
                <option value="">Select node</option>
                @foreach ($cmes as $cme)
                  @foreach ($cme->cities as $city)
                    @foreach ($city->sectors as $sector)
                      <option value="{{ $sector->id }}" @selected(old('sector_id', $registration->sector_id) == $sector->id)>{{ $city->name }} &raquo; {{ $sector->name }}</option>
                    @endforeach
                  @endforeach
                @endforeach
              </select>
            </div>
            <div class="mb-2">
              <label class="form-label text-light small">Complaint Office</label>
              <select name="office_id" class="form-select">
                <option value="">Select office</option>
                @foreach ($offices as $office)
                  <option value="{{ $office->id }}" @selected(old('office_id', $registration->office_id) == $office->id)>{{ $office->office_name }}</option>
                @endforeach
              </select>
            </div>
            <div class="mb-2">
              <label class="form-label text-light small">House No</label>
              <input type="text" name="house_no" class="form-control" value="{{ old('house_no', $registration->house_no) }}">
            </div>
            <div class="mb-3">
              <label class="form-label text-light small">Existing Unit (optional)</label>
              <select name="unit_id" class="form-select">
                <option value="">Create from house + location above</option>
                @foreach ($units as $unit)
                  <option value="{{ $unit->id }}" @selected(old('unit_id', $registration->unit_id) == $unit->id)>
                    #{{ $unit->id }} &middot; {{ $unit->house_no }} (city {{ $unit->city_id }} / node {{ $unit->sector_id }})
                  </option>
                @endforeach
              </select>
            </div>
            <button type="submit" class="btn btn-success w-100">
              <i data-feather="check" class="me-1" style="width:16px;height:16px;"></i> Approve &amp; Create Account
            </button>
          </form>
        </div>

        <div class="card-glass">
          <h5 class="text-white mb-3">Reject</h5>
          <form method="POST" action="{{ route('admin.registration-requests.reject', $registration) }}">
            @csrf
            <div class="mb-2">
              <label class="form-label text-light small">Reason (shown to the applicant)</label>
              <textarea name="rejection_reason" class="form-control" rows="3" required>{{ old('rejection_reason', $registration->rejection_reason) }}</textarea>
            </div>
            <button type="submit" class="btn btn-danger w-100">
              <i data-feather="x" class="me-1" style="width:16px;height:16px;"></i> Reject Request
            </button>
          </form>
        </div>
      @endif
    </div>

    <!-- EDIT DETAILS -->
    <div class="col-lg-8">
      <div class="card-glass">
        <h5 class="text-white mb-3">Request Details (editable)</h5>
        <form method="POST" action="{{ route('admin.registration-requests.update', $registration) }}">
          @csrf
          @method('PUT')

          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label text-light small">Full Name</label>
              <input type="text" name="name" class="form-control" value="{{ old('name', $registration->name) }}" required>
            </div>
            <div class="col-md-6">
              <label class="form-label text-light small">Registration No (system generated)</label>
              <input type="text" class="form-control" value="{{ $registration->registration_no ?: 'Pending generation' }}" disabled>
            </div>
            <div class="col-md-6">
              <label class="form-label text-light small">Username (internal)</label>
              <input type="text" name="username" class="form-control" value="{{ old('username', $registration->username) }}" required>
            </div>
            <div class="col-md-6">
              <label class="form-label text-light small">CNIC (13 digits)</label>
              <input type="text" name="cnic" class="form-control" maxlength="13" value="{{ old('cnic', $registration->cnic) }}">
            </div>
            <div class="col-md-6">
              <label class="form-label text-light small">Mobile (self, required)</label>
              <input type="text" name="mobile_primary" class="form-control" maxlength="11" value="{{ old('mobile_primary', $registration->mobile_primary ?: $registration->phone) }}">
            </div>
            <div class="col-md-6">
              <label class="form-label text-light small">Mobile (family, optional)</label>
              <input type="text" name="mobile_secondary" class="form-control" maxlength="11" value="{{ old('mobile_secondary', $registration->mobile_secondary) }}">
            </div>
            <div class="col-md-6">
              <label class="form-label text-light small">Email (optional)</label>
              <input type="email" name="email" class="form-control" value="{{ old('email', $registration->email) }}">
            </div>
            <div class="col-md-6">
              <label class="form-label text-light small">P No</label>
              <input type="text" name="p_no" class="form-control" value="{{ old('p_no', $registration->p_no) }}">
            </div>
            <div class="col-md-6">
              <label class="form-label text-light small">Rank</label>
              <input type="text" name="rank" class="form-control" value="{{ old('rank', $registration->rank) }}">
            </div>
            <div class="col-md-6">
              <label class="form-label text-light small">Unit Name</label>
              <input type="text" name="unit_name" class="form-control" value="{{ old('unit_name', $registration->unit_name) }}">
            </div>
            <div class="col-md-6">
              <label class="form-label text-light small">House No</label>
              <input type="text" name="house_no" class="form-control" value="{{ old('house_no', $registration->house_no) }}">
            </div>
            <div class="col-md-6">
              <label class="form-label text-light small">Complaint Office</label>
              <select name="office_id" class="form-select">
                <option value="">Select office</option>
                @foreach ($offices as $office)
                  <option value="{{ $office->id }}" @selected(old('office_id', $registration->office_id) == $office->id)>{{ $office->office_name }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-12">
              <label class="form-label text-light small">Property Address (from app sign-up)</label>
              <input type="text" name="address" class="form-control" value="{{ old('address', $registration->address) }}">
            </div>
            <div class="col-md-6">
              <label class="form-label text-light small">Assigned GE / City</label>
              <select name="city_id" class="form-select">
                <option value="">Select GE</option>
                @foreach ($cmes as $cme)
                  @foreach ($cme->cities as $city)
                    <option value="{{ $city->id }}" @selected(old('city_id', $registration->city_id) == $city->id)>{{ $cme->name }} &raquo; {{ $city->name }}</option>
                  @endforeach
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label text-light small">Assigned GE Node / Sector</label>
              <select name="sector_id" class="form-select">
                <option value="">Select node</option>
                @foreach ($cmes as $cme)
                  @foreach ($cme->cities as $city)
                    @foreach ($city->sectors as $sector)
                      <option value="{{ $sector->id }}" @selected(old('sector_id', $registration->sector_id) == $sector->id)>{{ $city->name }} &raquo; {{ $sector->name }}</option>
                    @endforeach
                  @endforeach
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label text-light small">Password</label>
              <input type="text" name="password" class="form-control" placeholder="Leave blank to keep current">
              <small class="text-muted">Password is stored hashed and cannot be displayed. Setting a new one here replaces it.</small>
            </div>
            <div class="col-md-6">
              <label class="form-label text-light small">Current Password</label>
              <input type="text" class="form-control" value="**********" disabled>
              <small class="text-muted">Stored securely (hashed).</small>
            </div>

            <div class="col-md-6">
              <label class="form-label text-light small">CME</label>
              <select name="cme_ids[]" id="editCme" class="form-select" multiple size="4">
                @foreach ($cmes as $cme)
                  <option value="{{ $cme->id }}" @selected(in_array($cme->id, old('cme_ids', $registration->preferred_cme_ids ?? [])))>{{ $cme->name }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label text-light small">GE Group / City</label>
              <select name="city_ids[]" id="editCity" class="form-select" multiple size="4">
                @foreach ($cmes as $cme)
                  @foreach ($cme->cities as $city)
                    <option value="{{ $city->id }}" data-cme="{{ $cme->id }}" @selected(in_array($city->id, old('city_ids', $registration->preferred_city_ids ?? [])))>{{ $city->name }}</option>
                  @endforeach
                @endforeach
              </select>
            </div>
            <div class="col-12">
              <label class="form-label text-light small">GE Nodes / Sectors</label>
              <select name="sector_ids[]" id="editSector" class="form-select" multiple size="5">
                @foreach ($cmes as $cme)
                  @foreach ($cme->cities as $city)
                    @foreach ($city->sectors as $sector)
                      <option value="{{ $sector->id }}" data-city="{{ $city->id }}" @selected(in_array($sector->id, old('sector_ids', $registration->preferred_sector_ids ?? [])))>{{ $city->name }} &raquo; {{ $sector->name }}</option>
                    @endforeach
                  @endforeach
                @endforeach
              </select>
              <small class="text-muted">Hold Ctrl (Cmd) to select multiple. These locations determine what the user sees after approval.</small>
            </div>
          </div>

          <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary">
              <i data-feather="save" class="me-1" style="width:16px;height:16px;"></i> Save Changes
            </button>
          </div>
        </form>

        <hr class="my-4" style="border-color: rgba(255,255,255,0.1);">

        <form method="POST" action="{{ route('admin.registration-requests.destroy', $registration) }}"
              onsubmit="return confirm('Delete this registration request permanently?');">
          @csrf
          @method('DELETE')
          <button type="submit" class="btn btn-outline-danger btn-sm">
            <i data-feather="trash-2" class="me-1" style="width:14px;height:14px;"></i> Delete Request
          </button>
        </form>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const cmeSelect = document.getElementById('editCme');
    const citySelect = document.getElementById('editCity');
    const sectorSelect = document.getElementById('editSector');
    if (!cmeSelect || !citySelect || !sectorSelect) return;

    const cityOptions = Array.from(citySelect.options);
    const sectorOptions = Array.from(sectorSelect.options);

    function selectedValues(select) {
      return Array.from(select.selectedOptions).map(o => o.value);
    }

    function filterCities() {
      const cmes = selectedValues(cmeSelect);
      citySelect.innerHTML = '';
      cityOptions.forEach(opt => {
        if (cmes.length === 0 || cmes.includes(opt.dataset.cme)) {
          citySelect.appendChild(opt);
        }
      });
      filterSectors();
    }

    function filterSectors() {
      const cities = selectedValues(citySelect);
      sectorSelect.innerHTML = '';
      sectorOptions.forEach(opt => {
        if (cities.length === 0 || cities.includes(opt.dataset.city)) {
          sectorSelect.appendChild(opt);
        }
      });
    }

    cmeSelect.addEventListener('change', filterCities);
    citySelect.addEventListener('change', filterSectors);

    filterCities();
  });
</script>
@endpush
