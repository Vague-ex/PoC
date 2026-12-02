@extends('layouts.app')
@section('content')
<div class="hero">
  <span class="logo logo-lg"><span class="a">AS</span><span class="b">SET</span>
    <span class="sub">CAGAYAN STATE UNIVERSITY &ndash; RESEARCH ARCHIVE</span></span>
  <form action="{{ route('search') }}" method="get">
    <input type="text" name="q" placeholder="Search titles, authors, abstracts or keywords">
    <button class="btn">Search</button>
  </form>
  <p class="muted small" style="margin-top:14px">
    {{ $total }} approved holdings, all publicly described &middot;
    {{ $releasable }} with the full document available on sign-in &middot;
    {{ $campuses }} campuses &middot;
    <a href="{{ route('search') }}">browse with filters</a> &middot;
    <a href="{{ route('sitemap') }}">sitemap</a>
  </p>
</div>

<div class="card">
  <h2>Recently Deposited</h2>
  <table>
    <tbody>
    @foreach ($recent as $paper)
      <tr>
        <td><a href="{{ route('record', $paper) }}">{{ $paper->title }}</a>
            <div class="muted small">{{ $paper->authors }}</div></td>
        <td class="muted small" style="width:150px">{{ $paper->campus }} Campus</td>
        <td style="width:110px">{{ $paper->year_published }}</td>
        <td style="width:100px"><span class="tag tag-{{ $paper->access_level }}">{{ $paper->access_level }}</span></td>
      </tr>
    @endforeach
    </tbody>
  </table>
</div>

<p class="muted small">
  Record descriptions on this archive are readable without an account.
  Full documents require an institutional sign-in.
</p>
@endsection
