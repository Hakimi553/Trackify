@extends('layouts.app')

@section('title', $title)
@section('breadcrumb', $title)

@section('content')
<div class="page-heading-row"><div><p class="eyebrow">TRACKIFY WORKSPACE</p><h1>{{ $title }}</h1><p class="page-subtitle">{{ $description }}</p></div><span class="stage-badge"><span></span> PLANNED NEXT</span></div>
<section class="stage-card"><div class="stage-illustration"><span class="stage-orbit orbit-one"></span><span class="stage-orbit orbit-two"></span><span class="stage-center">T</span><span class="stage-star star-one">✦</span><span class="stage-star star-two">✧</span></div><div class="stage-card-copy"><p class="eyebrow">BUILDING TRACKIFY STEP BY STEP</p><h2>This screen is ready for its next feature.</h2><p>{{ $status }}</p><a class="button button-primary" href="{{ route('dashboard') }}">Back to dashboard <span>→</span></a></div></section>
<section class="stage-steps"><div><span class="step-number step-done">01</span><span><strong>Accounts & course setup</strong><small>Available in the first stage</small></span><span class="step-state">READY</span></div><div><span class="step-number step-done">02</span><span><strong>Assignment types, files & groups</strong><small>Individual and group assignments are available</small></span><span class="step-state">READY</span></div><div><span class="step-number">03</span><span><strong>Submissions, peer review & reports</strong><small>Planned for a later stage</small></span><span class="step-state step-upcoming">PLANNED</span></div></section>
@endsection
