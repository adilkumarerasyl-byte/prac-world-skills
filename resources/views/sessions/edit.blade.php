@extends('layouts.app')

@section('content')
    <div class="border-bottom mb-3 pt-3 pb-2">
        <h1 class="h2">{{ $event->name }}</h1>
        <span class="h6">{{ \Carbon\Carbon::parse($event->date)->format('F j, Y') }}</span>
    </div>

    <div class="mb-3 pt-3 pb-2">
        <h2 class="h4">Edit session</h2>
    </div>

    <form class="needs-validation" novalidate method="POST" action="{{ route('sessions.update', [$event->id, $session->id]) }}">
        @csrf
        @method('PUT')

        <div class="row">
            <div class="col-12 col-lg-4 mb-3">
                <label for="selectType">Type</label>
                <select class="form-control @error('type') is-invalid @enderror" id="selectType" name="type">
                    <option value="talk" {{ old('type', $session->type) === 'talk' ? 'selected' : '' }}>Talk</option>
                    <option value="workshop" {{ old('type', $session->type) === 'workshop' ? 'selected' : '' }}>Workshop</option>
                </select>
                @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="row">
            <div class="col-12 col-lg-4 mb-3">
                <label for="inputTitle">Title</label>
                <input type="text" class="form-control @error('title') is-invalid @enderror" id="inputTitle" name="title" value="{{ old('title', $session->title) }}">
                @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="row">
            <div class="col-12 col-lg-4 mb-3">
                <label for="inputSpeaker">Speaker</label>
                <input type="text" class="form-control @error('speaker') is-invalid @enderror" id="inputSpeaker" name="speaker" value="{{ old('speaker', $session->speaker) }}">
                @error('speaker')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="row">
            <div class="col-12 col-lg-4 mb-3">
                <label for="selectRoom">Room</label>
                <select class="form-control @error('room_id') is-invalid @enderror" id="selectRoom" name="room_id">
                    @foreach ($rooms as $room)
                        <option value="{{ $room->id }}" {{ old('room_id', $session->room_id) == $room->id ? 'selected' : '' }}>
                            {{ $room->name }} / {{ $room->channel_name }}
                        </option>
                    @endforeach
                </select>
                @error('room_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="row">
            <div class="col-12 col-lg-4 mb-3">
                <label for="inputCost">Cost</label>
                <input type="number" step="0.01" class="form-control @error('cost') is-invalid @enderror" id="inputCost" name="cost" value="{{ old('cost', $session->cost ?? 0) }}">
                @error('cost')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="row">
            <div class="col-12 col-lg-6 mb-3">
                <label for="inputStart">Start</label>
                <input type="text" class="form-control @error('start') is-invalid @enderror" id="inputStart" name="start" placeholder="yyyy-mm-dd HH:MM" value="{{ old('start', \Carbon\Carbon::parse($session->start)->format('Y-m-d H:i')) }}">
                @error('start')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12 col-lg-6 mb-3">
                <label for="inputEnd">End</label>
                <input type="text" class="form-control @error('end') is-invalid @enderror" id="inputEnd" name="end" placeholder="yyyy-mm-dd HH:MM" value="{{ old('end', \Carbon\Carbon::parse($session->end)->format('Y-m-d H:i')) }}">
                @error('end')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="row">
            <div class="col-12 mb-3">
                <label for="textareaDescription">Description</label>
                <textarea class="form-control @error('description') is-invalid @enderror" id="textareaDescription" name="description" rows="5">{{ old('description', $session->description) }}</textarea>
                @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>

        <hr class="mb-4">
        <button class="btn btn-primary" type="submit">Save session</button>
        <a href="{{ route('events.show', $event->id) }}" class="btn btn-link">Cancel</a>
    </form>
@endsection
