@props([
    'headers' => [],
])

<div class="overflow-x-auto bg-white rounded-2xl border border-slate-200 shadow-sm shadow-red-100/60">
    <table {{ $attributes->merge(['class' => 'min-w-full divide-y divide-slate-200 text-sm text-slate-700']) }}>
        @if (!empty($headers))
            <thead class="bg-gradient-to-r from-[#C8102E] to-[#A00D25] text-white border-b-2 border-[#D4AF37]">
                <tr>
                    @foreach ($headers as $header)
                        @php
                            $label = is_array($header) ? ($header['label'] ?? '') : $header;
                            $thClass = is_array($header) ? ($header['class'] ?? 'text-center') : 'text-center';
                        @endphp
                        <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-wider {{ $thClass }}">
                            {{ $label }}
                        </th>
                    @endforeach
                </tr>
            </thead>
        @elseif (isset($head))
            <thead class="bg-gradient-to-r from-[#C8102E] to-[#A00D25] text-white border-b-2 border-[#D4AF37]">
                {{ $head }}
            </thead>
        @endif

        <tbody class="divide-y divide-slate-100 bg-white">
            {{ $slot }}
        </tbody>
    </table>
</div>
