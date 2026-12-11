@extends('layout')
@section('content')
<h1>Staff log in</h1>
<form method="post" action="{{ url('/login') }}" class="row">@csrf
<input type="email" name="email" placeholder="Email" required>
<input type="password" name="password" placeholder="Password" required>
<button>Log in</button></form>
@endsection
