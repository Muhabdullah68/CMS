@extends('frontend.layouts.app')

@section('title', 'Registration Submitted - MES Complaint Management System')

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

  .succ-page {
    position: relative;
    z-index: 2;
    min-height: calc(100vh - 120px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 120px 1rem 3rem;
  }

  .succ-card {
    width: 100%;
    max-width: 560px;
    background: #fff;
    border-radius: 20px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
    padding: 2.5rem;
    text-align: center;
  }

  .succ-icon {
    width: 72px;
    height: 72px;
    margin: 0 auto 1rem;
    border-radius: 50%;
    background: linear-gradient(135deg, #16a34a, #22c55e);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 2rem;
    box-shadow: 0 10px 30px rgba(22, 163, 74, 0.35);
  }

  .succ-title {
    font-size: 1.5rem;
    font-weight: 700;
    color: #003366;
    margin-bottom: 0.5rem;
  }

  .succ-text {
    color: #475569;
    font-size: 0.98rem;
    line-height: 1.6;
    margin-bottom: 1rem;
  }

  .succ-username {
    display: inline-block;
    background: #eff6ff;
    color: #1d4ed8;
    border-radius: 8px;
    padding: 0.4rem 0.9rem;
    font-weight: 600;
    margin-bottom: 1.25rem;
  }

  .succ-note {
    background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
    border-left: 4px solid #0066cc;
    border-radius: 10px;
    padding: 0.85rem 1rem;
    text-align: left;
    font-size: 0.9rem;
    color: #0f172a;
    margin-bottom: 1.5rem;
  }

  .succ-btn {
    display: inline-block;
    width: 100%;
    padding: 0.75rem;
    background: #003366;
    color: #fff;
    border-radius: 10px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.25s ease;
    margin-bottom: 0.6rem;
  }

  .succ-btn:hover { background: #001f3f; color: #fff; }

  .succ-btn.secondary {
    background: #fff;
    color: #003366;
    border: 2px solid #003366;
  }

  .succ-btn.secondary:hover { background: #eff6ff; }
</style>

<div class="succ-page">
  <div class="succ-card">
    <div class="succ-icon">&#10003;</div>
    <h1 class="succ-title">Registration Request Submitted</h1>
    <p class="succ-text">Thank you, <strong>{{ $username }}</strong>. Your details have been sent to the administration for review.</p>

    <div class="succ-username">{{ $username }}</div>

    <div class="succ-note">
      <strong>What happens next?</strong><br>
      You will receive a response within <strong>1&ndash;3 days</strong>. Once your request is approved, you will be able to sign in with your username and password. If it is rejected, the reason will be shown when you check your status or attempt to sign in.
    </div>

    <a href="{{ route('frontend.registration-status') }}" class="succ-btn">Check Request Status</a>
    <a href="{{ route('frontend.home') }}" class="succ-btn secondary">Back to Login</a>
  </div>
</div>
@endsection
