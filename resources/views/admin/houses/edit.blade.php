@extends('layouts.sidebar')

@section('title', 'Edit House — CMS Admin')

@section('content')
<!-- PAGE HEADER -->
<div class="mb-4">
  <div class="d-flex justify-content-between align-items-center">
    <div>
      <h2 class="text-white mb-2">Edit House</h2>
      <p class="text-light">Update house information</p>
    </div>
  </div>
</div>

<!-- HOUSE FORM -->
<div class="card-glass">
  <form action="{{ route('admin.houses.update', $house) }}" method="POST" autocomplete="off" id="houseForm">
    @csrf
    @method('PUT')
    
    <div class="row">
      <div class="col-md-3 mb-3">
        <label for="house_no" class="form-label text-white">House Number <span class="text-danger">*</span></label>
        <input type="text" class="form-control @error('house_no') is-invalid @enderror" id="house_no" name="house_no" value="{{ old('house_no', $house->house_no) }}" placeholder="e.g., H-101" required>
        @error('house_no')
          <div class="invalid-feedback">{{ $message }}</div>
        @enderror
      </div>
      <div class="col-md-3 mb-3">
        <label for="type" class="form-label text-white">Type</label>
        <div id="typeDropdownContainer">
          <select class="form-select @error('type') is-invalid @enderror" id="typeSelect" onchange="checkType(this.value)">
            <option value="">Select Type</option>
            <option value="House" {{ old('type', $house->type) == 'House' ? 'selected' : '' }}>House</option>
            <option value="Building" {{ old('type', $house->type) == 'Building' ? 'selected' : '' }}>Building</option>
            <option value="Office" {{ old('type', $house->type) == 'Office' ? 'selected' : '' }}>Office</option>
            <option value="Other">Other</option>
          </select>
        </div>
        <div id="typeInputContainer" style="display: none; position: relative;">
          <input type="text" class="form-control @error('type') is-invalid @enderror" id="typeInput" name="type" value="{{ old('type', $house->type) }}" placeholder="Type custom type...">
          <button type="button" class="btn btn-sm btn-link text-white position-absolute end-0 top-0 mt-1 me-1" onclick="showTypeDropdown()" title="Back to dropdown">
              <i data-feather="corner-up-left" style="width: 14px; height: 14px;"></i>
          </button>
        </div>
        @error('type')
          <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
      </div>
      <div class="col-md-3 mb-3">
        <label for="username" class="form-label text-white">Username (for login)</label>
        <input type="text" class="form-control @error('username') is-invalid @enderror" 
                id="username" name="username" value="{{ old('username', $house->username) }}" autocomplete="off" placeholder="e.g., resident_101">
        @error('username')
          <div class="invalid-feedback">{{ $message }}</div>
        @enderror
      </div>
      <div class="col-md-3 mb-3">
        <label for="password" class="form-label text-white">Password</label>
        <input type="password" class="form-control @error('password') is-invalid @enderror" 
                id="password" name="password" autocomplete="new-password" minlength="8" placeholder="Minimum 8 characters">
        <small class="text-muted" style="display: block;">Leave blank to keep current password.</small>
        @error('password')
          <div class="invalid-feedback">{{ $message }}</div>
        @enderror
      </div>
    </div>

    <div class="row">
      <div class="col-md-4">
        <div class="mb-3">
          <label for="name" class="form-label text-white">Name</label>
          <input type="text" class="form-control @error('name') is-invalid @enderror" 
                 id="name" name="name" value="{{ old('name', $house->name) }}" autocomplete="off" placeholder="Owner/Resident Name">
          @error('name')
            <div class="invalid-feedback">{{ $message }}</div>
          @enderror
        </div>
      </div>
      <div class="col-md-4">
        <div class="mb-3">
          <label for="phone" class="form-label text-white">Phone</label>
          <input type="tel" class="form-control @error('phone') is-invalid @enderror" 
                 id="phone" name="phone" value="{{ old('phone', $house->phone) }}" autocomplete="off" 
                 maxlength="11" minlength="11" pattern="[0-9]{11}" placeholder="03001234567" inputmode="numeric"
                 oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 11)">
          @error('phone')
            <div class="invalid-feedback">{{ $message }}</div>
          @enderror
        </div>
      </div>
      <div class="col-md-4">
        <div class="mb-3">
          <label for="city_id" class="form-label text-white">GE Group <span class="text-danger">*</span></label>
          <select class="form-select @error('city_id') is-invalid @enderror" 
                  id="city_id" name="city_id" required>
            <option value="">Select GE Group</option>
            @if(isset($cities) && $cities->count() > 0)
              @foreach ($cities as $city)
                <option value="{{ $city->id }}" {{ old('city_id', $house->city_id) == $city->id ? 'selected' : '' }}>{{ $city->name }}</option>
              @endforeach
            @endif
          </select>
          @error('city_id')
            <div class="invalid-feedback">{{ $message }}</div>
          @enderror
        </div>
      </div>
    </div>

    <div class="row">
      <div class="col-md-4 mb-3">
        <label class="form-label text-white">Registration No (read-only)</label>
        <input type="text" class="form-control" value="{{ $house->registration_no ?: 'Not assigned' }}" disabled>
      </div>
      <div class="col-md-4 mb-3">
        <label for="cnic" class="form-label text-white">CNIC (13 digits)</label>
        <input type="text" class="form-control" id="cnic" name="cnic" maxlength="13" value="{{ old('cnic', $house->cnic) }}" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 13)">
      </div>
      <div class="col-md-4 mb-3">
        <label for="mobile_primary" class="form-label text-white">Mobile (self)</label>
        <input type="text" class="form-control @error('mobile_primary') is-invalid @enderror" id="mobile_primary" name="mobile_primary" maxlength="11" value="{{ old('mobile_primary', $house->mobile_primary) }}" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 11)">
        @error('mobile_primary')
          <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
      </div>
    </div>

    <div class="row">
      <div class="col-md-4 mb-3">
        <label for="mobile_secondary" class="form-label text-white">Mobile (family)</label>
        <input type="text" class="form-control" id="mobile_secondary" name="mobile_secondary" maxlength="11" value="{{ old('mobile_secondary', $house->mobile_secondary) }}" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 11)">
      </div>
      <div class="col-md-4 mb-3">
        <label for="p_no" class="form-label text-white">P No</label>
        <input type="text" class="form-control" id="p_no" name="p_no" value="{{ old('p_no', $house->p_no) }}">
      </div>
      <div class="col-md-4 mb-3">
        <label for="rank" class="form-label text-white">Rank</label>
        <input type="text" class="form-control" id="rank" name="rank" value="{{ old('rank', $house->rank) }}">
      </div>
    </div>

    <div class="row">
      <div class="col-md-4 mb-3">
        <label for="unit_name" class="form-label text-white">Unit Name</label>
        <input type="text" class="form-control" id="unit_name" name="unit_name" value="{{ old('unit_name', $house->unit_name) }}">
      </div>
      <div class="col-md-4 mb-3">
        <label for="office_id" class="form-label text-white">Complaint Office</label>
        <select class="form-select" id="office_id" name="office_id">
          <option value="">Select office</option>
          @foreach ($offices as $office)
            <option value="{{ $office->id }}" {{ old('office_id', $house->office_id) == $office->id ? 'selected' : '' }}>{{ $office->office_name }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-4 mb-3">
        <label for="unit_id" class="form-label text-white">Physical Unit</label>
        <select class="form-select" id="unit_id" name="unit_id">
          <option value="">Create/use unit from house + location</option>
          @foreach ($units as $unit)
            <option value="{{ $unit->id }}" {{ old('unit_id', $house->current_unit_id) == $unit->id ? 'selected' : '' }}>
              #{{ $unit->id }} &middot; {{ $unit->house_no }} (city {{ $unit->city_id }} / node {{ $unit->sector_id }})
            </option>
          @endforeach
        </select>
      </div>
    </div>

    <div class="row">
      <div class="col-md-4">
        <div class="mb-3">
          <label for="sector_id" class="form-label text-white">GE Node <span class="text-danger">*</span></label>
          <select class="form-select @error('sector_id') is-invalid @enderror" 
                  id="sector_id" name="sector_id" required>
            <option value="">Select GE Node</option>
            @if(isset($sectors) && $sectors->count() > 0)
              @foreach ($sectors as $sector)
                <option value="{{ $sector->id }}" {{ old('sector_id', $house->sector_id) == $sector->id ? 'selected' : '' }}>{{ $sector->name }}</option>
              @endforeach
            @endif
          </select>
          @error('sector_id')
            <div class="invalid-feedback">{{ $message }}</div>
          @enderror
        </div>
      </div>
      <div class="col-md-4">
        <div class="mb-3">
          <label for="status" class="form-label text-white">Status <span class="text-danger">*</span></label>
          <select class="form-select @error('status') is-invalid @enderror" 
                  id="status" name="status" required>
            <option value="1" {{ old('status', $house->status) == 'active' ? 'selected' : '' }}>Active</option>
            <option value="0" {{ old('status', $house->status) == 'inactive' ? 'selected' : '' }}>Inactive</option>
          </select>
          @error('status')
            <div class="invalid-feedback">{{ $message }}</div>
          @enderror
        </div>
      </div>
      <div class="col-md-4">
        <div class="mb-3">
          <label for="address" class="form-label text-white">Address</label>
          <input type="text" class="form-control @error('address') is-invalid @enderror" 
                 id="address" name="address" value="{{ old('address', $house->address) }}" placeholder="e.g., 00/ST0/B0">
          @error('address')
            <div class="invalid-feedback">{{ $message }}</div>
          @enderror
        </div>
      </div>
    </div>
    
    <div class="d-flex justify-content-end gap-2 mt-4">
      <a href="{{ route('admin.houses.index') }}" class="btn btn-outline-secondary">
        <i data-feather="x" class="me-2"></i>Cancel
      </a>
      <button type="submit" class="btn btn-accent">
        <i data-feather="save" class="me-2"></i>Update House
      </button>
    </div>
  </form>
</div>

<div class="row g-4 mt-1">
  <div class="col-lg-7">
    <div class="card-glass">
      <h5 class="text-white mb-3">Transfer Resident</h5>
      <p class="text-light small">The registration number stays with the resident. The new unit's complaint history becomes visible to them.</p>
      <form action="{{ route('admin.houses.transfer', $house) }}" method="POST">
        @csrf
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label text-light small">Existing Unit (optional)</label>
            <select name="to_unit_id" class="form-select">
              <option value="">Create from details below</option>
              @foreach ($units as $unit)
                <option value="{{ $unit->id }}">#{{ $unit->id }} &middot; {{ $unit->house_no }} (city {{ $unit->city_id }} / node {{ $unit->sector_id }})</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label text-light small">New House No</label>
            <input type="text" name="to_house_no" class="form-control">
          </div>
          <div class="col-md-4">
            <label class="form-label text-light small">New GE</label>
            <select name="to_city_id" class="form-select">
              <option value="">Select GE</option>
              @foreach ($cities as $city)
                <option value="{{ $city->id }}">{{ $city->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label text-light small">New GE Node</label>
            <select name="to_sector_id" class="form-select">
              <option value="">Select node</option>
              @foreach ($allSectors as $sector)
                <option value="{{ $sector->id }}">{{ $sector->name }} (city {{ $sector->city_id }})</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label text-light small">New Complaint Office</label>
            <select name="to_office_id" class="form-select">
              <option value="">Select office</option>
              @foreach ($offices as $office)
                <option value="{{ $office->id }}">{{ $office->office_name }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-12">
            <label class="form-label text-light small">Notes</label>
            <textarea name="admin_notes" class="form-control" rows="2"></textarea>
          </div>
        </div>
        <button type="submit" class="btn btn-accent mt-3">Transfer</button>
      </form>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card-glass">
      <h5 class="text-white mb-3">Reset Password</h5>
      <form action="{{ route('admin.houses.reset-password', $house) }}" method="POST">
        @csrf
        <div class="mb-2">
          <label class="form-label text-light small">New Password</label>
          <input type="text" name="password" class="form-control" required placeholder="Min 8, letters, numbers, symbol">
        </div>
        <button type="submit" class="btn btn-warning">Reset Password</button>
      </form>
    </div>
  </div>
</div>
@endsection

@push('scripts')
@include('admin.houses.partials.duplicate-check', ['excludeId' => $house->id])
<script>
    feather.replace();
    
    document.addEventListener('DOMContentLoaded', function() {
        const citySelect = document.getElementById('city_id');
        const sectorSelect = document.getElementById('sector_id');
        const addressInput = document.getElementById('address');
        const typeSelect = document.getElementById('typeSelect');
        const typeInput = document.getElementById('typeInput');
        const typeDropdownContainer = document.getElementById('typeDropdownContainer');
        const typeInputContainer = document.getElementById('typeInputContainer');

        window.checkType = function(value) {
            if (value === 'Other') {
                typeDropdownContainer.style.display = 'none';
                typeInputContainer.style.display = 'block';
                typeSelect.name = '';
                typeInput.name = 'type';
                typeInput.value = '';
                typeInput.focus();
                feather.replace();
            } else {
                typeSelect.name = 'type';
                typeInput.name = '';
            }
        };

        window.showTypeDropdown = function() {
            typeDropdownContainer.style.display = 'block';
            typeInputContainer.style.display = 'none';
            typeSelect.name = 'type';
            typeInput.name = '';
            typeSelect.value = '';
        };

        // Handle initial state based on saved value or old input
        const currentType = '{{ old('type', $house->type) }}';
        if (currentType && !['House', 'Building', 'Office', ''].includes(currentType)) {
            typeDropdownContainer.style.display = 'none';
            typeInputContainer.style.display = 'block';
            typeSelect.name = '';
            typeInput.name = 'type';
        } else {
            typeSelect.name = 'type';
            typeInput.name = '';
        }
        const currentSectorId = '{{ $house->sector_id }}';
        
        function loadSectors(cityId, targetSectorId = null) {
            if (!sectorSelect) return;
            
            if (!cityId) {
                sectorSelect.innerHTML = '<option value="">Select GE Group First</option>';
                sectorSelect.disabled = true;
                return;
            }
            
            sectorSelect.innerHTML = '<option value="">Loading...</option>';
            sectorSelect.disabled = true;
            
            fetch(`{{ route('admin.houses.sectors') }}?city_id=${cityId}`, {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                credentials: 'same-origin'
            })
            .then(response => response.json())
            .then(data => {
                sectorSelect.innerHTML = '<option value="">Select GE Node</option>';
                
                if (data.sectors && data.sectors.length > 0) {
                    data.sectors.forEach(function(sector) {
                        const option = document.createElement('option');
                        option.value = sector.id;
                        option.textContent = sector.name;
                        if (targetSectorId && String(sector.id) === String(targetSectorId)) {
                            option.selected = true;
                        } else if (!targetSectorId && String(sector.id) === String(currentSectorId)) {
                             // Fallback to initial sector if no specific target (e.g. on first load)
                             option.selected = true;
                        }
                        sectorSelect.appendChild(option);
                    });
                    sectorSelect.disabled = false;
                    sectorSelect.required = true;
                } else {
                    sectorSelect.innerHTML = '<option value="">No GE Nodes Available</option>';
                    sectorSelect.disabled = true;
                }
            })
            .catch(error => {
                console.error('Error fetching GE Nodes:', error);
                sectorSelect.innerHTML = '<option value="">Error Loading GE Nodes</option>';
                sectorSelect.disabled = false;
            });
        }
        
        if (citySelect) {
            citySelect.addEventListener('change', function() {
                loadSectors(this.value);
            });
        }
        
        // Auto-replace space with slash in address field
        if (addressInput) {
            addressInput.addEventListener('keydown', function(e) {
                if (e.key === ' ' || e.keyCode === 32) {
                    e.preventDefault();
                    const cursorPos = this.selectionStart;
                    const currentValue = this.value;
                    const newValue = currentValue.substring(0, cursorPos) + '-' + currentValue.substring(cursorPos);
                    this.value = newValue;
                    this.setSelectionRange(cursorPos + 1, cursorPos + 1);
                }
            });
            
            addressInput.addEventListener('paste', function(e) {
                e.preventDefault();
                const pastedText = (e.clipboardData || window.clipboardData).getData('text');
                const replacedText = pastedText.replace(/\s+/g, '-');
                const cursorPos = this.selectionStart;
                const currentValue = this.value;
                const newValue = currentValue.substring(0, cursorPos) + replacedText + currentValue.substring(this.selectionEnd);
                this.value = newValue;
                this.setSelectionRange(cursorPos + replacedText.length, cursorPos + replacedText.length);
            });
        }

        // Form Submit Validation
        const houseForm = document.getElementById('houseForm');
        if (houseForm) {
            houseForm.setAttribute('novalidate', '');
            houseForm.addEventListener('submit', function(e) {
                const errors = [];
                
                const houseNo = document.getElementById('house_no').value.trim();
                const cityId = document.getElementById('city_id').value;
                const sectorId = document.getElementById('sector_id').value;
                const password = document.getElementById('password').value;

                if (!houseNo) {
                    errors.push('House Number is required.');
                }
                if (!cityId) {
                    errors.push('GE Group is required.');
                }
                if (!sectorId) {
                    errors.push('GE Node is required.');
                }
                if (password && password.length < 8) {
                    errors.push('Password must be at least 8 characters long.');
                }

                if (errors.length > 0) {
                    e.preventDefault();
                    window.cmsNotify("Validation Errors:\n\n- " + errors.join("\n- "), 'error');
                    return false;
                }
            });
        }

        // Show server-side validation errors in popup if any
        @if($errors->any())
            const serverErrors = [];
            @foreach($errors->all() as $error)
                serverErrors.push("{!! addslashes($error) !!}");
            @endforeach
            window.cmsNotify("Validation Errors:\n\n- " + serverErrors.join("\n- "), 'error');
        @endif
    });
</script>
@endpush
