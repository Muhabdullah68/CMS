@extends('frontend.layouts.app')

@section('title', 'Registration Status - MES Complaint Management System')

@section('content')
<style>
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

  main { padding: 0 !important; margin: 0 !important; }

  footer, footer * {
    background: transparent !important;
    box-shadow: none !important;
    border: none !important;
  }

  footer p {
    color: #fff !important;
    text-shadow: 0 1px 4px rgba(0, 0, 0, 0.8);
  }

  .st-page {
    position: relative;
    z-index: 2;
    min-height: calc(100vh - 120px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 120px 1rem 3rem;
  }

  .st-card {
    width: 100%;
    max-width: 560px;
    background: #fff;
    border-radius: 20px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
    padding: 2.25rem 2.5rem;
  }

  .st-title {
    font-size: 1.4rem;
    font-weight: 700;
    color: #003366;
    text-align: center;
    margin-bottom: 0.35rem;
  }

  .st-subtitle {
    text-align: center;
    color: #6c757d;
    font-size: 0.92rem;
    margin-bottom: 1.25rem;
  }

  .st-form {
    display: flex;
    gap: 0.6rem;
    margin-bottom: 1.5rem;
  }

  .st-form input {
    flex: 1;
    padding: 0.65rem 0.8rem;
    border-radius: 8px;
    border: 2px solid #cfe0f5;
    background: #f5f9ff;
    font-size: 0.95rem;
  }

  .st-form input:focus {
    outline: none;
    border-color: #2563eb;
    background: #fff;
  }

  .st-form button {
    padding: 0 1.2rem;
    border: none;
    border-radius: 8px;
    background: #2563eb;
    color: #fff;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
  }

  .st-form button:hover { background: #1d4ed8; }

  .st-result {
    border-radius: 12px;
    padding: 1rem 1.25rem;
    font-size: 0.95rem;
    line-height: 1.55;
  }

  .st-result.pending { background: #fef9c3; border-left: 4px solid #eab308; color: #854d0e; }
  .st-result.approved { background: #dcfce7; border-left: 4px solid #16a34a; color: #166534; }
  .st-result.rejected { background: #fee2e2; border-left: 4px solid #dc2626; color: #991b1b; }
  .st-result.not_found { background: #f1f5f9; border-left: 4px solid #94a3b8; color: #334155; }

  .st-result strong { display: block; margin-bottom: 0.25rem; }

  .st-links {
    text-align: center;
    margin-top: 1.5rem;
    font-size: 0.9rem;
  }

  .st-links a { color: #2563eb; text-decoration: none; font-weight: 600; }
  .st-links a:hover { text-decoration: underline; }
</style>

<div class="st-page">
  <div class="st-card">
    <h1 class="st-title">Registration Status</h1>
    <p class="st-subtitle">Enter the username or phone number you used when registering.</p>

    <form method="GET" action="{{ route('frontend.registration-status') }}" class="st-form">
      <input type="text" name="lookup" value="{{ $lookup }}" placeholder="Username or phone number" required>
      <button type="submit">Check</button>
    </form>

    @if ($status === 'pending')
      <div class="st-result pending">
        <strong>Pending Approval</strong>
        Your request is awaiting review. You will receive a response within 1&ndash;3 days.
        @if ($submittedAt) <br><small>Submitted: {{ $submittedAt->format('d M Y, h:i A') }}</small> @endif
      </div>
    @elseif ($status === 'approved')
      <div class="st-result approved">
        <strong>Approved</strong>
        Your registration has been approved. You can now <a href="{{ route('frontend.home') }}">sign in</a> with your username and password.
      </div>
    @elseif ($status === 'rejected')
      <div class="st-result rejected">
        <strong>Request Rejected</strong>
        Your registration request was rejected.
        @if ($reason) <br>Reason: {{ $reason }} @endif
        <br><small>You may submit a new request.</small>
      </div>
    @elseif ($status === 'not_found')
      <div class="st-result not_found">
        <strong>No Request Found</strong>
        We could not find a registration request for &ldquo;{{ $lookup }}&rdquo;.
      </div>
    @endif

    <div class="st-links">
      <a href="{{ route('frontend.register') }}">Submit a new request</a> &nbsp;|&nbsp;
      <a href="{{ route('frontend.home') }}">Back to Login</a>
    </div>
  </div>
</div>
@endsection
