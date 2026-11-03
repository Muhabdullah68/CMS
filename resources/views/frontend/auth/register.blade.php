@extends('frontend.layouts.app')

@section('title', 'Create Account - MES Complaint Management System')

@push('styles')
<style>
  html {
    height: 100%;
  }

  body {
    background: url('{{ asset('assests/Background.jpg') }}') no-repeat center center/cover !important;
    background-attachment: fixed !important;
    font-family: 'Inter', sans-serif;
    position: relative;
  }

  body::after {
    content: '';
    position: fixed;
    inset: 0;
    background: linear-gradient(135deg, rgba(0, 31, 63, 0.45) 0%, rgba(0, 51, 102, 0.5) 50%, rgba(0, 77, 153, 0.45) 100%);
    z-index: 1;
    pointer-events: none;
  }

  main {
    padding: 0 !important;
    margin: 0 !important;
  }

  footer,
  footer * {
    background: transparent !important;
    box-shadow: none !important;
    border: none !important;
  }

  footer p {
    color: #fff !important;
    text-shadow: 0 1px 4px rgba(0, 0, 0, 0.8);
  }

  .reg-page {
    position: relative;
    z-index: 2;
    min-height: calc(100vh - 120px);
    display: flex;
    align-items: flex-start;
    justify-content: center;
    padding: 120px 1rem 3rem;
  }

  .reg-card {
    width: 100%;
    max-width: 720px;
    background: #fff;
    border-radius: 20px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
    overflow: hidden;
  }

  .reg-card::before {
    content: '';
    display: block;
    height: 5px;
    background: linear-gradient(90deg, #003366, #0066cc, #004d99);
  }

  .reg-body {
    padding: 2rem 2.5rem 2.5rem;
  }

  .reg-title {
    font-size: 1.5rem;
    font-weight: 700;
    color: #003366;
    text-align: center;
    margin-bottom: 0.25rem;
  }

  .reg-subtitle {
    text-align: center;
    color: #6c757d;
    font-size: 0.95rem;
    margin-bottom: 1.5rem;
  }

  .reg-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem 1.25rem;
  }

  .reg-field {
    display: flex;
    flex-direction: column;
  }

  .reg-field.span-2 {
    grid-column: span 2;
  }

  .reg-field label {
    font-weight: 600;
    color: #1e293b;
    font-size: 0.85rem;
    margin-bottom: 0.35rem;
  }

  .reg-field input[type="text"],
  .reg-field input[type="email"],
  .reg-field input[type="password"],
  .reg-field input[type="tel"],
  .reg-field select {
    width: 100%;
    padding: 0.6rem 0.75rem;
    border-radius: 8px;
    border: 2px solid #cfe0f5;
    background-color: #f5f9ff;
    font-size: 0.95rem;
    color: #1e293b;
    transition: all 0.2s ease;
  }

  .reg-field input:focus,
  .reg-field select:focus {
    outline: none;
    border-color: #2563eb;
    background-color: #fff;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
  }

  .reg-field select:disabled {
    background-color: #eef2f7;
    color: #94a3b8;
  }

  .sectors-box {
    grid-column: span 2;
    border: 1px dashed #cfe0f5;
    border-radius: 10px;
    padding: 0.75rem 1rem;
    background: #f8fbff;
    max-height: 190px;
    overflow-y: auto;
  }

  .sectors-box .hint {
    color: #94a3b8;
    font-size: 0.85rem;
  }

  .sector-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.3rem 0;
    font-size: 0.9rem;
    color: #334155;
  }

  .reg-actions {
    margin-top: 1.75rem;
  }

  .reg-submit {
    width: 100%;
    padding: 0.8rem;
    background: #2563eb;
    color: #fff;
    border: none;
    border-radius: 10px;
    font-size: 1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.25s ease;
    box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
  }

  .reg-submit:hover {
    background: #1d4ed8;
    transform: translateY(-1px);
  }

  .reg-links {
    text-align: center;
    margin-top: 1rem;
    font-size: 0.9rem;
    color: #64748b;
  }

  .reg-links a {
    color: #2563eb;
    text-decoration: none;
    font-weight: 600;
  }

  .reg-links a:hover {
    text-decoration: underline;
  }

  .alert-error {
    background: #fee;
    color: #c33;
    border: 1px solid #fcc;
    border-radius: 8px;
    padding: 0.75rem 1rem;
    font-size: 0.88rem;
    margin-bottom: 1.25rem;
  }

  .alert-error ul {
    margin: 0;
    padding-left: 1.1rem;
  }

  @media (max-width: 767.98px) {
    .reg-grid {
      grid-template-columns: 1fr;
    }

    .reg-field.span-2,
    .sectors-box {
      grid-column: span 1;
    }

    .reg-body {
      padding: 1.5rem 1.25rem 2rem;
    }

    .reg-page {
      padding-top: 110px;
    }
  }
