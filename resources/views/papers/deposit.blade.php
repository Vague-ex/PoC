@extends('layouts.app')
@section('content')
@php($u = auth()->user())
<div class="card">
  <h2>Submit a Paper</h2>
  <div class="body">

    @if (session('duplicates'))
      <div class="card" style="border-color:#f0dcae">
        <h3 style="color:#8a5f16">Duplicate Detection &ndash; {{ count(session('duplicates')) }}
          possible match{{ count(session('duplicates')) === 1 ? '' : 'es' }}</h3>
        <table>
          <tr><th>Existing holding</th><th style="width:90px">Year</th>
              <th style="width:130px">Campus</th><th style="width:110px">Similarity</th></tr>
          @foreach (session('duplicates') as $d)
            <tr>
              <td><a href="{{ route('record', $d->id) }}" target="_blank">{{ $d->title }}</a></td>
              <td>{{ $d->year_published }}</td>
              <td>{{ $d->campus }}</td>
              <td><strong>{{ $d->similarity }}%</strong></td>
            </tr>
          @endforeach
        </table>
      </div>
    @endif

    <form method="post" action="{{ route('deposit') }}" enctype="multipart/form-data">@csrf
      <div class="grid cols-2">
        <div>
          <div class="field"><label>Title</label>
            <input type="text" name="title" value="{{ old('title') }}" required></div>
          <div class="field"><label>Author</label>
            <input type="text" name="authors" value="{{ old('authors') }}" required></div>
          <div class="field"><label>Co-authors</label>
            <input type="text" name="co_authors" value="{{ old('co_authors') }}"></div>
          <div class="field"><label>Adviser</label>
            <input type="text" name="adviser" value="{{ old('adviser') }}" required></div>
          <div class="field"><label>Keywords</label>
            <div class="grid cols-3">
              <input type="text" name="kw1" value="{{ old('kw1') }}">
              <input type="text" name="kw2" value="{{ old('kw2') }}">
              <input type="text" name="kw3" value="{{ old('kw3') }}">
            </div></div>
          <div class="grid cols-2">
            <div class="field"><label>Year published</label>
              <input type="number" name="year_published" min="1980" max="{{ date('Y') + 1 }}"
                     value="{{ old('year_published', date('Y')) }}"></div>
            <div class="field"><label>Funding agency</label>
              <input type="text" name="agency" value="{{ old('agency') }}"></div>
          </div>
        </div>
        <div>
          <div class="field"><label>Campus of origin</label>
            <select name="campus">
              @foreach ($campuses as $c)<option @selected(old('campus', $u->campus) === $c)>{{ $c }}</option>@endforeach
            </select></div>
          <div class="field"><label>College of origin</label>
            <select name="college">
              @foreach ($colleges as $c)<option @selected(old('college', $u->college) === $c)>{{ $c }}</option>@endforeach
            </select></div>
          <div class="field"><label>Subject area</label>
            <select name="subject_area">
              @foreach ($subjects as $c)<option @selected(old('subject_area') === $c)>{{ $c }}</option>@endforeach
            </select></div>
          <div class="field"><label>Category (retained from v1)</label>
            @foreach ($cats as $c)
              <label style="font-weight:400;display:inline-block;margin-right:14px">
                <input type="radio" name="category" value="{{ $c }}" style="width:auto"
                  @checked(old('category', 'Technological') === $c)> {{ $c }}
              </label>
            @endforeach</div>
          <div class="field"><label>Access level</label>
            <select name="access_level">
              <option value="restricted" @selected(old('access_level', 'restricted') === 'restricted')>Restricted &ndash; full document released to signed-in institutional users</option>
              <option value="withheld" @selected(old('access_level') === 'withheld')>Withheld &ndash; full document released to no one; requests go to the adviser</option>
            </select>
            <p class="small muted" style="margin:5px 0 0">
              The description is public either way, and findable by external academic
              search services. Only the full document is tiered.</p></div>
          <div class="field"><label>Full document (PDF)</label>
            <input type="file" name="document" accept="application/pdf" style="width:100%"></div>
        </div>
      </div>

      <div class="field"><label>Abstract</label>
        <textarea name="abstract" required>{{ old('abstract') }}</textarea></div>

      <label class="small" style="font-weight:400;display:block;margin-bottom:12px">
        <input type="checkbox" name="consent" value="1" required style="width:auto">
        The author consents to deposit under the institutional licence (RA 10173).
      </label>

      @if (session('duplicates'))
        <label class="small" style="font-weight:400;display:block;margin-bottom:12px;color:#8a5f16">
          <input type="checkbox" name="confirm_distinct" value="1" style="width:auto">
          I have reviewed the matches above and confirm this is a distinct study.
        </label>
      @endif

      <button class="btn">Deposit record</button>
      <a class="btn btn-outline" href="{{ route('publications') }}">Cancel</a>
    </form>
  </div>
</div>
@endsection
