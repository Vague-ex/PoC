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
      <th>Title</th><th style="width:190px">Origin</th><th style="width:100px">Access</th>
      <th style="width:190px">Remarks</th><th style="width:200px">Action</th>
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
        <td>
          <span class="tag tag-{{ $paper->status }}">{{ [
            'approved' => 'approved', 'rejected' => 'returned',
          ][$paper->status] ?? 'for approval' }}</span>
          @if ($paper->isRejected() && $paper->remarks !== '')
            <div class="small muted" style="margin-top:5px">{{ $paper->remarks }}</div>
          @endif
        </td>
        <td>
          {{-- One flex row with a gap, rather than inline forms relying on the
               whitespace between tags to keep the buttons apart. --}}
          <div class="row-actions">
          <a class="btn btn-sm" href="{{ route('record', $paper) }}">Preview</a>
          @if (auth()->user()->isStaff())
            {{-- A returned holding can still be approved once its remarks are answered. --}}
            @if ($paper->status !== 'approved')
              <form method="post" action="{{ route('papers.approve', $paper) }}">@csrf
                <button class="btn btn-sm">Approve</button>
              </form>
            @endif
            @if (! $paper->isRejected())
              <button class="btn btn-sm" onclick="document.getElementById('return-{{ $paper->id }}').showModal()">Return</button>
            @endif
          @endif
          @if (auth()->user()->isAdmin())
            <form method="post" action="{{ route('papers.destroy', $paper) }}"
                  onsubmit="return confirm('Remove this holding permanently?')">@csrf @method('DELETE')
              <button class="btn btn-sm btn-danger">Remove</button>
            </form>
          @endif
          </div>

          @if (auth()->user()->isStaff() && ! $paper->isRejected())
            {{-- A plain <dialog>: the browser handles the backdrop, focus trap and
                 Escape, so this needs no script beyond opening and closing it. --}}
            <dialog id="return-{{ $paper->id }}" class="modal">
                <form method="post" action="{{ route('papers.reject', $paper) }}">@csrf
                  <h3>Return this submission</h3>
                  <p class="small muted" style="margin:0 0 10px">{{ $paper->title }}</p>
                  <label class="small" for="remarks-{{ $paper->id }}">
                    Reason for returning &mdash; the depositor reads this.
                  </label>
                  <textarea id="remarks-{{ $paper->id }}" name="remarks" rows="4" maxlength="300" required
                            placeholder="e.g. The abstract does not state the findings."></textarea>
                  <div class="modal-actions">
                    <button type="button" class="btn btn-sm" onclick="this.closest('dialog').close()">Cancel</button>
                    <button class="btn btn-sm btn-danger">Return to depositor</button>
                  </div>
                </form>
              </dialog>
          @endif
        </td>
      </tr>
    @endforeach
  </table>
</div>
@endsection
