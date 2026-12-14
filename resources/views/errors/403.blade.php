@extends('errors.layout')

@section('code', '403')
@section('title', 'Access Denied')
@section('message', $exception?->getMessage() ?: 'You do not have permission to open this page. Sign in with an authorized account or contact your Business Owner.')
@section('secondary_action')
    <a href="/login" class="btn btn-secondary">Staff Sign In</a>
@endsection
