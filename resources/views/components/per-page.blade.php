@props(['options' => [20, 50, 100]])
<label class="per-page">
    <span>Afficher</span>
    <select name="per_page" class="input input-auto" data-autosubmit>
        @foreach ($options as $n)<option value="{{ $n }}" @selected((int) request('per_page', $options[0]) === $n)>{{ $n }}</option>@endforeach
    </select>
</label>
