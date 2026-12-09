@extends('layouts.app')
@section('content')
<div class="card">
  <h2>{{ $ownOnly ? 'My Deposits' : 'All Publications' }}</h2>
  <div class="body" style="padding-bottom:0">
    <a class="btn" href="{{ route('deposit') }}" style="float:right;margin-top:-6px">Submit a paper</a>
    <p class="small muted">
      A submission is published to the archive once a research teacher approves it.
    </p>
  </div>
  <table>
    <tr>
      <th>Title</th><th style="width:210px">Origin</th><th style="width:110px">Access</th>
      <th style="width:120px">Remarks</th><th style="width:170px">Action</th>
    </tr>
    @foreach ($papers as $paper)
      <tr>
        <td>
          <a href="{{ route('record', $paper) }}"><strong>{{ $paper->title }}</strong></a>
          <div class="small muted"><strong>Authors:</strong> {{ $paper->authors }}
            &middot; <strong>Adviser:</strong> {{ $paper->adviser }}</div>
        </td>
        <td class="small">{{ $paper->campus }} Campus<br><span class="muted">{{ $paper->subject_area }}</span></td>
        <td><span class="tag tag-{{ $paper->access_level }}">{{ $paper->access_level }}</span></td>
        <td><span class="tag tag-{{ $paper->status }}">{{ $paper->status === 'approved' ? 'approved' : 'for approval' }}</span></td>
        <td>
          <a class="btn btn-sm" href="{{ route('record', $paper) }}">Preview</a>
          @if ($paper->status === 'pending' && auth()->user()->isStaff())
            <form method="post" action="{{ route('papers.approve', $paper) }}" style="display:inline">@csrf
              <button class="btn btn-sm">Approve</button>
            </form>
          @endif
          @if (auth()->user()->isAdmin())
            <form method="post" action="{{ route('papers.destroy', $paper) }}" style="display:inline"
                  onsubmit="return confirm('Remove this holding permanently?')">@csrf @method('DELETE')
              <button class="btn btn-sm btn-danger">Remove</button>
            </form>
          @endif
        </td>
      </tr>
    @endforeach
  </table>
</div>
@endsection
