<form method="POST" action="{{ config('jazzcash.endpoint') }}">
  @foreach($data as $k => $v)
    <input type="hidden" name="{{ $k }}" value="{{ $v }}">
  @endforeach
</form>
<script>document.forms[0].submit();</script>
