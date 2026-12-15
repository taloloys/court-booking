@extends('errors.layout')

@section('code', '404')
@section('title', 'Page or Booking Not Found')
@section('message', 'The page, venue, or booking code you requested could not be found. Check the link or browse available partner venues from the home page.')
@section('secondary_action')
    <a href="/#booking-pass" class="btn btn-secondary">Find My Booking Pass</a>
@endsection
