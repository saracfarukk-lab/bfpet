@if (! empty($banks))
    <div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($banks as $bank)
            <div class="overflow-hidden rounded-theme-sm border border-gray-100">
                <div class="border-b border-gray-100 bg-gray-50 px-3 py-2 text-sm font-medium text-gray-900">{{ $bank['name'] }}</div>
                <table class="w-full text-xs">
                    <thead class="text-gray-500">
                        <tr>
                            <th class="px-3 py-2 text-left font-medium">Taksit</th>
                            <th class="px-3 py-2 text-right font-medium">Aylık / Toplam</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($bank['rows'] as $row)
                            <tr class="border-t border-gray-100">
                                <td class="px-3 py-2">
                                    {{ $row['count'] }} Taksit
                                    @if (! empty($row['at_cash_price']))
                                        <span class="text-gray-500">(peşin)</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2 text-right">
                                    <span class="block font-medium text-gray-900">{{ \App\Support\Storefront\Money::format($row['monthly']) }}</span>
                                    <span class="text-gray-500">{{ \App\Support\Storefront\Money::format($row['total']) }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach
    </div>
@elseif (! empty($rows))
    <div class="mt-4 overflow-hidden rounded-theme-sm border border-gray-100 text-xs">
        <table class="w-full">
            <thead class="bg-gray-50 text-gray-500">
                <tr>
                    <th class="px-3 py-2 text-left font-medium">Taksit</th>
                    <th class="px-3 py-2 text-right font-medium">Aylık</th>
                    <th class="px-3 py-2 text-right font-medium">Toplam</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr class="border-t border-gray-100">
                        <td class="px-3 py-2">
                            {{ $row['count'] }} taksit
                            @if (! empty($row['at_cash_price']))
                                <span class="text-gray-500">(peşin)</span>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-right">{{ \App\Support\Storefront\Money::format($row['monthly']) }}</td>
                        <td class="px-3 py-2 text-right">{{ \App\Support\Storefront\Money::format($row['total']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
