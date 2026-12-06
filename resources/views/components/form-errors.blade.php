{{-- Lista de errores de validación (arriba de un formulario). --}}
@if ($errors->any())
    <div class="mb-5 rounded-xl bg-tomate-50 px-4 py-3 text-sm text-tomate-800 ring-1 ring-inset ring-tomate-200" role="alert">
        <p class="font-semibold">Revisa lo siguiente:</p>
        <ul class="mt-1 list-disc space-y-0.5 pl-5">
            @foreach (collect($errors->all())->unique() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif
