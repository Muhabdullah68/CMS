@extends('frontend.layouts.app')

@section('title', 'Features - MES Complaint Management System')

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
    background: linear-gradient(135deg, rgba(0, 31, 63, 0.6) 0%, rgba(0, 51, 102, 0.65) 50%, rgba(0, 77, 153, 0.6) 100%);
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

  .feat-page {
    position: relative;
    z-index: 2;
    padding: 140px 1rem 4rem;
    max-width: 1100px;
    margin: 0 auto;
    color: #fff;
  }

  .feat-header {
    text-align: center;
    margin-bottom: 2.5rem;
  }

  .feat-header h1 {
    font-size: 2.2rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
    text-shadow: 0 2px 10px rgba(0, 0, 0, 0.5);
  }

  .feat-header p {
    font-size: 1.05rem;
    opacity: 0.9;
    max-width: 700px;
    margin: 0 auto;
  }

  .feat-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 1.5rem;
  }

  .feat-card {
    background: rgba(255, 255, 255, 0.96);
    color: #0f172a;
    border-radius: 16px;
    padding: 1.75rem;
    box-shadow: 0 12px 30px rgba(0, 0, 0, 0.25);
    border-top: 4px solid #0066cc;
    transition: transform 0.25s ease, box-shadow 0.25s ease;
  }

  .feat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 18px 40px rgba(0, 0, 0, 0.3);
  }

  .feat-card .icon {
    font-size: 1.9rem;
    color: #003366;
    margin-bottom: 0.75rem;
  }

  .feat-card h3 {
    font-size: 1.15rem;
    font-weight: 700;
    color: #003366;
    margin-bottom: 0.5rem;
  }

  .feat-card p {
    font-size: 0.92rem;
    color: #475569;
    line-height: 1.55;
    margin: 0;
  }

  .feat-cta {
    text-align: center;
    margin-top: 2.5rem;
  }

  .feat-cta a {
    display: inline-block;
    padding: 0.75rem 2rem;
    background: #2563eb;
    color: #fff;
    border-radius: 10px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.25s ease;
    box-shadow: 0 6px 18px rgba(37, 99, 235, 0.4);
  }

  .feat-cta a:hover {
    background: #1d4ed8;
    transform: translateY(-2px);
  }
</style>

<div class="feat-page">
  <div class="feat-header">
    <h1>System Features</h1>
    <p>The MES Complaint Management System streamlines complaint registration, tracking, and resolution across all commands.</p>
  </div>

  <div class="feat-grid">
    <div class="feat-card">
      <div class="icon"><i data-feather="edit-3"></i></div>
      <h3>Easy Complaint Registration</h3>
      <p>Residents can register complaints quickly with category, title, and location details.</p>
    </div>

    <div class="feat-card">
      <div class="icon"><i data-feather="git-branch"></i></div>
      <h3>Location-Based Access</h3>
      <p>Complaints are automatically scoped by CME, city, and sector so users only see relevant data.</p>
    </div>

    <div class="feat-card">
      <div class="icon"><i data-feather="clock"></i></div>
      <h3>SLA Tracking</h3>
      <p>Service-level agreements flag overdue complaints and keep response times accountable.</p>
    </div>

    <div class="feat-card">
      <div class="icon"><i data-feather="tool"></i></div>
      <h3>Spare Parts & Inventory</h3>
      <p>Track spare consumption and stock levels tied to complaint resolutions.</p>
    </div>

    <div class="feat-card">
      <div class="icon"><i data-feather="bar-chart-2"></i></div>
      <h3>Reports & Analytics</h3>
      <p>Generate detailed reports on complaints, employees, spares, and financial summaries.</p>
    </div>

    <div class="feat-card">
      <div class="icon"><i data-feather="message-square"></i></div>
      <h3>Feedback & Approvals</h3>
      <p>Collect resident feedback and manage spare approval workflows end to end.</p>
    </div>
  </div>

  <div class="feat-cta">
    <a href="{{ route('frontend.register') }}">Create an Account</a>
  </div>
</div>
@endsection
