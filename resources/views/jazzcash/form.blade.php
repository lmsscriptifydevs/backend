<form method="POST" action="{{ env('JAZZCASH_ENDPOINT', 'https://sandbox.jazzcash.com.pk/CustomerPortal/transactionmanagement/merchantform') }}" id="jazzcash-form">
  @foreach($data as $key => $value)
    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
  @endforeach
</form>
<script>document.getElementById('jazzcash-form').submit();</script>
