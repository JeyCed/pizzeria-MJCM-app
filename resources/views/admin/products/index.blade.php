<x-layouts.app title="Productos" subtitle="Cada producto tiene uno o varios tamaños, cada uno con su precio.">
    <x-slot:actions>
        <a href="{{ route('admin.products.create') }}" class="btn btn-primary">Nuevo producto</a>
    </x-slot:actions>

    <div class="space-y-8">
        @forelse ($categories as $category)
            <section aria-labelledby="cat-{{ $category->id }}">
                <h2 id="cat-{{ $category->id }}" class="mb-3 flex items-center gap-3 text-xl font-semibold text-horno-900">
                    {{ $category->name }}
                    <span class="rounded-full bg-horno-100 px-2.5 py-0.5 text-xs font-bold text-horno-600">{{ $category->products->count() }}</span>
                </h2>

                <div class="card divide-y divide-horno-100 overflow-hidden">
                    @forelse ($category->products as $product)
                        <div class="flex flex-col gap-3 px-5 py-4 md:flex-row md:items-center md:justify-between {{ $product->active ? '' : 'bg-horno-50/70' }}">
                            <div class="min-w-0 md:w-1/3">
                                <p class="flex items-center gap-2 font-semibold {{ $product->active ? 'text-horno-900' : 'text-horno-400' }}">
                                    {{ $product->name }}
                                    @unless ($product->active)
                                        <span class="badge bg-horno-100 text-horno-500">Inactivo</span>
                                    @endunless
                                </p>
                                @if ($product->description)
                                    <p class="mt-0.5 truncate text-sm text-horno-500">{{ $product->description }}</p>
                                @endif
                            </div>

                            <ul class="flex flex-1 flex-wrap gap-2">
                                @foreach ($product->sizes as $size)
                                    <li class="rounded-lg px-2.5 py-1 text-xs font-medium ring-1 ring-inset {{ $size->active ? 'bg-masa-50 text-horno-700 ring-masa-300' : 'bg-white text-horno-400 line-through ring-horno-200' }}">
                                        {{ $size->name }} · <span class="font-bold">{{ $size->price_label }}</span>
                                    </li>
                                @endforeach
                            </ul>

                            <div class="flex shrink-0 items-center gap-2">
                                <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-ghost btn-sm">Editar</a>
                                <form method="POST" action="{{ route('admin.products.toggle', $product) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-ghost btn-sm">{{ $product->active ? 'Desactivar' : 'Activar' }}</button>
                                </form>
                                <form method="POST" action="{{ route('admin.products.destroy', $product) }}"
                                      onsubmit="return confirm('¿Eliminar «{{ addslashes($product->name) }}»? Las órdenes anteriores no se modifican.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Eliminar</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="px-5 py-8 text-center text-sm text-horno-400">Sin productos en esta categoría.</p>
                    @endforelse
                </div>
            </section>
        @empty
            <div class="card px-6 py-14 text-center text-horno-500">
                No hay categorías. Ejecuta <code class="rounded bg-horno-100 px-1.5 py-0.5">php artisan db:seed</code> para cargar el menú de ejemplo.
            </div>
        @endforelse
    </div>
</x-layouts.app>