</style>
@endpush

@section('content')
<div class="reg-page">
  <div class="reg-card">
    <div class="reg-body">
      <h1 class="reg-title">Create Your Account</h1>
      <p class="reg-subtitle">Submit your details. Your request will be reviewed by the administrator.</p>

      @if ($errors->any())
        <div class="alert-error">
          <ul>
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      <form method="POST" action="{{ route('frontend.register.post') }}">
        @csrf
        <div class="reg-grid">
          <div class="reg-field span-2">
            <label for="name">Full Name</label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" maxlength="100" required>
          </div>

          <div class="reg-field">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" value="{{ old('username') }}" maxlength="100" required>
          </div>

          <div class="reg-field">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" maxlength="150" required>
          </div>

          <div class="reg-field span-2">
            <label for="phone">Phone Number</label>
            <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" minlength="11" maxlength="20" required>
          </div>

          <div class="reg-field">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" minlength="8" required>
          </div>

          <div class="reg-field">
            <label for="password_confirmation">Confirm Password</label>
            <input type="password" id="password_confirmation" name="password_confirmation" minlength="8" required>
          </div>

          <div class="reg-field">
            <label for="cme_id">CME (optional)</label>
            <select id="cme_id" name="cme_id">
              <option value="">Select CME</option>
              @foreach ($cmes as $cme)
                <option value="{{ $cme->id }}" @selected(old('cme_id') == $cme->id)>{{ $cme->name }}</option>
              @endforeach
            </select>
          </div>

          <div class="reg-field">
            <label for="city_id">GE Group / City (optional)</label>
            <select id="city_id" name="city_id" disabled>
              <option value="">Select City</option>
              @foreach ($cmes as $cme)
                @foreach ($cme->cities as $city)
                  <option value="{{ $city->id }}" data-cme="{{ $cme->id }}" @selected(old('city_id') == $city->id)>{{ $city->name }}</option>
                @endforeach
              @endforeach
            </select>
          </div>

          <div class="sectors-box" id="sectorsBox">
            <span class="hint">Select a CME and city to choose your GE Nodes / sectors.</span>
            @foreach ($cmes as $cme)
              @foreach ($cme->cities as $city)
                @foreach ($city->sectors as $sector)
                  <label class="sector-item" data-cme="{{ $cme->id }}" data-city="{{ $city->id }}" style="display:none;">
                    <input type="checkbox" name="sector_ids[]" value="{{ $sector->id }}"
                      @checked(in_array($sector->id, old('sector_ids', [])))>
                    {{ $sector->name }}
                  </label>
                @endforeach
              @endforeach
            @endforeach
          </div>
        </div>

        <div class="reg-actions">
          <button type="submit" class="reg-submit">Submit Registration Request</button>
        </div>
      </form>

      <div class="reg-links">
        Already applied? <a href="{{ route('frontend.registration-status') }}">Check your request status</a><br>
        Already have an account? <a href="{{ route('frontend.login') }}">Sign in</a>
      </div>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const cmeSelect = document.getElementById('cme_id');
    const citySelect = document.getElementById('city_id');
    const sectorsBox = document.getElementById('sectorsBox');
    const cityOptions = Array.from(citySelect.querySelectorAll('option[data-cme]'));
    const sectorItems = Array.from(sectorsBox.querySelectorAll('.sector-item'));
    const hint = sectorsBox.querySelector('.hint');

    function refreshCities() {
      const cme = cmeSelect.value;
      citySelect.innerHTML = '<option value="">Select City</option>';
      citySelect.disabled = !cme;

      cityOptions.forEach(function (opt) {
        if (cme && opt.dataset.cme === cme) {
          citySelect.appendChild(opt.cloneNode(true));
        }
      });

      refreshSectors();
    }

    function refreshSectors() {
      const city = citySelect.value;
      let visible = 0;
      sectorItems.forEach(function (item) {
        const show = !!city && item.dataset.city === city;
        item.style.display = show ? 'flex' : 'none';
        if (show) { visible++; }
      });
      if (hint) {
        hint.style.display = visible ? 'none' : 'block';
      }
    }

    cmeSelect.addEventListener('change', refreshCities);
    citySelect.addEventListener('change', refreshSectors);

    if (cmeSelect.value) {
      refreshCities();
    }
  });
</script>
@endpush
