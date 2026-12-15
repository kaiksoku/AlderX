{{-- Un condicionista queda registrado a sí mismo; el resto (p. ej. digitadores) elige quién fue --}}
<label>Condicionista</label>
@if(auth()->user()->esCondicionista())
    <input class="form-control" type="hidden" name="mov_condicionista" value="{{ auth()->user()->id }}" readonly><input class="form-control" value="{{ auth()->user()->name ?? '' }}" readonly disabled>
@else
    <select class="form-control" name="mov_condicionista" required>
        <option value="">Seleccione un condicionista</option>
        @foreach($users as $id => $name)
            <option value="{{ $id }}" {{ (string) old('mov_condicionista') === (string) $id ? 'selected' : '' }}>{{ $name }}</option>
        @endforeach
    </select>
@endif
