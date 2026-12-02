@extends('layouts.app')
@section('content')
<h1 style="font-size:22px;margin:0 0 4px">Archive Composition Report</h1>
<p class="muted small" style="margin-top:0">
  {{ $total }} approved holdings as of {{ date('d F Y') }}.
</p>

@foreach ($dimensions as $column => $label)
  @php($rows = $composed[$column])
  @php($max = max(1, (int) $rows->max('n')))
  <div class="card">
    <h2>{{ $label }}
      <a class="small" style="float:right;text-transform:none;letter-spacing:0;font-weight:400"
         href="{{ route('reports', ['export' => $column]) }}">export CSV</a></h2>
    <table>
      <tr><th>{{ $label }}</th><th style="width:300px">Share</th>
          <th style="width:90px">Holdings</th><th style="width:110px">Doc. released</th>
          <th style="width:110px">Downloads</th></tr>
      @foreach ($rows as $row)
        <tr>
          <td><a href="{{ route('search', [$column === 'year_published' ? 'year' : $column => $row->k]) }}">{{ $row->k }}</a></td>
          <td><span class="bar"><span style="width:{{ round($row->n / $max * 100) }}%"></span></span></td>
          <td>{{ $row->n }} <span class="muted small">({{ round($row->n / max(1, $total) * 100) }}%)</span></td>
          <td>{{ $row->releasable }}</td>
          <td>{{ $row->downloads }}</td>
        </tr>
      @endforeach
    </table>
  </div>
@endforeach

<div class="card">
  <h2>Deposit Volume by Quarter</h2>
  <table>
    <tr><th style="width:140px">Quarter</th><th>Deposits</th><th style="width:90px">Count</th></tr>
    @php($qm = max(1, (int) $quarters->max('n')))
    @foreach ($quarters as $row)
      <tr><td>{{ $row->k }}</td>
          <td><span class="bar"><span style="width:{{ round($row->n / $qm * 100) }}%"></span></span></td>
          <td>{{ $row->n }}</td></tr>
    @endforeach
  </table>
</div>
@endsection
