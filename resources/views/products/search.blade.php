<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Buscar Produtos - Monitor Preços Natura</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-900 p-6">
    <div class="max-w-7xl mx-auto">
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-bold">Buscar Produtos na Natura</h1>
            <a href="{{ route('products.index') }}" class="text-blue-600 hover:underline">Meus Produtos</a>
        </div>

        <form method="POST" action="{{ route('products.search') }}" class="bg-white rounded-lg shadow p-6 mb-6">
            @csrf
            <div class="flex gap-3">
                <input type="text" name="q" id="q" value="{{ old('q', $query ?? '') }}" required minlength="2"
                    placeholder="Digite um termo para buscar (ex: essencial, kaiak, luna)..."
                    class="flex-1 border rounded px-3 py-2 @error('q') border-red-500 @enderror">
                <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded hover:bg-blue-700">
                    Buscar
                </button>
            </div>
            @error('q') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
        </form>

        @if (isset($error))
            <div class="bg-yellow-100 border border-yellow-400 text-yellow-800 px-4 py-3 rounded mb-4">{{ $error }}</div>
        @endif

        @if (isset($results) && count($results) > 0)
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <table class="w-full">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="text-left px-4 py-3">SKU</th>
                            <th class="text-left px-4 py-3">Nome</th>
                            <th class="text-left px-4 py-3">Preço De</th>
                            <th class="text-left px-4 py-3">Preço Por</th>
                            <th class="text-left px-4 py-3">Média Histórica</th>
                            <th class="text-left px-4 py-3">Alerta</th>
                            <th class="text-left px-4 py-3">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($results as $result)
                            @php $analysis = $result['analysis'] ?? []; @endphp
                            <tr class="border-t hover:bg-gray-50 {{ ($analysis['below_threshold'] ?? false) ? 'bg-red-50' : '' }}">
                                <td class="px-4 py-3 font-mono text-sm">{{ $result['sku'] }}</td>
                                <td class="px-4 py-3 max-w-xs truncate">{{ $result['name'] }}</td>
                                <td class="px-4 py-3">
                                    {{ $result['regular_price'] > 0 ? 'R$ ' . number_format($result['regular_price'], 2, ',', '.') : '-' }}
                                </td>
                                <td class="px-4 py-3 font-semibold">
                                    R$ {{ number_format($result['sale_price'], 2, ',', '.') }}
                                </td>
                                <td class="px-4 py-3">
                                    @if ($analysis['has_history'] ?? false)
                                        R$ {{ number_format($analysis['average_price'], 2, ',', '.') }}
                                    @else
                                        <span class="text-gray-400">Sem histórico</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if ($analysis['below_threshold'] ?? false)
                                        <span class="bg-red-600 text-white px-2 py-1 rounded text-xs font-bold">
                                            PROMOÇÃO! {{ round((1 - $analysis['current_price'] / $analysis['average_price']) * 100) }}% abaixo da média
                                        </span>
                                    @elseif ($analysis['has_history'] ?? false)
                                        <span class="text-green-600 text-sm">Normal</span>
                                    @else
                                        <span class="text-gray-400 text-sm">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <a href="{{ $result['url'] ?? '#' }}" target="_blank"
                                        class="text-blue-600 hover:underline text-sm">Ver na Natura</a>
                                    <form action="{{ route('products.store') }}" method="POST" class="inline ml-2">
                                        @csrf
                                        <input type="hidden" name="sku" value="{{ $result['sku'] }}">
                                        <input type="hidden" name="name" value="{{ $result['name'] }}">
                                        <input type="hidden" name="url" value="{{ $result['url'] ?? ('https://www.natura.com.br/p/' . $result['sku']) }}">
                                        <button type="submit" class="text-green-600 hover:underline text-sm">Adicionar</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="text-sm text-gray-500 mt-2">{{ count($results) }} produto(s) encontrado(s)</p>
        @elseif (isset($query) && !isset($error))
            <div class="bg-gray-100 rounded-lg p-8 text-center text-gray-500">
                Nenhum produto encontrado para "{{ $query }}".
                Tente buscar por outra palavra ou cadastre manualmente o produto.
            </div>
        @endif
    </div>
</body>
</html>
