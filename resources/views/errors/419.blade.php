@extends('errors.layout')

@section('code', '419')
@section('title', 'Session Expired')
@section('message', 'Your page stayed open for a while and the security token expired. Refresh the page and submit again — no data was lost.')
@section('secondary_action')
    <button type="button" onclick="window.location.reload()" class="btn btn-secondary">Refresh Page</button>
@endsection
