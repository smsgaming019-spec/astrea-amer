<form method="POST" action="{{ route('logout') }}">
    @csrf
    <button type="submit">{{ __('astrea.sign_out') }}</button>
</form>
