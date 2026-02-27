@extends('errors::minimal')

@section('title', __('Forbidden'))
@section('code', '403')
@section('message', $exception->getMessage() === 'User does not have the right permissions.'
    ? '您沒有存取此頁面的權限。'
    : __($exception->getMessage() ?: 'Forbidden'))