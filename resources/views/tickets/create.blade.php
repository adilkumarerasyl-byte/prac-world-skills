@extends('layouts.app')

@section('content')
    <div class="border-bottom mb-3 pt-3 pb-2">
        <h1 class="h2">{{ $event->name }}</h1>
        <span class="h6">{{ \Carbon\Carbon::parse($event->date)->format('F j, Y') }}</span>
    </div>

    <div class="mb-3 pt-3 pb-2">
        <h2 class="h4">Create new ticket</h2>
    </div>

    <form class="needs-validation" novalidate method="POST" action="{{ route('tickets.store', $event->id) }}">
        @csrf

        <div class="row">
            <div class="col-12 col-lg-4 mb-3">
                <label for="inputName">Name</label>
                <input type="text" class="form-control @error('name') is-invalid @enderror" id="inputName" name="name" value="{{ old('name') }}">
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="row">
            <div class="col-12 col-lg-4 mb-3">
                <label for="inputCost">Cost</label>
                <input type="number" step="0.01" class="form-control @error('cost') is-invalid @enderror" id="inputCost" name="cost" value="{{ old('cost', 0) }}">
                @error('cost')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="row">
            <div class="col-12 col-lg-4 mb-3">
                <label for="selectSpecialValidity">Special Validity</label>
                <select class="form-control" id="selectSpecialValidity" name="special_validity">
                    <option value="" {{ old('special_validity') === null || old('special_validity') === '' ? 'selected' : '' }}>None</option>
                    <option value="amount" {{ old('special_validity') === 'amount' ? 'selected' : '' }}>Limited amount</option>
                    <option value="date" {{ old('special_validity') === 'date' ? 'selected' : '' }}>Purchaseable till date</option>
                </select>
            </div>
        </div>

        <div class="row">
            <div class="col-12 col-lg-4 mb-3">
                <label for="inputAmount">Maximum amount of tickets to be sold</label>
                <input type="number" class="form-control @error('amount') is-invalid @enderror" id="inputAmount" name="amount" value="{{ old('amount', 0) }}">
                @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="row">
            <div class="col-12 col-lg-4 mb-3">
                <label for="inputValidTill">Tickets can be sold until</label>
                <input type="text" class="form-control @error('valid_until') is-invalid @enderror" id="inputValidTill" name="valid_until" placeholder="yyyy-mm-dd HH:MM" value="{{ old('valid_until') }}">
                @error('valid_until')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>

        <hr class="mb-4">
        <button class="btn btn-primary" type="submit">Save ticket</button>
        <a href="{{ route('events.show', $event->id) }}" class="btn btn-link">Cancel</a>
    </form>
@endsection
