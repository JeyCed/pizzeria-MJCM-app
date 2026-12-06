<x-layouts.app title="Reservaciones" subtitle="Solicitudes que llegan desde la página pública.">
    <nav class="mb-5 flex flex-wrap gap-2" aria-label="Filtrar por estado">
        <a href="{{ route('admin.reservations.index') }}"
           class="btn btn-sm {{ $filter === null ? 'btn-primary' : 'btn-ghost' }}">Próximas</a>
        @foreach ($statuses as $status)
            <a href="{{ route('admin.reservations.index', ['estado' => $status->value]) }}"
               class="btn btn-sm {{ $filter === $status->value ? 'btn-primary' : 'btn-ghost' }}">{{ $status->label() }}</a>
        @endforeach
    </nav>

    @if ($reservations->isEmpty())
        <div class="card px-6 py-16 text-center">
            <p class="font-display text-xl text-horno-800">No hay reservaciones {{ $filter ? 'con ese estado' : 'próximas' }}</p>
            <p class="mt-1 text-sm text-horno-500">Cuando alguien reserve desde la página aparecerá aquí.</p>
        </div>
    @else
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-horno-100">
                    <thead class="bg-masa-50">
                        <tr>
                            <th scope="col" class="th">Fecha y hora</th>
                            <th scope="col" class="th">Nombre</th>
                            <th scope="col" class="th">Teléfono</th>
                            <th scope="col" class="th">Personas</th>
                            <th scope="col" class="th">Comentarios</th>
                            <th scope="col" class="th">Estado</th>
                            <th scope="col" class="th"><span class="sr-only">Acciones</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-horno-100">
                        @foreach ($reservations as $reservation)
                            <tr class="hover:bg-masa-50/60">
                                <td class="td font-semibold text-horno-900">
                                    {{ $reservation->reserved_for->translatedFormat('D j M Y') }}
                                    <span class="block text-xs font-normal text-horno-500">{{ date('g:i a', strtotime($reservation->reserved_time)) }}</span>
                                </td>
                                <td class="td">{{ $reservation->name }}</td>
                                <td class="td"><a href="tel:{{ $reservation->phone }}" class="hover:text-tomate-700">{{ $reservation->phone }}</a></td>
                                <td class="td">{{ $reservation->party_size }}</td>
                                <td class="td max-w-xs truncate">{{ $reservation->notes ?: '—' }}</td>
                                <td class="td"><span class="badge {{ $reservation->status->badgeClasses() }}">{{ $reservation->status->label() }}</span></td>
                                <td class="td">
                                    <div class="flex items-center justify-end gap-2">
                                        @if ($reservation->status->value !== 'confirmada')
                                            <form method="POST" action="{{ route('admin.reservations.update', $reservation) }}">
                                                @csrf @method('PUT')
                                                <input type="hidden" name="status" value="confirmada">
                                                <button type="submit" class="btn btn-green btn-sm">Confirmar</button>
                                            </form>
                                        @endif
                                        @if ($reservation->status->value !== 'cancelada')
                                            <form method="POST" action="{{ route('admin.reservations.update', $reservation) }}" onsubmit="return confirm('¿Cancelar la reservación de {{ addslashes($reservation->name) }}?')">
                                                @csrf @method('PUT')
                                                <input type="hidden" name="status" value="cancelada">
                                                <button type="submit" class="btn btn-danger btn-sm">Cancelar</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-5">{{ $reservations->links() }}</div>
    @endif
</x-layouts.app>
